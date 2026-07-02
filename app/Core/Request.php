<?php
namespace App\Core;

class Request {
    private array $params = [];

    public function method(): string {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        // Support method override via POST — restricted to safe values only
        if ($method === 'POST' && isset($_POST['_method'])) {
            $allowed = ['PUT', 'PATCH', 'DELETE'];
            $override = strtoupper($_POST['_method']);
            if (in_array($override, $allowed, true)) {
                $method = $override;
            }
        }
        return $method;
    }

    public function uri(): string {
        return $_SERVER['REQUEST_URI'] ?? '/';
    }

    public function setParams(array $params): void {
        $this->params = $params;
    }

    public function param(string $key, mixed $default = null): mixed {
        return $this->params[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed {
        $body = $this->body();
        return $body[$key] ?? $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    public function all(): array {
        return array_merge($_GET, $_POST, $this->body(), $this->params);
    }

    public function query(string $key, mixed $default = null): mixed {
        return $_GET[$key] ?? $default;
    }

    public function body(): array {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            return json_decode($raw, true) ?? [];
        }
        return [];
    }

    public function file(string $key): array|null {
        return $_FILES[$key] ?? null;
    }

    public function header(string $key): ?string {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $key));
        return $_SERVER[$key] ?? $_SERVER['HTTP_' . strtoupper($key)] ?? null;
    }

    public function bearerToken(): ?string {
        $auth = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? null;
        // apache_request_headers() only exists under Apache mod_php
        if ($auth === null && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            $auth = $headers['Authorization'] ?? $headers['authorization'] ?? null;
        }
        if ($auth && preg_match('/Bearer\s+(.*)$/i', $auth, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    public function ip(): string {
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = trim(explode(',', $_SERVER[$key])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
            }
        }
        return '0.0.0.0';
    }

    public function isJson(): bool {
        return str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');
    }

    public function isAjax(): bool {
        return ($this->header('X-Requested-With') === 'XMLHttpRequest');
    }

    public function validate(array $rules): array {
        $errors = [];
        $data   = $this->all();
        foreach ($rules as $field => $ruleStr) {
            $fieldRules = explode('|', $ruleStr);
            foreach ($fieldRules as $rule) {
                $value = $data[$field] ?? null;
                if ($rule === 'required' && ($value === null || $value === '')) {
                    $errors[$field][] = "{$field} is required";
                } elseif (str_starts_with($rule, 'min:') && strlen((string)$value) < (int)substr($rule, 4)) {
                    $errors[$field][] = "{$field} must be at least " . substr($rule, 4) . " characters";
                } elseif (str_starts_with($rule, 'max:') && strlen((string)$value) > (int)substr($rule, 4)) {
                    $errors[$field][] = "{$field} must not exceed " . substr($rule, 4) . " characters";
                } elseif ($rule === 'email' && $value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field][] = "{$field} must be a valid email";
                } elseif ($rule === 'numeric' && $value !== null && !is_numeric($value)) {
                    $errors[$field][] = "{$field} must be numeric";
                }
            }
        }
        return $errors;
    }
}
