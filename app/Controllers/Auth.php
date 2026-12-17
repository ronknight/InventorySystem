<?php

namespace App\Controllers;

use App\Models\Model_auth;

/**
 * Port of CI3 application/controllers/Auth.php.
 *
 * Differences from CI3:
 * - redirect() no longer exits: every redirect is returned.
 * - form_validation becomes $this->validate().
 * - These routes have no auth filter (they must be reachable while signed out).
 */
class Auth extends BaseController
{
    /**
     * GET shows the form; POST checks the credentials.
     * Route: $routes->match(['GET', 'POST'], 'auth/login', 'Auth::login')
     */
    public function login()
    {
        // CI3 logged_in(): already signed in, so skip the form.
        if (session()->get('logged_in')) {
            return redirect()->to('dashboard');
        }

        if (! $this->request->is('post')) {
            return view('login');
        }

        $rules = [
            'email'    => 'required',
            'password' => 'required',
        ];

        if (! $this->validate($rules)) {
            // validation_list_errors() in the view shows what was missing.
            return view('login');
        }

        $email    = trim((string) $this->request->getPost('email'));
        $password = (string) $this->request->getPost('password');

        $auth = new Model_auth();
        $user = $auth->check_email($email) ? $auth->login($email, $password) : false;

        if (! $user) {
            // One message for an unknown email and a wrong password,
            // so the form can't be used to find which emails exist.
            return view('login', ['errors' => 'Incorrect username/password combination']);
        }

        // New session id on login prevents session fixation.
        session()->regenerate(true);
        session()->set([
            'id'        => $user['id'],
            'username'  => $user['username'],
            'email'     => $user['email'],
            'logged_in' => true,
        ]);

        return redirect()->to('dashboard');
    }

    /**
     * Clears the session and goes back to the login page.
     */
    public function logout()
    {
        session()->destroy();

        return redirect()->to('auth/login');
    }
}
