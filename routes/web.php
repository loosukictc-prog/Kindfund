<?php
/**
 * Web Routes — serve the SPA shell
 */
use App\Controllers\Web\AppController;

// All web routes serve the main app shell (SPA)
$router->get('/',           [AppController::class, 'index']);
$router->get('/login',      [AppController::class, 'login']);
$router->get('/reset-password', [AppController::class, 'index']);
$router->get('/dashboard',  [AppController::class, 'index']);
// Director dashboard (server-rendered overview for Director role)
$router->get('/dashboard/director', [AppController::class, 'directorDashboard']);
$router->get('/employees',  [AppController::class, 'index']);
$router->get('/employees/{id}', [AppController::class, 'index']);
$router->get('/payroll',    [AppController::class, 'index']);
$router->get('/leave',      [AppController::class, 'index']);
$router->get('/children',   [AppController::class, 'index']);
$router->get('/attendance', [AppController::class, 'index']);
$router->get('/reports',    [AppController::class, 'index']);
$router->get('/settings',   [AppController::class, 'index']);
// Admin user management UI (server-rendered pages for admins)
$router->get('/admin/users',        [AppController::class, 'adminUsers']);
$router->get('/admin/users/{id}',   [AppController::class, 'adminUsers']);
