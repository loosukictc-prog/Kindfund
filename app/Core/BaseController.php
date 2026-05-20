<?php
namespace App\Core;

use App\Helpers\AuditLogger;

abstract class BaseController {
    protected function json(Response $response, mixed $data, int $status = 200): never {
        $response->status($status)->json($data);
    }

    protected function success(Response $response, mixed $data = null, string $message = 'Success', int $status = 200): never {
        $this->json($response, ['success' => true, 'message' => $message, 'data' => $data], $status);
    }

    protected function error(Response $response, string $message, int $status = 400, mixed $errors = null): never {
        $payload = ['success' => false, 'message' => $message];
        if ($errors) $payload['errors'] = $errors;
        $this->json($response, $payload, $status);
    }

    protected function paginate(Response $response, array $items, int $total, int $page, int $perPage): never {
        $this->json($response, [
            'success' => true,
            'data'    => $items,
            'meta'    => [
                'total'        => $total,
                'per_page'     => $perPage,
                'current_page' => $page,
                'last_page'    => max(1, (int)ceil($total / $perPage)),
            ],
        ]);
    }

    protected function paginationParams(Request $request): array {
        $page    = max(1, (int)$request->query('page', 1));
        $perPage = min(100, max(5, (int)$request->query('per_page', 20)));
        $offset  = ($page - 1) * $perPage;
        return [$page, $perPage, $offset];
    }

    protected function currentUser(Request $request): ?array {
        $token = $request->bearerToken() ?? Session::get('auth_token');
        if (!$token) return null;
        $payload = JWT::payload($token);
        if (empty($payload['sub'])) return null;
        return $payload;
    }

    protected function requireAuth(Request $request, Response $response): array {
        $user = $this->currentUser($request);
        if (!$user) $this->error($response, 'Unauthenticated', 401);
        return $user;
    }

    protected function requireRole(Request $request, Response $response, array|string $roles): array {
        $user    = $this->requireAuth($request, $response);
        $allowed = is_array($roles) ? $roles : [$roles];
        if (!in_array($user['role'] ?? '', $allowed)) {
            $this->error($response, 'Forbidden: Insufficient permissions', 403);
        }
        return $user;
    }

    protected function sanitize(string $value): string {
        return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
    }
}
