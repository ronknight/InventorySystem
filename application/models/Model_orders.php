<?php 

class Model_orders extends CI_Model
{
	public function __construct()
	{
		parent::__construct();
	}

	/* get the orders data */
	public function getOrdersData($id = null)
	{
		if($id) {
			$sql = "SELECT * FROM `orders` WHERE id = ?";
			$query = $this->db->query($sql, array($id));
			return $query->row_array();
		}

		$sql = "SELECT * FROM `orders` ORDER BY id DESC";
		$query = $this->db->query($sql);
		return $query->result_array();
	}

	// get the orders item data
	public function getOrdersItemData($order_id = null)
	{
		if(!$order_id) {
			return false;
		}

		$sql = "SELECT * FROM `orders_item` WHERE order_id = ?";
		$query = $this->db->query($sql, array($order_id));
		return $query->result_array();
	}

	/*
		Builds the order lines from the posted products and quantities.
		Prices come from the products table, never from the browser, so a
		customer total can't be changed by editing hidden form fields.
		$keep_rates maps product_id => rate for lines already on the order,
		so editing an old order keeps the price it was sold at.
		Returns FALSE when any line is invalid.
	*/
	private function build_items($keep_rates = array())
	{
		$this->load->model('model_products');

		$products = (array) $this->input->post('product');
		$qtys = (array) $this->input->post('qty');

		$items = array();
		foreach (array_values($products) as $x => $product_id) {
			$product_id = trim((string) $product_id);
			$qty = isset($qtys[$x]) ? trim((string) $qtys[$x]) : '';

			if(!ctype_digit($product_id) || !ctype_digit($qty) || (int) $qty < 1) {
				return false;
			}

			$product_data = $this->model_products->getProductData((int) $product_id);
			if(empty($product_data)) {
				return false;
			}

			$rate = array_key_exists((int) $product_id, $keep_rates)
				? (float) $keep_rates[(int) $product_id]
				: (float) $product_data['price'];
			$amount = round($rate * (int) $qty, 2);

			$items[] = array(
				'product_id' => (int) $product_id,
				'qty' => (int) $qty,
				'rate' => $rate,
				'amount' => sprintf('%.2f', $amount),
			);
		}

		return $items ? $items : false;
	}

	/*
		Works out the order totals on the server from the order lines,
		the company's current charge rates and the posted discount.
		Returns FALSE when the discount is not a valid non-negative number.
	*/
	private function calculate_totals($items)
	{
		$this->load->model('model_company');
		$company = $this->model_company->getCompanyData(1);
		$service_rate = (isset($company['service_charge_value']) && $company['service_charge_value'] > 0) ? (float) $company['service_charge_value'] : 0;
		$vat_rate = (isset($company['vat_charge_value']) && $company['vat_charge_value'] > 0) ? (float) $company['vat_charge_value'] : 0;

		$gross = 0;
		foreach ($items as $item) {
			$gross += (float) $item['amount'];
		}
		$gross = round($gross, 2);

		$service = round(($gross / 100) * $service_rate, 2);
		$vat = round(($gross / 100) * $vat_rate, 2);

		$discount = trim((string) $this->input->post('discount'));
		if($discount === '') {
			$discount = 0;
		}
		elseif(!is_numeric($discount) || (float) $discount < 0) {
			return false;
		}
		$discount = round((float) $discount, 2);

		$total = round($gross + $service + $vat, 2);
		if($discount > $total) {
			$discount = $total;
		}

		return array(
			'gross_amount' => sprintf('%.2f', $gross),
			'service_charge_rate' => $service_rate,
			'service_charge' => ($service > 0) ? sprintf('%.2f', $service) : 0,
			'vat_charge_rate' => $vat_rate,
			'vat_charge' => ($vat > 0) ? sprintf('%.2f', $vat) : 0,
			'net_amount' => sprintf('%.2f', round($total - $discount, 2)),
			'discount' => $discount,
		);
	}

	public function create()
	{
		$items = $this->build_items();
		if($items === false) {
			return false;
		}

		$totals = $this->calculate_totals($items);
		if($totals === false) {
			return false;
		}

		$user_id = $this->session->userdata('id');
		$bill_no = 'BILPR-'.strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 4));
    	$data = array_merge(array(
    		'bill_no' => $bill_no,
    		'customer_name' => $this->input->post('customer_name'),
    		'customer_address' => $this->input->post('customer_address'),
    		'customer_phone' => $this->input->post('customer_phone'),
    		'date_time' => strtotime(date('Y-m-d h:i:s a')),
    		'paid_status' => 2,
    		'user_id' => $user_id
    	), $totals);

		$this->load->model('model_products');

		$this->db->trans_start();

		$this->db->insert('orders', $data);
		$order_id = $this->db->insert_id();

    	foreach ($items as $item) {
    		$item['order_id'] = $order_id;
    		$this->db->insert('orders_item', $item);

    		// now decrease the stock of the product
    		$product_data = $this->model_products->getProductData($item['product_id']);
    		$qty = (int) $product_data['qty'] - (int) $item['qty'];
    		$this->model_products->update(array('qty' => $qty), $item['product_id']);
    	}

		$this->db->trans_complete();

		return ($order_id && $this->db->trans_status()) ? $order_id : false;
	}

	public function countOrderItem($order_id)
	{
		if($order_id) {
			$sql = "SELECT * FROM `orders_item` WHERE order_id = ?";
			$query = $this->db->query($sql, array($order_id));
			return $query->num_rows();
		}
	}

	public function update($id)
	{
		if(!$id) {
			return false;
		}

		$existing = $this->getOrdersData($id);
		if(empty($existing)) {
			return false;
		}

		// lines already on the order keep the price they were sold at
		$get_order_item = $this->getOrdersItemData($id);
		$keep_rates = array();
		foreach ($get_order_item as $v) {
			$keep_rates[(int) $v['product_id']] = $v['rate'];
		}

		$items = $this->build_items($keep_rates);
		if($items === false) {
			return false;
		}

		$totals = $this->calculate_totals($items);
		if($totals === false) {
			return false;
		}

		$paid_status = (int) $this->input->post('paid_status');
		if($paid_status !== 1 && $paid_status !== 2) {
			$paid_status = (int) $existing['paid_status'];
		}

		$user_id = $this->session->userdata('id');
		$data = array_merge(array(
			'customer_name' => $this->input->post('customer_name'),
    		'customer_address' => $this->input->post('customer_address'),
    		'customer_phone' => $this->input->post('customer_phone'),
    		'paid_status' => $paid_status,
    		'user_id' => $user_id
    	), $totals);

		$this->load->model('model_products');

		$this->db->trans_start();

		$this->db->where('id', $id);
		$this->db->update('orders', $data);

		// first put the old quantities back into stock
		foreach ($get_order_item as $k => $v) {
			$product_data = $this->model_products->getProductData($v['product_id']);
			if(empty($product_data)) {
				continue;
			}
			$update_qty = (int) $v['qty'] + (int) $product_data['qty'];
			$this->model_products->update(array('qty' => $update_qty), $v['product_id']);
		}

		// now remove the order item data
		$this->db->where('order_id', $id);
		$this->db->delete('orders_item');

		// then add the new lines and take their quantities out of stock
    	foreach ($items as $item) {
    		$item['order_id'] = $id;
    		$this->db->insert('orders_item', $item);

    		$product_data = $this->model_products->getProductData($item['product_id']);
    		$qty = (int) $product_data['qty'] - (int) $item['qty'];
    		$this->model_products->update(array('qty' => $qty), $item['product_id']);
    	}

		$this->db->trans_complete();

		return $this->db->trans_status() ? true : false;
	}



	public function remove($id)
	{
		if($id) {
			$this->db->where('id', $id);
			$delete = $this->db->delete('orders');

			$this->db->where('order_id', $id);
			$delete_item = $this->db->delete('orders_item');
			return ($delete == true && $delete_item) ? true : false;
		}
	}

	public function countTotalPaidOrders()
	{
		$sql = "SELECT * FROM `orders` WHERE paid_status = ?";
		$query = $this->db->query($sql, array(1));
		return $query->num_rows();
	}

}