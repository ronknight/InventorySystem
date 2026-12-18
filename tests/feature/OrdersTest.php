<?php

use Tests\Support\AppTestCase;

/**
 * Orders: prices come from the database, stock goes down and back up,
 * and an order can never take more than is in stock.
 *
 * @internal
 */
final class OrdersTest extends AppTestCase
{
    private int $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = $this->makeProduct('widget', '12.00', 20);
    }

    private function order(string $customer, array $qtys, array $extra = []): array
    {
        return $extra + [
            'customer_name'    => $customer,
            'customer_address' => '',
            'customer_phone'   => '',
            'product'          => array_fill(0, count($qtys), (string) $this->product),
            'qty'              => array_map('strval', $qtys),
            'discount'         => '',
        ];
    }

    private function orderId(string $customer): ?int
    {
        $id = $this->value('SELECT id FROM orders WHERE customer_name = ?', [$customer]);

        return $id === null ? null : (int) $id;
    }

    private function stock(): int
    {
        return (int) $this->value('SELECT qty FROM products WHERE id = ?', [$this->product]);
    }

    private function line(int $orderId): string
    {
        return $this->value("SELECT CONCAT(qty, '|', rate, '|', amount) FROM orders_item WHERE order_id = ?", [$orderId]);
    }

    public function testCreatesAnOrderAtTheDatabasePrice(): void
    {
        // The browser's rate and amount fields are ignored.
        $this->asAdmin()->post('orders/create', $this->order('Ann', [3], ['discount' => '1', 'rate_value' => ['0.01'], 'amount_value' => ['0.03']]));

        $id = $this->orderId('Ann');
        $this->assertNotNull($id);
        $this->assertSame('3|12.00|36.00', $this->line($id));
        // 36 + 13% service + 10% VAT - 1 discount (company 1 in stock.sql)
        $this->assertSame('43.28', $this->value('SELECT net_amount FROM orders WHERE id = ?', [$id]));
        $this->assertSame('2', $this->value('SELECT paid_status FROM orders WHERE id = ?', [$id]));
        $this->assertSame(17, $this->stock());
    }

    public function testRefusesQuantityZeroAndANegativeDiscount(): void
    {
        $this->asAdmin()->post('orders/create', $this->order('Zero', [0]));
        $this->asAdmin()->post('orders/create', $this->order('Negative', [1], ['discount' => '-5']));

        $this->assertNull($this->orderId('Zero'));
        $this->assertNull($this->orderId('Negative'));
        $this->assertSame(20, $this->stock());
    }

    public function testRefusesAnOrderForMoreThanIsInStock(): void
    {
        $result = $this->asAdmin()->post('orders/create', $this->order('Big', [21]));

        $result->assertSee('Not enough stock');
        $this->assertNull($this->orderId('Big'));
        $this->assertSame(20, $this->stock());
    }

    public function testAllowsExactlyTheStockAndNothingAfterIt(): void
    {
        $this->asAdmin()->post('orders/create', $this->order('All', [20]));
        $this->asAdmin()->post('orders/create', $this->order('More', [1]));

        $this->assertNotNull($this->orderId('All'));
        $this->assertNull($this->orderId('More'));
        $this->assertSame(0, $this->stock());
    }

    public function testEditingKeepsTheSoldPriceTheCreatorAndAdjustsStock(): void
    {
        $staff = $this->makeUser('staffer', 4);
        $this->asUser($staff)->post('orders/create', $this->order('Ann', [3]));
        $id = $this->orderId('Ann');

        $this->db->table('products')->where('id', $this->product)->update(['price' => '15.00']);
        $this->asAdmin()->post("orders/update/{$id}", $this->order('Ann', [5], ['paid_status' => '1']));

        $this->assertSame('5|12.00|60.00', $this->line($id));
        $this->assertSame(15, $this->stock());
        $this->assertSame('1', $this->value('SELECT paid_status FROM orders WHERE id = ?', [$id]));
        $this->assertSame((string) $staff, $this->value('SELECT user_id FROM orders WHERE id = ?', [$id]));
    }

    public function testAnInactiveProductCantGoOnANewOrderButItsOldOrdersStillSave(): void
    {
        $this->asAdmin()->post('orders/create', $this->order('Ann', [5]));
        $id = $this->orderId('Ann');
        $this->db->table('products')->where('id', $this->product)->update(['availability' => 2]);

        $this->asAdmin()->post('orders/create', $this->order('Late', [1]));
        $this->assertNull($this->orderId('Late'));

        $this->asAdmin()->get("orders/update/{$id}")->assertSee('widget');
        $this->asAdmin()->post("orders/update/{$id}", $this->order('Ann', [5], ['paid_status' => '1']));
        $this->assertSame('1', $this->value('SELECT paid_status FROM orders WHERE id = ?', [$id]));
    }

    public function testAnOrderWithADeletedProductStillOpensAndSaves(): void
    {
        $this->asAdmin()->post('orders/create', $this->order('Ann', [5]));
        $id = $this->orderId('Ann');
        $this->db->table('products')->where('id', $this->product)->delete();

        $this->asAdmin()->get("orders/update/{$id}")->assertSee('(deleted product)');
        $this->asAdmin()->post("orders/update/{$id}", $this->order('Ann B', [5]));

        $this->assertSame('Ann B', $this->value('SELECT customer_name FROM orders WHERE id = ?', [$id]));
    }

    public function testTheEditFormShowsTheOrdersOwnDate(): void
    {
        $this->asAdmin()->post('orders/create', $this->order('Ann', [1]));
        $id = $this->orderId('Ann');
        $this->db->table('orders')->where('id', $id)->update(['date_time' => (string) mktime(10, 0, 0, 1, 4, 2011)]);

        $this->asAdmin()->get("orders/update/{$id}")->assertSee('2011-01-04');
    }

    public function testTheInvoiceShowsTheOrder(): void
    {
        $this->asAdmin()->post('orders/create', $this->order('Ann', [3]));
        $id = $this->orderId('Ann');

        $result = $this->asAdmin()->get("orders/printDiv/{$id}");

        $result->assertOK();
        $result->assertSee('Ann');
        $result->assertSee('window.print');
    }

    public function testRemovingAnOrderPutsTheStockBack(): void
    {
        $this->asAdmin()->post('orders/create', $this->order('Ann', [5]));
        $id = $this->orderId('Ann');

        $result = $this->asAdmin()->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->post('orders/remove', ['order_id' => (string) $id]);

        $result->assertJSONFragment(['success' => true]);
        $this->assertNull($this->orderId('Ann'));
        $this->assertSame(0, (int) $this->value('SELECT COUNT(*) FROM orders_item WHERE order_id = ?', [$id]));
        $this->assertSame(20, $this->stock());
    }

    public function testProductLookupReturnsThePrice(): void
    {
        $result = $this->asAdmin()->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('orders/getProductValueById', ['product_id' => (string) $this->product]);

        $result->assertOK();
        $result->assertSee('12.00');
    }
}
