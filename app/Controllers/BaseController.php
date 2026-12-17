<?php

namespace App\Controllers;

use App\Models\Model_company;
use App\Models\Model_groups;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * The signed-in user's permission keys (e.g. 'viewBrand'), loaded on every request
     * so a change to a group applies at once. Empty when signed out.
     * Same as CI3 Admin_Controller's $this->permission.
     */
    protected array $permissions = [];

    /**
     * @param CLIRequest|IncomingRequest $request
     *
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // Same as CI3's $autoload['helper'] = array('url', 'form'); 'form' gives validation_list_errors() etc.
        $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');

        $userId = session()->get('id');
        if (session()->get('logged_in') && $userId) {
            $this->permissions = (new Model_groups())->getUserPermissions((int) $userId);
        }
    }

    /**
     * Renders a page inside layouts/main with the data every page needs (CI3 render_template()):
     * user_permission for the sidebar and company_data for the footer.
     * The view itself must call $this->extend('layouts/main').
     */
    protected function render(string $view, array $data = []): string
    {
        $data['user_permission'] = $this->permissions;
        // The footer shows the company name on every page.
        $data['company_data'] ??= (new Model_company())->getCompanyData(1) ?? [];

        return view($view, $data);
    }

    /**
     * TRUE when the signed-in user has this permission key (CI3: in_array($key, $this->permission)).
     */
    protected function can(string $permission): bool
    {
        return in_array($permission, $this->permissions, true);
    }

    /**
     * TRUE when the signed-in user is in the built-in administrator group (id 1).
     * CI3 Admin_Controller::is_super_admin().
     */
    protected function isSuperAdmin(): bool
    {
        $userId = session()->get('id');
        if (! $userId) {
            return false;
        }

        $group = (new Model_groups())->getUserGroupByUserId((int) $userId);

        return isset($group['group_id']) && (int) $group['group_id'] === 1;
    }

    /**
     * The rule that stops privilege escalation: you can only hand out (or manage
     * someone who holds) permissions you hold yourself. Administrators can grant anything.
     */
    protected function canGrant(array $keys): bool
    {
        return $this->isSuperAdmin() || array_diff($keys, $this->permissions) === [];
    }

    /** The permission keys of one group ([] when the group doesn't exist). */
    protected function groupPermissions(int $groupId): array
    {
        $group = (new Model_groups())->getGroupData($groupId);

        return $group ? Model_groups::decodePermissions($group['permission']) : [];
    }

    /** The signed-in user's group id, or 0. */
    protected function ownGroupId(): int
    {
        $group = (new Model_groups())->getUserGroupByUserId((int) session()->get('id'));

        return (int) ($group['group_id'] ?? 0);
    }

    /**
     * Validation errors in the shape the CI3 page scripts expect after $this->validate() fails:
     * one entry per field, '<p class="text-danger">…</p>' or '' when the field is fine
     * (CI3: form_error($key) with set_error_delimiters).
     */
    protected function fieldErrors(array $rules): array
    {
        $messages = [];

        foreach (array_keys($rules) as $field) {
            $error            = $this->validator->getError($field);
            $messages[$field] = $error === '' ? '' : '<p class="text-danger">' . esc($error) . '</p>';
        }

        return $messages;
    }
}
