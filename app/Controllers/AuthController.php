<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuthService;
use CodeIgniter\HTTP\RedirectResponse;

class AuthController extends BaseController
{
    public function loginForm()
    {
        if (session()->get('user_id')) {
            return redirect()->to('/');
        }

        return view('auth/login', ['title' => 'Masuk']);
    }

    public function attempt(): RedirectResponse
    {
        $throttler = service('throttler');
        $key       = 'login_' . md5((string) $this->request->getIPAddress());
        if ($throttler->check($key, 10, MINUTE) === false) {
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan masuk. Tunggu 1 menit lalu coba lagi.');
        }

        $email    = (string) $this->request->getPost('email');
        $password = (string) $this->request->getPost('password');

        if ($email === '' || $password === '') {
            return redirect()->back()->withInput()->with('error', 'Email dan kata sandi wajib diisi.');
        }

        $res = (new AuthService($this->db))->attempt($email, $password);
        if (! $res['ok']) {
            return redirect()->back()->withInput()->with('error', $res['error']);
        }

        return redirect()->to('/')->with('success', 'Selamat datang, ' . $res['user']['name'] . '.');
    }

    public function quickLogin(): RedirectResponse
    {
        if (ENVIRONMENT !== 'development') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $roleKey = (string) $this->request->getPost('quick_role');
        $allowed = [
            'admin'     => 'admin@contoh.test',
            'bendahara' => 'bendahara@contoh.test',
        ];
        if (! isset($allowed[$roleKey])) {
            return redirect()->to('/login')->with('error', 'Pilihan akun login cepat tidak valid.');
        }

        $res = (new AuthService($this->db))->attemptQuickDev($allowed[$roleKey]);
        if (! $res['ok']) {
            return redirect()->to('/login')->with('error', $res['error']);
        }

        return redirect()->to('/')->with('success', 'Masuk cepat berhasil sebagai ' . $res['user']['name'] . '.');
    }

    public function logout(): RedirectResponse
    {
        (new AuthService($this->db))->logout();

        return redirect()->to('/login')->with('success', 'Anda telah keluar dari sistem.');
    }
}
