<?php

namespace App\Filters;

use App\Models\Model_groups;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Replaces CI3 Admin_Controller::require_permission().
 *
 * Usage on a route: ['filter' => 'permission:viewBrand']  →  $arguments = ['viewBrand']
 * Several keys mean "any of them": 'permission:createOrder,updateOrder' lets in a user with either.
 * Put it after 'auth' (e.g. inside the auth route group) so a session exists.
 *
 * Never put it on the dashboard route: a denied user is redirected to the dashboard,
 * so that would loop forever.
 */
class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $needed = array_values(array_filter((array) $arguments));
        $userId = session()->get('id');

        // Fail closed: no permission named, or nobody signed in, means no access.
        if ($needed !== [] && $userId) {
            $permissions = (new Model_groups())->getUserPermissions((int) $userId);

            if (array_intersect($needed, $permissions) !== []) {
                return; // allowed (has at least one of the keys): carry on to the controller
            }
        }

        // AJAX endpoints (jQuery sends X-Requested-With) get JSON in the CI3 shape the pages expect.
        if ($request->isAJAX()) {
            return service('response')
                ->setStatusCode(403)
                ->setJSON(['success' => false, 'messages' => 'You do not have permission to do that.']);
        }

        return redirect()->to('dashboard');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        //
    }
}
