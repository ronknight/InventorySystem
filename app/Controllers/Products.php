<?php

namespace App\Controllers;

use App\Models\Model_attributes;
use App\Models\Model_brands;
use App\Models\Model_category;
use App\Models\Model_products;
use App\Models\Model_stores;

/**
 * Port of CI3 application/controllers/Products.php: list (DataTables + AJAX delete),
 * create and update forms with an image upload.
 * Permission checks live on the routes ('permission:<key>').
 *
 * Fixed from CI3:
 * - "Out of stock !" is shown (CI3 checked qty <= 10 first, so it never got there).
 * - Price must be a number, qty a whole number >= 0, and the store must exist.
 * - A product whose store was deleted no longer breaks the list.
 * - The new image path is saved in the same update as the other fields.
 */
class Products extends BaseController
{
    /** Where uploads go, relative to the project root; also the prefix saved in products.image (as in CI3). */
    private const UPLOAD_DIR = 'assets/images/product_image';

    protected Model_products $products;

    public function __construct()
    {
        $this->products = new Model_products();
    }

    /**
     * GET /products
     */
    public function index()
    {
        return $this->render('products/index', ['page_title' => 'Products']);
    }

    /**
     * GET /products/fetchProductData — rows: [image, sku, name, price, qty + status, store, availability, buttons?]
     */
    public function fetchProductData()
    {
        $stores      = array_column((new Model_stores())->getStoresData(), 'name', 'id');
        $showActions = $this->can('updateProduct') || $this->can('deleteProduct');
        $result      = ['data' => []];

        foreach ($this->products->getProductData() as $row) {
            $id      = (int) $row['id'];
            $buttons = '';

            if ($this->can('updateProduct')) {
                $buttons .= '<a href="' . base_url('products/update/' . $id) . '" class="btn btn-default"><i class="fa fa-pencil"></i></a>';
            }

            if ($this->can('deleteProduct')) {
                $buttons .= ' <button type="button" class="btn btn-default" onclick="removeFunc(' . $id . ')" data-toggle="modal" data-target="#removeModal"><i class="fa fa-trash"></i></button>';
            }

            $img = $row['image'] !== ''
                ? '<img src="' . esc(base_url($row['image']), 'attr') . '" alt="' . esc($row['name'], 'attr') . '" class="img-circle" width="50" height="50" />'
                : '';

            $availability = ((int) $row['availability'] === 1)
                ? '<span class="label label-success">Active</span>'
                : '<span class="label label-warning">Inactive</span>';

            $qty       = (int) $row['qty'];
            $qtyStatus = '';
            if ($qty <= 0) {
                $qtyStatus = '<span class="label label-danger">Out of stock !</span>';
            } elseif ($qty <= 10) {
                $qtyStatus = '<span class="label label-warning">Low !</span>';
            }

            $cells = [
                $img,
                esc($row['sku']),
                esc($row['name']),
                esc($row['price']),
                esc($row['qty']) . ' ' . $qtyStatus,
                esc($stores[$row['store_id']] ?? ''),
                $availability,
            ];
            if ($showActions) {
                $cells[] = $buttons;
            }
            $result['data'][] = $cells;
        }

        return $this->response->setJSON($result);
    }

    /**
     * GET|POST /products/create
     */
    public function create()
    {
        if (! $this->request->is('post')) {
            return $this->render('products/create', $this->formData());
        }

        if (! $this->validate($this->rules())) {
            return $this->render('products/create', $this->formData());
        }

        $image = '';
        if ($this->imageGiven()) {
            $image = $this->uploadImage();
            if ($image === null) {
                return $this->render('products/create', $this->formData());
            }
        }

        $created = $this->products->create($this->productFields() + ['image' => $image]);

        if (! $created) {
            session()->setFlashdata('error', 'Error occurred!!');

            return redirect()->to('products/create');
        }

        session()->setFlashdata('success', 'Successfully created');

        return redirect()->to('products');
    }

    /**
     * GET|POST /products/update/(:num)
     */
    public function update($id)
    {
        $id      = (int) $id;
        $product = $this->products->getProductData($id);
        if (! $product) {
            return redirect()->to('products');
        }

        if (! $this->request->is('post') || ! $this->validate($this->rules())) {
            return $this->render('products/edit', $this->formData() + ['product_data' => $product]);
        }

        $fields = $this->productFields();

        if ($this->imageGiven()) {
            $image = $this->uploadImage();
            if ($image === null) {
                return $this->render('products/edit', $this->formData() + ['product_data' => $product]);
            }
            $fields['image'] = $image;
        }

        if (! $this->products->update($fields, $id)) {
            session()->setFlashdata('error', 'Error occurred!!');

            return redirect()->to('products/update/' . $id);
        }

        session()->setFlashdata('success', 'Successfully updated');

        return redirect()->to('products');
    }

    /**
     * POST /products/remove  (product_id in the body) — AJAX.
     */
    public function remove()
    {
        $productId = (int) $this->request->getPost('product_id');

        if (! $productId) {
            return $this->response->setJSON(['success' => false, 'messages' => 'Refersh the page again!!']);
        }

        return $this->response->setJSON($this->products->remove($productId)
            ? ['success' => true, 'messages' => 'Successfully removed']
            : ['success' => false, 'messages' => 'Error in the database while removing the product information']);
    }

    /* ------------------------------------------------------------------ */

    /**
     * Dropdown data for the create/edit forms.
     */
    private function formData(): array
    {
        $attributes = new Model_attributes();
        $withValues = [];
        foreach ($attributes->getActiveAttributeData() as $attribute) {
            $withValues[] = [
                'attribute_data'  => $attribute,
                'attribute_value' => $attributes->getAttributeValueData($attribute['id']),
            ];
        }

        return [
            'page_title' => 'Products',
            'attributes' => $withValues,
            'brands'     => (new Model_brands())->getActiveBrands(),
            'category'   => (new Model_category())->getActiveCategroy(),
            'stores'     => (new Model_stores())->getActiveStore(),
        ];
    }

    private function rules(): array
    {
        return [
            'product_name' => ['label' => 'Product name', 'rules' => 'required|max_length[255]'],
            'sku'          => ['label' => 'SKU', 'rules' => 'required|max_length[255]'],
            'price'        => ['label' => 'Price', 'rules' => 'required|decimal|greater_than_equal_to[0]'],
            'qty'          => ['label' => 'Qty', 'rules' => 'required|is_natural'],
            'store'        => ['label' => 'Store', 'rules' => 'required|is_natural_no_zero|is_not_unique[stores.id]'],
            'availability' => ['label' => 'Availability', 'rules' => 'required|in_list[1,2]'],
        ];
    }

    /**
     * The product columns from the form. The multi-selects are stored as JSON arrays of
     * id strings, the same shape CI3 wrote (["3","5"]), so old and new rows read the same.
     */
    private function productFields(): array
    {
        $ids = function (string $field): array {
            $posted = $this->request->getPost($field);

            return array_values(array_map('strval', array_filter(array_map('intval', is_array($posted) ? $posted : []))));
        };

        return [
            'name'               => trim((string) $this->request->getPost('product_name')),
            'sku'                => trim((string) $this->request->getPost('sku')),
            'price'              => trim((string) $this->request->getPost('price')),
            'qty'                => (string) (int) $this->request->getPost('qty'),
            'description'        => trim((string) $this->request->getPost('description')),
            'attribute_value_id' => json_encode($ids('attributes_value_id')),
            'brand_id'           => json_encode($ids('brands')),
            'category_id'        => json_encode($ids('category')),
            'store_id'           => (int) $this->request->getPost('store'),
            'availability'       => (int) $this->request->getPost('availability'),
        ];
    }

    private function imageGiven(): bool
    {
        $file = $this->request->getFile('product_image');

        return $file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE;
    }

    /**
     * Validates and saves the uploaded image. Returns the path to store, or NULL
     * (with the reason in the validator, so validation_list_errors() shows it).
     */
    private function uploadImage(): ?string
    {
        $ok = $this->validate([
            'product_image' => [
                'label' => 'Product image',
                'rules' => 'uploaded[product_image]|is_image[product_image]'
                    . '|mime_in[product_image,image/jpg,image/jpeg,image/gif,image/png]'
                    . '|ext_in[product_image,jpg,jpeg,gif,png]|max_size[product_image,1000]',
            ],
        ]);

        $file = $this->request->getFile('product_image');
        if (! $ok || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }

        // A random name: never trust the name the browser sent.
        $name = $file->getRandomName();
        $file->move(ROOTPATH . self::UPLOAD_DIR, $name);

        // Only keep files that really are images.
        $saved = ROOTPATH . self::UPLOAD_DIR . '/' . $name;
        if (@getimagesize($saved) === false) {
            @unlink($saved);
            $this->validator->setError('product_image', 'The uploaded file is not a valid image.');

            return null;
        }

        return self::UPLOAD_DIR . '/' . $name;
    }
}
