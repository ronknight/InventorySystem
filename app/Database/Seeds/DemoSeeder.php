<?php

namespace App\Database\Seeds;

use App\Libraries\Money;
use App\Models\Model_groups;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use Faker\Factory;
use RuntimeException;

/**
 * Demo data: php spark db:seed DemoSeeder (see docs/DEMO_DATA.md).
 *
 * Products and orders come from the Online Retail II subset in ./data
 * (CC BY 4.0, see data/NOTICE.md). Brands, stores, customers and the demo
 * users come from Faker with a fixed seed, so every run gives the same data.
 *
 * Safety:
 * - Refuses to run if `products` or `orders` already has rows.
 * - With DEMO_SEED_RESET=true it first EMPTIES orders_item, orders,
 *   products, brands, categories and stores, and removes the demo users.
 *   The company row, the groups you made and the admin user are kept.
 * - Everything after the reset runs in one transaction.
 *
 * Schema is not changed (Part A rule).
 */
class DemoSeeder extends Seeder
{
    private const FAKER_SEED = 2026;
    private const BRANDS     = 20;
    private const STORES     = 3;
    private const ADMIN_ID   = 1;

    /** Keyword rules on the product name, first match wins. */
    private const CATEGORY_RULES = [
        'Kitchen'         => '/\b(MUGS?|CUPS?|PLATES?|BOWLS?|CAKE\w*|TEA|JARS?|BAKING|LUNCH|SPOONS?)\b/i',
        'Bags'            => '/\bBAGS?\b/i',
        'Home & Lighting' => '/\b(CANDLES?|LIGHTS?|LANTERNS?|HOLDERS?|FRAMES?|CLOCKS?|CUSHIONS?|DOORMATS?)\b/i',
        'Stationery'      => '/\b(CARDS?|WRAP|PAPER|NOTEBOOKS?|PENS?|STICKERS?|TAPE)\b/i',
        'Party & Gifts'   => '/\b(PARTY|BUNTING|CHRISTMAS|GIFT)\b/i',
    ];
    private const DEFAULT_CATEGORY = 'General';

    /** Demo users. Passwords are documented in NOTICE.md and README; never use them anywhere real. */
    private const DEMO_USERS = [
        'staff'  => ['group' => 'Demo Staff',  'password' => 'staff-demo-2026'],
        'viewer' => ['group' => 'Demo Viewer', 'password' => 'viewer-demo-2026'],
    ];

    public function run()
    {
        $reset = filter_var(env('DEMO_SEED_RESET', false), FILTER_VALIDATE_BOOLEAN);

        if ($reset) {
            $this->reset();
        } elseif ($this->db->table('products')->countAllResults() > 0
            || $this->db->table('orders')->countAllResults() > 0) {
            CLI::error('products or orders already has rows. Nothing was changed.');
            CLI::write('To replace them with demo data, set DEMO_SEED_RESET=true (see docs/DEMO_DATA.md).');

            return;
        }

        $faker = Factory::create('en_GB');
        $faker->seed(self::FAKER_SEED);

        $products = $this->readCsv('products.csv');
        $orders   = $this->readCsv('orders.csv');
        $lines    = $this->readCsv('order_lines.csv');

        $this->db->transStart();

        $brandIds    = $this->seedBrands($faker);
        $storeIds    = $this->seedStores($faker);
        $categoryIds = $this->seedCategories();
        $productIds  = $this->seedProducts($faker, $products, $brandIds, $categoryIds, $storeIds);
        $orderCount  = $this->seedOrders($faker, $orders, $lines, $productIds);
        $this->seedUsers($faker);

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new RuntimeException('Demo seed failed and was rolled back.');
        }

        CLI::write(sprintf(
            'Demo data: %d brands, %d categories, %d stores, %d products, %d orders.',
            count($brandIds), count($categoryIds), count($storeIds), count($productIds), $orderCount
        ), 'green');
    }

    private function reset(): void
    {
        CLI::write('DEMO_SEED_RESET=true: emptying orders_item, orders, products, brands, categories, stores.', 'yellow');

        foreach (['orders_item', 'orders', 'products', 'brands', 'categories', 'stores'] as $table) {
            $this->db->table($table)->truncate();
        }

        $ids = array_column(
            $this->db->table('users')->select('id')->whereIn('username', array_keys(self::DEMO_USERS))
                ->where('id !=', self::ADMIN_ID)->get()->getResultArray(),
            'id'
        );
        if ($ids !== []) {
            $this->db->table('user_group')->whereIn('user_id', $ids)->delete();
            $this->db->table('users')->whereIn('id', $ids)->delete();
        }
    }

    /** @return list<array<string,string>> rows keyed by the header line */
    private function readCsv(string $file): array
    {
        $path = __DIR__ . '/data/' . $file;
        $fh   = @fopen($path, 'rb');
        if ($fh === false) {
            throw new RuntimeException("Missing {$path}. See docs/DEMO_DATA.md.");
        }

        $header = fgetcsv($fh, null, ',', '"', '');
        $rows   = [];
        while (($row = fgetcsv($fh, null, ',', '"', '')) !== false) {
            if ($row === [null]) {
                continue; // blank line
            }
            $rows[] = array_combine($header, $row);
        }
        fclose($fh);

        return $rows;
    }

    /** @return list<int> */
    private function seedBrands($faker): array
    {
        $ids = [];
        for ($i = 0; $i < self::BRANDS; $i++) {
            $this->db->table('brands')->insert(['name' => $faker->unique()->company(), 'active' => 1]);
            $ids[] = (int) $this->db->insertID();
        }

        return $ids;
    }

    /** @return list<int> */
    private function seedStores($faker): array
    {
        $ids = [];
        for ($i = 0; $i < self::STORES; $i++) {
            $this->db->table('stores')->insert(['name' => $faker->unique()->city() . ' Store', 'active' => 1]);
            $ids[] = (int) $this->db->insertID();
        }

        return $ids;
    }

    /** @return array<string,int> category name => id */
    private function seedCategories(): array
    {
        $ids = [];
        foreach ([...array_keys(self::CATEGORY_RULES), self::DEFAULT_CATEGORY] as $name) {
            $this->db->table('categories')->insert(['name' => $name, 'active' => 1]);
            $ids[$name] = (int) $this->db->insertID();
        }

        return $ids;
    }

    private function categoryFor(string $name): string
    {
        foreach (self::CATEGORY_RULES as $category => $pattern) {
            if (preg_match($pattern, $name)) {
                return $category;
            }
        }

        return self::DEFAULT_CATEGORY;
    }

    /** @return array<string,array{id:int,price:string}> sku => product */
    private function seedProducts($faker, array $products, array $brandIds, array $categoryIds, array $storeIds): array
    {
        $bySku = [];
        foreach ($products as $i => $p) {
            // A few products under 10 so the list shows "Low !".
            $qty = $faker->boolean(5) ? $faker->numberBetween(0, 9) : $faker->numberBetween(10, 500);

            $this->db->table('products')->insert([
                'name'               => $p['name'],
                'sku'                => $p['sku'],
                'price'              => $p['price'],
                'qty'                => (string) $qty,
                'image'              => '',
                'description'        => '',
                'attribute_value_id' => null,
                // Stored as JSON id arrays, like the products form does.
                'brand_id'           => json_encode([(string) $brandIds[$i % count($brandIds)]]),
                'category_id'        => json_encode([(string) $categoryIds[$this->categoryFor($p['name'])]]),
                'store_id'           => $storeIds[$i % count($storeIds)],
                'availability'       => 1,
            ]);
            $bySku[$p['sku']] = ['id' => (int) $this->db->insertID(), 'price' => $p['price']];
        }

        return $bySku;
    }

    /**
     * Orders keep the price on each line from the file. Totals use the
     * company's service and VAT rates. Stock is not changed: these are past sales.
     */
    private function seedOrders($faker, array $orders, array $lines, array $productIds): int
    {
        $company     = $this->db->table('company')->where('id', 1)->get()->getRowArray() ?? [];
        $serviceRate = (float) ($company['service_charge_value'] ?? 0);
        $vatRate     = (float) ($company['vat_charge_value'] ?? 0);

        $linesByInvoice = [];
        foreach ($lines as $line) {
            if (isset($productIds[$line['sku']])) {
                $linesByInvoice[$line['invoice']][] = $line;
            }
        }

        $count = 0;
        foreach ($orders as $order) {
            $items = $linesByInvoice[$order['invoice']] ?? [];
            if ($items === []) {
                continue;
            }

            $gross = 0.0;
            foreach ($items as &$item) {
                $item['amount'] = Money::line($item['price'], (int) $item['qty']);
                $gross += $item['amount'];
            }
            unset($item);

            $service = Money::percent($gross, $serviceRate);
            $vat     = Money::percent($gross, $vatRate);
            $time    = strtotime($order['invoice_date']);

            $this->db->table('orders')->insert([
                'bill_no'             => 'BILPR-' . $order['invoice'],
                'customer_name'       => $faker->name(),
                'customer_address'    => $faker->streetAddress() . ', ' . $faker->city() . ', ' . $order['country'],
                'customer_phone'      => $faker->phoneNumber(),
                'date_time'           => (string) $time,
                'gross_amount'        => sprintf('%.2f', $gross),
                'service_charge_rate' => (string) $serviceRate,
                'service_charge'      => sprintf('%.2f', $service),
                'vat_charge_rate'     => (string) $vatRate,
                'vat_charge'          => sprintf('%.2f', $vat),
                'net_amount'          => sprintf('%.2f', $gross + $service + $vat),
                'discount'            => '0',
                // The last month of the data is still unpaid.
                'paid_status'         => date('Y-m', $time) === '2011-12' ? 2 : 1,
                'user_id'             => self::ADMIN_ID,
            ]);
            $orderId = (int) $this->db->insertID();

            $rows = [];
            foreach ($items as $item) {
                $rows[] = [
                    'order_id'   => $orderId,
                    'product_id' => $productIds[$item['sku']]['id'],
                    'qty'        => (string) $item['qty'],
                    'rate'       => $item['price'],
                    'amount'     => sprintf('%.2f', $item['amount']),
                ];
            }
            $this->db->table('orders_item')->insertBatch($rows);
            $count++;
        }

        return $count;
    }

    /** A staff user (can sell, cannot manage users or settings) and a read-only viewer. */
    private function seedUsers($faker): void
    {
        $all = Model_groups::allPermissionKeys();

        $staff = array_values(array_filter($all, static fn ($k) => preg_match('/^(view|create|update)(Product|Order)$/', $k)
            || preg_match('/^view(Brand|Category|Store|Attribute|Reports|Profile)$/', $k)
            || $k === 'updateSetting'));
        $viewer = array_values(array_filter($all, static fn ($k) => str_starts_with($k, 'view') && $k !== 'viewUser' && $k !== 'viewGroup'));

        $groups = [
            'Demo Staff'  => $staff,
            'Demo Viewer' => $viewer,
        ];

        foreach (self::DEMO_USERS as $username => $info) {
            // `groups` is reserved in MySQL 8; the query builder quotes it.
            $group = $this->db->table('groups')->where('group_name', $info['group'])->get()->getRowArray();
            if ($group === null) {
                $this->db->table('groups')->insert([
                    'group_name' => $info['group'],
                    'permission' => serialize($groups[$info['group']]),
                ]);
                $groupId = (int) $this->db->insertID();
            } else {
                $groupId = (int) $group['id'];
            }

            if ($this->db->table('users')->where('username', $username)->countAllResults() > 0) {
                continue;
            }

            $this->db->table('users')->insert([
                'username'  => $username,
                'password'  => password_hash($info['password'], PASSWORD_DEFAULT),
                'email'     => $username . '@demo.invalid',
                'firstname' => $faker->firstName(),
                'lastname'  => $faker->lastName(),
                'phone'     => $faker->phoneNumber(),
                'gender'    => $faker->numberBetween(1, 2),
            ]);
            $this->db->table('user_group')->insert(['user_id' => (int) $this->db->insertID(), 'group_id' => $groupId]);
        }
    }
}
