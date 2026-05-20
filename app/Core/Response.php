<?php
namespace App\Core;

class Response {
    private int $statusCode = 200;
    private array $headers  = [];

    public function status(int $code): self {
        $this->statusCode = $code;
        return $this;
    }

    public function header(string $key, string $value): self {
        $this->headers[$key] = $value;
        return $this;
    }

    public function json(mixed $data, int $status = 0): never {
        if ($status) $this->statusCode = $status;
        $this->sendHeaders('application/json');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function html(string $content, int $status = 0): never {
        if ($status) $this->statusCode = $status;
        $this->sendHeaders('text/html; charset=utf-8');
        echo $content;
        exit;
    }

    public function redirect(string $url, int $status = 302): never {
        http_response_code($status);
        header("Location: {$url}");
        exit;
    }

    public function download(string $filepath, string $filename): never {
        if (!file_exists($filepath)) {
            $this->json(['success' => false, 'message' => 'File not found'], 404);
        }
        header('Content-Type: application/octet-stream');
        header("Content-Disposition: attachment; filename=\"{$filename}\"");
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit;
    }

    public function view(string $view, array $data = []): never {
        extract($data);
        $viewPath = BASE_PATH . '/views/' . str_replace('.', '/', $view) . '.php';
        if (!file_exists($viewPath)) {
            $this->html("<h1>View Not Found: {$view}</h1>", 404);
        }
        ob_start();
        require $viewPath;
        $content = ob_get_clean();
        $this->html($content);
    }

    private function sendHeaders(string $contentType): void {
        http_response_code($this->statusCode);
        header("Content-Type: {$contentType}");
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        foreach ($this->headers as $key => $value) {
            header("{$key}: {$value}");
        }
    }
}
