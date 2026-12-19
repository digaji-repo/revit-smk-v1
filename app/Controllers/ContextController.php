<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuthService;
use CodeIgniter\HTTP\RedirectResponse;

class ContextController extends BaseController
{
    public function switchContext(): RedirectResponse
    {
        $uid      = (int) session()->get('user_id');
        $schoolId = (int) $this->request->getPost('school_id');
        $progId   = $this->request->getPost('program_id') ? (int) $this->request->getPost('program_id') : null;

        if ((new AuthService($this->db))->switchContext($uid, $schoolId, $progId)) {
            return redirect()->back()->with('success', 'Konteks sekolah/program aktif diperbarui.');
        }

        return redirect()->back()->with('error', 'Anda tidak memiliki akses ke sekolah tersebut.');
    }
}
