<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\Policy;
use CodeIgniter\Controller;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    protected BaseConnection $db;
    protected ?array $currentUser = null;
    protected string $currentRole = '';
    protected ?array $activeSchool = null;
    protected ?array $activeProgram = null;
    protected array $userSchools = [];
    protected array $schoolPrograms = [];

    /**
     * @param CLIRequest|IncomingRequest $request
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->db = db_connect();
        $this->loadUserContext();
    }

    protected function loadUserContext(): void
    {
        $uid = session()->get('user_id');
        if (! $uid) {
            return;
        }
        $user = $this->db->table('users')->where('id', (int) $uid)->get()->getRowArray();
        if (! $user || (int) $user['is_active'] !== 1) {
            session()->destroy();

            return;
        }
        $this->currentUser = $user;
        $this->currentRole = (string) (session()->get('active_role') ?? '');

        $isAdmin = $this->db->table('school_users')->where(['user_id' => (int) $uid, 'role' => 'admin'])->countAllResults() > 0;
        if ($isAdmin) {
            $this->userSchools = $this->db->table('schools')->orderBy('name', 'ASC')->get()->getResultArray();
        } else {
            $this->userSchools = $this->db->table('schools s')
                ->select('s.*, su.role')
                ->join('school_users su', 'su.school_id = s.id')
                ->where('su.user_id', (int) $uid)
                ->orderBy('s.name', 'ASC')
                ->get()->getResultArray();
        }

        $schoolId = (int) (session()->get('active_school_id') ?? 0);
        foreach ($this->userSchools as $sc) {
            if ((int) $sc['id'] === $schoolId) {
                $this->activeSchool = $sc;
                break;
            }
        }
        if (! $this->activeSchool && $this->userSchools !== []) {
            $this->activeSchool = $this->userSchools[0];
            session()->set('active_school_id', (int) $this->activeSchool['id']);
        }

        if ($this->activeSchool) {
            $this->schoolPrograms = $this->db->table('programs')
                ->where('school_id', (int) $this->activeSchool['id'])
                ->orderBy('fiscal_year', 'DESC')
                ->orderBy('id', 'DESC')
                ->get()->getResultArray();

            $progId = (int) (session()->get('active_program_id') ?? 0);
            foreach ($this->schoolPrograms as $pr) {
                if ((int) $pr['id'] === $progId) {
                    $this->activeProgram = $pr;
                    break;
                }
            }
            if (! $this->activeProgram && $this->schoolPrograms !== []) {
                $this->activeProgram = $this->schoolPrograms[0];
                session()->set('active_program_id', (int) $this->activeProgram['id']);
            }
        }
    }

    protected function programId(): int
    {
        if (! $this->activeProgram) {
            throw PageNotFoundException::forPageNotFound('Belum ada program aktif untuk sekolah ini. Buat program di menu Master Sekolah & Program.');
        }

        return (int) $this->activeProgram['id'];
    }

    protected function schoolId(): int
    {
        if (! $this->activeSchool) {
            throw PageNotFoundException::forPageNotFound('Belum ada sekolah aktif.');
        }

        return (int) $this->activeSchool['id'];
    }

    protected function can(string $ability): bool
    {
        return Policy::can($this->currentRole, $ability);
    }

    protected function denyIfCannot(string $ability): ?ResponseInterface
    {
        if (! $this->can($ability)) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(403)->setJSON(['error' => 'Anda tidak memiliki izin untuk aksi ini.']);
            }

            return redirect()->back()->with('error', 'Anda tidak memiliki izin untuk melakukan tindakan ini.');
        }

        return null;
    }

    protected function render(string $view, array $data = []): string
    {
        return view($view, array_merge([
            'currentUser'    => $this->currentUser,
            'currentRole'    => $this->currentRole,
            'activeSchool'   => $this->activeSchool,
            'activeProgram'  => $this->activeProgram,
            'userSchools'    => $this->userSchools,
            'schoolPrograms' => $this->schoolPrograms,
            'can'            => fn (string $ability): bool => $this->can($ability),
        ], $data));
    }
}
