<?php

namespace App\Controllers;

/**
 * Port of CI3 application/controllers/Dashboard.php.
 *
 * Differences from CI3:
 * - No login check in the constructor: the route's 'auth' filter does it.
 * - Counts use the query builder directly until Model_products, Model_orders,
 *   Model_users and Model_stores are ported (day 2). Then call their count methods.
 */
class Dashboard extends BaseController
{
    public function index()
    {
        $db = db_connect();

        $data = [
            'page_title'        => 'Dashboard',
            // Same queries as the CI3 countTotal*() model methods.
            'total_products'    => $db->table('products')->countAllResults(),
            'total_paid_orders' => $db->table('orders')->where('paid_status', 1)->countAllResults(),
            'total_users'       => $db->table('users')->countAllResults(),
            'total_stores'      => $db->table('stores')->where('active', 1)->countAllResults(),
            // CI3 rule: user id 1 is the admin.
            'is_admin'          => (int) session()->get('id') === 1,
            // TODO day 2: Model_company->getCompanyData(1).
            'company_data'      => [],
        ];

        // render() adds user_permission for the sidebar.
        return $this->render('dashboard', $data);
    }
}
