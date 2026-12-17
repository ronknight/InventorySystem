<?php

namespace App\Controllers;

use App\Models\Model_orders;
use App\Models\Model_products;
use App\Models\Model_stores;
use App\Models\Model_users;

/**
 * Port of CI3 application/controllers/Dashboard.php.
 *
 * Differences from CI3:
 * - No login check in the constructor: the route's 'auth' filter does it.
 */
class Dashboard extends BaseController
{
    public function index()
    {
        $data = [
            'page_title'        => 'Dashboard',
            'total_products'    => (new Model_products())->countTotalProducts(),
            'total_paid_orders' => (new Model_orders())->countTotalPaidOrders(),
            'total_users'       => (new Model_users())->countTotalUsers(),
            'total_stores'      => (new Model_stores())->countTotalStores(),
            // CI3 rule: user id 1 is the admin.
            'is_admin'          => (int) session()->get('id') === 1,
        ];

        // render() adds user_permission (sidebar) and company_data (footer).
        return $this->render('dashboard', $data);
    }
}
