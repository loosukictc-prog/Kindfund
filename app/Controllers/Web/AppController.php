<?php
namespace App\Controllers\Web;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;

class AppController extends BaseController {
    public function index(Request $request, Response $response): never {
        $response->view('app');
    }
    public function login(Request $request, Response $response): never {
        $response->view('auth.login');
    }

    // Admin users UI
    public function adminUsers(Request $request, Response $response): never {
        // Only allow directors and super admins to view this page
        $this->requireRole($request, $response, ['super_admin','director']);
        $response->view('admin.users');
    }

    // Director dashboard view
    public function directorDashboard(Request $request, Response $response): never {
        // Only directors and super admins may view the Director dashboard
        $this->requireRole($request, $response, ['super_admin','director']);
        $response->view('dashboard.director');
    }
}
