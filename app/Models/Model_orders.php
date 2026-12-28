<?php

namespace App\Models;

use App\Libraries\Money;

/**
 * Port of CI3 application/models/Model_orders.php.
 *
 * Kept from the CI3 security fixes: prices come from the products table (never the browser),
 * totals are worked out here, lines already on an order keep the price they were sold at,
 * and each write runs in one transaction.
 *
 * Changed in the port:
 * - No request access in the model: the controller passes the posted values in, so the
 *   totals can be tested on their own.
 * - Stock changes are single atomic statements (qty = qty - n), not read-then-write.
 * - remove() puts the order's quantities back into stock (CI3 left them taken out).
 * - Bill numbers are checked for uniqueness.
 */
class Model_orders
{
    /** Why the last buildItems/create/update failed, for the flash message ('' when it didn't say). */
    public string $error = '';

    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * With an id: one order row (or NULL). Without: all orders, newest first.
     */
    public function getOrdersData($id = null)
    {
        if ($id) {
            return $this->db->table('orders')->where('id', $id)->get()->getRowArray();
        }

        return $this->db->table('orders')->orderBy('id', 'DESC')->get()->getResultArray();
    }

    /**
     * The order's lines.
     */
    public function getOrdersItemData($orderId = null): array
    {
        if (! $orderId) {
            return [];
        }

        return $this->db->table('orders_item')->where('order_id', $orderId)->get()->getResultArray();
    }

    public function countOrderItem($orderId): int
    {
        return $orderId ? $this->db->table('orders_item')->where('order_id', $orderId)->countAllResults() : 0;
    }

    public function countTotalPaidOrders(): int
    {
        return $this->db->table('orders')->where('paid_status', 1)->countAllResults();
    }

    /**
     * Builds the order lines from the posted product ids and quantities.
     * $keepRates maps product_id => rate for lines already on the order.
     * Returns NULL when any line is invalid (bad id or qty, unknown product) or there are none.
     * New lines need an existing, active product. Lines already on the order keep
     * their product and rate even if the product was deleted or made inactive since.
     */
    public function buildItems(array $productIds, array $qtys, array $keepRates = []): ?array
    {
        $products = new Model_products();
        $items    = [];
        $qtys     = array_values($qtys);

        foreach (array_values($productIds) as $x => $productId) {
            $productId = trim((string) $productId);
            $qty       = trim((string) ($qtys[$x] ?? ''));

            if (! ctype_digit($productId) || ! ctype_digit($qty) || (int) $qty < 1) {
                return null;
            }

            if (array_key_exists((int) $productId, $keepRates)) {
                $rate = (float) $keepRates[(int) $productId];
            } else {
                $product = $products->getProductData((int) $productId);
                if (! $product || (int) $product['availability'] !== 1) {
                    $this->error = 'One of the products no longer exists or is not available.';

                    return null;
                }
                $rate = (float) $product['price'];
            }

            $items[] = [
                'product_id' => (int) $productId,
                'qty'        => (int) $qty,
                'rate'       => sprintf('%.2f', $rate),
                'amount'     => sprintf('%.2f', Money::line($rate, (int) $qty)),
            ];
        }

        return $items ?: null;
    }

    /**
     * Order totals from the lines, the company's current charge rates and the discount.
     * Returns NULL when the discount isn't a valid non-negative number.
     * A discount larger than the total is capped at the total.
     */
    public function calculateTotals(array $items, $discount, array $company): ?array
    {
        $serviceRate = (float) ($company['service_charge_value'] ?? 0) > 0 ? (float) $company['service_charge_value'] : 0;
        $vatRate     = (float) ($company['vat_charge_value'] ?? 0) > 0 ? (float) $company['vat_charge_value'] : 0;

        $gross = round(array_sum(array_map(static fn ($i) => (float) $i['amount'], $items)), 2);

        $service = Money::percent($gross, $serviceRate);
        $vat     = Money::percent($gross, $vatRate);

        $discount = trim((string) $discount);
        if ($discount === '') {
            $discount = 0;
        } elseif (! is_numeric($discount) || (float) $discount < 0) {
            return null;
        }
        $discount = round((float) $discount, 2);

        $total    = round($gross + $service + $vat, 2);
        $discount = min($discount, $total);

        return [
            'gross_amount'        => sprintf('%.2f', $gross),
            'service_charge_rate' => $serviceRate,
            'service_charge'      => $service > 0 ? sprintf('%.2f', $service) : 0,
            'vat_charge_rate'     => $vatRate,
            'vat_charge'          => $vat > 0 ? sprintf('%.2f', $vat) : 0,
            'net_amount'          => sprintf('%.2f', round($total - $discount, 2)),
            'discount'            => $discount,
        ];
    }

    /**
     * Inserts the order and its lines and takes the quantities out of stock.
     * $order holds the customer fields, paid_status and user_id. Returns the new id, or 0.
     */
    public function create(array $order, array $items, array $totals): int
    {
        $this->db->transBegin();

        $this->db->table('orders')->insert($order + $totals + [
            'bill_no'   => $this->newBillNo(),
            'date_time' => (string) time(),
        ]);
        $orderId = (int) $this->db->insertID();

        foreach ($items as $item) {
            $this->db->table('orders_item')->insert($item + ['order_id' => $orderId]);
            if (! $this->changeStock($item['product_id'], -$item['qty'])) {
                $this->db->transRollback();

                return 0;
            }
        }

        if (! $orderId || $this->db->transStatus() === false) {
            $this->db->transRollback();

            return 0;
        }
        $this->db->transCommit();

        return $orderId;
    }

    /**
     * Replaces the order's fields and lines: old quantities go back into stock,
     * new ones come out, all in one transaction.
     */
    public function update(int $id, array $order, array $items, array $totals): bool
    {
        $oldItems = $this->getOrdersItemData($id);

        $this->db->transBegin();

        $this->db->table('orders')->where('id', $id)->update($order + $totals);

        foreach ($oldItems as $old) {
            $this->changeStock((int) $old['product_id'], (int) $old['qty']);
        }
        $this->db->table('orders_item')->where('order_id', $id)->delete();

        foreach ($items as $item) {
            $this->db->table('orders_item')->insert($item + ['order_id' => $id]);
            if (! $this->changeStock($item['product_id'], -$item['qty'])) {
                $this->db->transRollback();

                return false;
            }
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return false;
        }
        $this->db->transCommit();

        return true;
    }

    /**
     * Deletes the order and its lines, and puts the quantities back into stock.
     */
    public function remove($id): bool
    {
        if (! $id) {
            return false;
        }

        $items = $this->getOrdersItemData($id);

        $this->db->transStart();
        foreach ($items as $item) {
            $this->changeStock((int) $item['product_id'], (int) $item['qty']);
        }
        $this->db->table('orders_item')->where('order_id', $id)->delete();
        $this->db->table('orders')->where('id', $id)->delete();
        $this->db->transComplete();

        return $this->db->transStatus();
    }

    /**
     * Rate map (product_id => rate) for the lines already on an order.
     */
    public function keepRates(int $orderId): array
    {
        return array_column($this->getOrdersItemData($orderId), 'rate', 'product_id');
    }

    /**
     * Adds $delta to a product's stock in one statement (products.qty is a varchar in the schema;
     * MySQL converts it). Taking stock out only succeeds when there is enough, so stock never
     * goes below zero. A product that no longer exists is skipped, as in CI3.
     * Returns FALSE (and sets $error) when there isn't enough stock.
     */
    private function changeStock(int $productId, int $delta): bool
    {
        $builder = $this->db->table('products')
            ->set('qty', 'CAST(qty AS SIGNED) + ' . $delta, false)
            ->where('id', $productId);
        if ($delta < 0) {
            $builder->where('CAST(qty AS SIGNED) >=', -$delta, false);
        }
        $builder->update();

        if ($delta < 0 && $this->db->affectedRows() === 0) {
            $product = $this->db->table('products')->select('name, qty')->where('id', $productId)->get()->getRowArray();
            if ($product) {
                $this->error = sprintf('Not enough stock for "%s" (%d left).', $product['name'], (int) $product['qty']);

                return false;
            }
        }

        return true;
    }

    /**
     * BILPR- plus 4 random hex characters, as CI3, but never one already used.
     */
    private function newBillNo(): string
    {
        do {
            $billNo = 'BILPR-' . strtoupper(bin2hex(random_bytes(2)));
        } while ($this->db->table('orders')->where('bill_no', $billNo)->countAllResults() > 0);

        return $billNo;
    }
}
