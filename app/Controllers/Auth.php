<?php

namespace App\Controllers;

use App\Models\UserModel;

class Auth extends BaseController
{
    public function login()
    {
        if (session('user_id')) {
            return redirect()->to('dashboard');
        }

        $error    = '';
        $username = trim($this->str($this->request->getPost('username')));

        if ($this->request->is('post')) {
            $password = $this->str($this->request->getPost('password'));

            if (! empty($username) && ! empty($password)) {
                $user = model(UserModel::class)->getByUsernameOrEmail($username);

                if ($user && password_verify($password, $user->password)) {
                    session()->regenerate(true);
                    session()->set([
                        'user_id'    => $user->id,
                        'user_name'  => $user->name,
                        'user_email' => $user->email,
                        'logged_in'  => true,
                    ]);

                    return redirect()->to('dashboard');
                }

                $error = 'Username atau Password salah!';
            } else {
                $error = 'Username dan Password wajib diisi!';
            }
        }

        return view('auth/login', ['error' => $error, 'username' => $username]);
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to('login');
    }
}
