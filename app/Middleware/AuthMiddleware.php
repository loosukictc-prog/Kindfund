<?php
namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\JWT;
use App\Core\Session;

class AuthMiddleware {
    public function handle(Request $request, Response $response, callable $next): void {
        $token = $request->bearerToken() ?? Session::get('auth_token');
        if (!$token || !JWT::verify($token)) {
            if ($request->isAjax() || $request->isJson()) {
                $response->status(401)->json(['success' => false, 'message' => 'Unauthenticated']);
            } else {
                $base = str_replace('/index.php', '', $_SERVER['SCRIPT_NAME']);
                $response->redirect($base . '/login');
            }
        }
        $next($request, $response);
    }
}
