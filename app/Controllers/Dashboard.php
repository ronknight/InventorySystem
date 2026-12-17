<?php

namespace App\Controllers;

/**
 * Port of CI3 application/controllers/Dashboard.php.
 *
 * Differences from CI3:
 * - No login check in the constructor: task 5 adds AuthFilter on the route instead.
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
            // TODO task 5: (int) session()->get('id') === 1, once login sets the session.
            'is_admin'          => true,
            // TODO task 5: fill from the PermissionFilter / user's group.
            'user_permission'   => [],
            // TODO day 2: Model_company->getCompanyData(1).
            'company_data'      => [],
        ];

        return view('dashboard', $data);
    }
}
