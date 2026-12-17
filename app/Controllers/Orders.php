<?php

namespace App\Controllers;

use App\Models\Model_company;
use App\Models\Model_orders;
use App\Models\Model_products;

/**
 * Port of CI3 application/controllers/Orders.php: list, create/update forms, AJAX product
 * lookups, AJAX delete and the printable invoice.
 * Permission checks live on the routes ('permission:<key>').
 *
 * Fixed from CI3:
 * - The edit form shows the order's real paid status (CI3 always preselected "Paid",
 *   so saving any edit marked an unpaid order as paid).
 * - Deleting an order puts its stock back (see Model_orders::remove()).
 * - The invoice HTML lives in a view, and a deleted product no longer breaks it.
 */
class Orders extends BaseController
{
    protected Model_orders $orders;

    public function __construct()
    {
        $this->orders = new Model_orders();
    }

    /**
     * GET /orders
     */
    public function index()
    {
        return $this->render('orders/index', ['page_title' => 'Manage Orders']);
    }

    /**
     * GET /orders/fetchOrdersData — rows: [bill no, customer, phone, date, item count, net, paid, buttons?]
     */
    public function fetchOrdersData()
    {
        $showActions = $this->can('updateOrder') || $this->can('viewOrder') || $this->can('deleteOrder');
        $result      = ['data' => []];

        foreach ($this->orders->getOrdersData() as $row) {
            $id      = (int) $row['id'];
            $buttons = '';

            if ($this->can('viewOrder')) {
                $buttons .= '<a target="_blank" rel="noopener" href="' . base_url('orders/printDiv/' . $id) . '" class="btn btn-default"><i class="fa fa-print"></i></a>';
            }

            if ($this->can('updateOrder')) {
                $buttons .= ' <a href="' . base_url('orders/update/' . $id) . '" class="btn btn-default"><i class="fa fa-pencil"></i></a>';
            }

            if ($this->can('deleteOrder')) {
                $buttons .= ' <button type="button" class="btn btn-default" onclick="removeFunc(' . $id . ')" data-toggle="modal" data-target="#removeModal"><i class="fa fa-trash"></i></button>';
            }

            $paid = ((int) $row['paid_status'] === 1)
                ? '<span class="label label-success">Paid</span>'
                : '<span class="label label-warning">Not Paid</span>';

            $cells = [
                esc($row['bill_no']),
                esc($row['customer_name']),
                esc($row['customer_phone']),
                date('d-m-Y h:i a', (int) $row['date_time']),
                $this->orders->countOrderItem($id),
                esc($row['net_amount']),
                $paid,
            ];
            if ($showActions) {
                $cells[] = $buttons;
            }
            $result['data'][] = $cells;
        }

        return $this->response->setJSON($result);
    }

    /**
     * GET|POST /orders/create
     */
    public function create()
    {
        if (! $this->request->is('post')) {
            return $this->render('orders/create', $this->formData('Add Order'));
        }

        $company = (new Model_company())->getCompanyData(1) ?? [];
        $items   = $this->validate($this->rules())
            ? $this->orders->buildItems((array) $this->request->getPost('product'), (array) $this->request->getPost('qty'))
            : null;
        $totals = $items ? $this->orders->calculateTotals($items, $this->request->getPost('discount'), $company) : null;

        if (! $items || ! $totals) {
            session()->setFlashdata('error', $this->orders->error ?: 'Please check the products, quantities and discount.');

            return $this->render('orders/create', $this->formData('Add Order'));
        }

        $orderId = $this->orders->create($this->customerFields() + [
            'paid_status' => 2,
            'user_id'     => (int) session()->get('id'),
        ], $items, $totals);

        if (! $orderId) {
            session()->setFlashdata('error', $this->orders->error ?: 'Error occurred!!');

            return $this->render('orders/create', $this->formData('Add Order'));
        }

        session()->setFlashdata('success', 'Successfully created');

        return redirect()->to('orders/update/' . $orderId);
    }

    /**
     * GET|POST /orders/update/(:num)
     */
    public function update($id)
    {
        $id    = (int) $id;
        $order = $this->orders->getOrdersData($id);
        if (! $order) {
            return redirect()->to('orders');
        }

        if ($this->request->is('post')) {
            $company = (new Model_company())->getCompanyData(1) ?? [];
            $items   = $this->validate($this->rules())
                ? $this->orders->buildItems((array) $this->request->getPost('product'), (array) $this->request->getPost('qty'), $this->orders->keepRates($id))
                : null;
            $totals = $items ? $this->orders->calculateTotals($items, $this->request->getPost('discount'), $company) : null;

            if ($items && $totals) {
                $paid = (int) $this->request->getPost('paid_status');
                if ($paid !== 1 && $paid !== 2) {
                    $paid = (int) $order['paid_status'];
                }

                // user_id stays the person who created the order.
                $ok = $this->orders->update($id, $this->customerFields() + [
                    'paid_status' => $paid,
                ], $items, $totals);

                session()->setFlashdata($ok ? 'success' : 'error', $ok ? 'Successfully updated' : ($this->orders->error ?: 'Error occurred!!'));

                return redirect()->to('orders/update/' . $id);
            }

            session()->setFlashdata('error', $this->orders->error ?: 'Please check the products, quantities and discount.');
        }

        $orderItems = $this->orders->getOrdersItemData($id);
        $data       = $this->formData('Update Order');
        $data['products'] = $this->withOrderProducts($data['products'], $orderItems);

        return $this->render('orders/edit', $data + [
            'order_data' => [
                'order'      => $order,
                'order_item' => $orderItems,
            ],
        ]);
    }

    /**
     * The edit form's product list: the active products plus any product already on
     * this order that has since been made inactive or deleted, so its line still shows
     * and the order can be saved.
     */
    private function withOrderProducts(array $products, array $orderItems): array
    {
        $listed = array_column($products, null, 'id');
        $model  = new Model_products();
        foreach ($orderItems as $item) {
            $pid = (int) $item['product_id'];
            if (isset($listed[$pid])) {
                continue;
            }
            $product      = $model->getProductData($pid);
            $listed[$pid] = $product ?: ['id' => $pid, 'name' => '(deleted product)', 'price' => $item['rate']];
        }

        return array_values($listed);
    }

    /**
     * POST /orders/getProductValueById — one product (price etc.) for an order line. AJAX.
     */
    public function getProductValueById()
    {
        $id = (int) $this->request->getPost('product_id');

        return $this->response->setJSON($id ? ((new Model_products())->getProductData($id) ?? []) : []);
    }

    /**
     * POST /orders/getTableProductRow — the available products for a new order line. AJAX.
     */
    public function getTableProductRow()
    {
        return $this->response->setJSON((new Model_products())->getActiveProductData());
    }

    /**
     * POST /orders/remove  (order_id in the body) — AJAX.
     */
    public function remove()
    {
        $orderId = (int) $this->request->getPost('order_id');

        if (! $orderId) {
            return $this->response->setJSON(['success' => false, 'messages' => 'Refersh the page again!!']);
        }

        return $this->response->setJSON($this->orders->remove($orderId)
            ? ['success' => true, 'messages' => 'Successfully removed']
            : ['success' => false, 'messages' => 'Error in the database while removing the order information']);
    }

    /**
     * GET /orders/printDiv/(:num) — printable invoice (opens the print dialog).
     */
    public function printDiv($id)
    {
        $order = $this->orders->getOrdersData((int) $id);
        if (! $order) {
            return redirect()->to('orders');
        }

        $products = new Model_products();
        $items    = [];
        foreach ($this->orders->getOrdersItemData((int) $id) as $item) {
            $items[] = $item + ['product_name' => $products->getProductData($item['product_id'])['name'] ?? '(deleted product)'];
        }

        return view('orders/invoice', [
            'order'   => $order,
            'items'   => $items,
            'company' => (new Model_company())->getCompanyData(1) ?? [],
        ]);
    }

    /* ------------------------------------------------------------------ */

    private function rules(): array
    {
        return [
            'product'          => ['label' => 'Product name', 'rules' => 'required'],
            'product.*'        => ['label' => 'Product name', 'rules' => 'required|is_natural_no_zero'],
            'qty.*'            => ['label' => 'Qty', 'rules' => 'required|is_natural_no_zero'],
            'customer_name'    => ['label' => 'Customer name', 'rules' => 'permit_empty|max_length[255]'],
            'customer_address' => ['label' => 'Customer address', 'rules' => 'permit_empty|max_length[255]'],
            'customer_phone'   => ['label' => 'Customer phone', 'rules' => 'permit_empty|max_length[255]'],
        ];
    }

    /**
     * The customer columns (NOT NULL in the schema, so '' when empty).
     */
    private function customerFields(): array
    {
        return [
            'customer_name'    => trim((string) $this->request->getPost('customer_name')),
            'customer_address' => trim((string) $this->request->getPost('customer_address')),
            'customer_phone'   => trim((string) $this->request->getPost('customer_phone')),
        ];
    }

    /**
     * Data the create/edit forms need. company_data also feeds the footer.
     */
    private function formData(string $title): array
    {
        $company = (new Model_company())->getCompanyData(1) ?? [];

        return [
            'page_title'         => $title,
            'company_data'       => $company,
            'is_vat_enabled'     => (float) ($company['vat_charge_value'] ?? 0) > 0,
            'is_service_enabled' => (float) ($company['service_charge_value'] ?? 0) > 0,
            'products'           => (new Model_products())->getActiveProductData(),
        ];
    }
}
