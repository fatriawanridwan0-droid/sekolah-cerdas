<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class AuditRequestMiddleware
{
    /** @var array<int,string> */
    private array $sensitiveKeys = [
        'password', 'password_confirmation', 'password_confirm', 'current_password',
        'new_password', 'token', '_token', 'api_key', 'apikey', 'secret', 'authorization',
        'cookie', 'remember_token', 'session',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);
        $exception = null;
        try {
            $response = $next($request);
            return $response;
        } catch (\Throwable $e) {
            $exception = $e;
            throw $e;
        } finally {
            try {
                $this->log($request, isset($response) ? $response : null, $start, $exception);
            } catch (\Throwable $e) {
                Log::warning('AuditRequestMiddleware gagal: ' . $e->getMessage());
            }
        }
    }

    private function log(Request $request, ?Response $response, float $start, ?\Throwable $exception): void
    {
        $path = '/' . ltrim($request->path(), '/');
        if ($this->shouldSkip($request, $path)) {
            return;
        }

        $status = $response ? $response->getStatusCode() : 500;
        $durationMs = (int) round((microtime(true) - $start) * 1000);
        $route = optional($request->route())->getName();
        $validationErrors = $this->extractValidationErrors($request, $response);
        $action = $this->inferAction($request->method(), $path, $route, $status, $exception, $validationErrors);

        $requestPayload = $this->maskedPayload($request);
        $responsePayload = $this->responseSummary($request, $response, $exception);
        if (!empty($validationErrors)) {
            $responsePayload['validation_errors'] = $validationErrors;
            $responsePayload['result'] = 'failed_validation';
        } elseif ($status >= 200 && $status < 400) {
            $responsePayload['result'] = $response && $response->isRedirection() ? 'redirect' : 'ok';
        } elseif ($status >= 400) {
            $responsePayload['result'] = 'failed';
        }

        $eventType = 'http.' . strtolower($request->method()) . '.' . $status;
        if (!empty($validationErrors)) {
            $eventType .= '.validation_failed';
        } elseif ($exception || $status >= 500) {
            $eventType .= '.error';
        }

        $details = [
            'action' => $action,
            'url' => $request->fullUrl(),
            'path' => $path,
            'method' => $request->method(),
            'route' => $route,
            'status_code' => $status,
            'status_text' => $this->statusText($status, $validationErrors, $exception),
            'duration_ms' => $durationMs,
            'user_agent' => (string) $request->userAgent(),
            'referrer' => $request->headers->get('referer'),
            'ip_address' => $request->ip(),
            'actor_id' => $request->user()?->id,
            'request_payload' => $requestPayload,
            'response' => $responsePayload,
        ];
        if (!empty($validationErrors)) {
            $details['validation_errors'] = $validationErrors;
        }
        if ($exception) {
            $details['error'] = [
                'type' => get_class($exception),
                'message' => $this->limit($exception->getMessage(), 1000),
                'file' => basename((string) $exception->getFile()),
                'line' => $exception->getLine(),
            ];
        }

        DB::table('audit_logs')->insert([
            'actor_id' => $request->user()?->id,
            'event_type' => $eventType,
            'entity_type' => 'http_request',
            'entity_id' => null,
            'details' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip_address' => $request->ip(),
        ]);
    }

    private function shouldSkip(Request $request, string $path): bool
    {
        // Hindari noise aset statis.
        if (preg_match('/\.(css|js|map|png|jpg|jpeg|gif|svg|ico|woff2?|ttf|eot)$/i', $path)) {
            return true;
        }
        // Hindari loop/log noise endpoint detail audit itu sendiri.
        if (preg_match('#^/admin/audit-logs/\d+$#', $path) && $request->isMethod('get')) {
            return true;
        }
        return false;
    }

    private function inferAction(string $method, string $path, ?string $route, int $status, ?\Throwable $exception, array $validationErrors = []): string
    {
        if (!empty($validationErrors)) return 'failed';
        if ($exception || $status >= 500) return 'error';
        if ($status >= 400) return 'failed';
        $m = strtoupper($method);
        if ($m === 'GET') return 'view';
        if ($m === 'DELETE') return 'deleted';
        $p = strtolower($path . ' ' . ($route ?? ''));
        if (str_contains($p, 'delete') || str_contains($p, 'destroy')) return 'deleted';
        if (str_contains($p, 'update') || str_contains($p, 'edit') || str_contains($p, 'toggle') || str_contains($p, 'reset') || str_contains($p, 'sync') || str_contains($p, 'activate')) return 'updated';
        if ($m === 'POST' || $m === 'PUT' || $m === 'PATCH') return 'created_or_updated';
        return 'other';
    }

    private function extractValidationErrors(Request $request, ?Response $response): array
    {
        $errors = [];
        try {
            if ($request->hasSession()) {
                $session = $request->session();
                $bag = $session->get('errors');
                if (is_object($bag) && method_exists($bag, 'all')) {
                    $errors = array_values((array) $bag->all());
                } elseif (is_array($bag)) {
                    $errors = $bag;
                }
                // fallback untuk beberapa kasus
                if (empty($errors) && $session->has('_old_input') && $response && $response->isRedirection() && $request->isMethod('post')) {
                    // tidak ada pesan error jelas; jangan tandai gagal
                }
            }
        } catch (\Throwable $e) {
            return [];
        }
        $errors = array_slice(array_map(fn ($v) => $this->limit((string) $v, 300), $errors), 0, 20);
        return $errors;
    }

    private function statusText(int $status, array $validationErrors = [], ?\Throwable $exception = null): string
    {
        if (!empty($validationErrors)) return 'Validation Failed';
        if ($exception) return 'Server Error';
        return match (true) {
            $status >= 200 && $status < 300 => 'OK',
            $status >= 300 && $status < 400 => 'Redirect',
            $status === 401 => 'Unauthorized',
            $status === 403 => 'Forbidden',
            $status === 404 => 'Not Found',
            $status === 419 => 'Page Expired',
            $status === 422 => 'Validation Error',
            $status >= 400 && $status < 500 => 'Client Error',
            $status >= 500 => 'Server Error',
            default => 'Unknown',
        };
    }

    private function maskedPayload(Request $request): array
    {
        $data = $request->except(['_token']);
        $masked = $this->mask($data);
        $query = $this->mask($request->query());
        $payload = [
            'query' => $query,
            'body' => $masked,
        ];
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json !== false && strlen($json) > 4000) {
            return ['_truncated' => true, 'query_keys' => array_keys($query), 'body_keys' => array_keys((array) $masked)];
        }
        return $payload;
    }

    private function responseSummary(Request $request, ?Response $response, ?\Throwable $exception): array
    {
        if ($exception) {
            return ['type' => 'exception', 'status_code' => 500];
        }
        if (! $response) {
            return ['type' => 'none'];
        }
        $contentType = (string) $response->headers->get('Content-Type', '');
        $summary = [
            'status_code' => $response->getStatusCode(),
            'content_type' => $contentType,
        ];
        if ($response->isRedirection()) {
            $summary['redirect_to'] = $response->headers->get('Location');
            return $summary;
        }
        $content = (string) $response->getContent();
        $summary['size'] = strlen($content);
        if (str_contains($contentType, 'application/json')) {
            $decoded = json_decode($content, true);
            $summary['json'] = $this->mask(is_array($decoded) ? $decoded : ['raw' => $this->limit($content, 2000)]);
            $json = json_encode($summary['json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json !== false && strlen($json) > 4000) {
                $summary['json'] = ['_truncated' => true];
            }
        } elseif (str_contains($contentType, 'text/html')) {
            $summary['html'] = ['_omitted' => true, 'title' => $this->extractTitle($content)];
        } else {
            $summary['body'] = $this->limit($content, 1000);
        }
        return $summary;
    }

    private function mask(mixed $value): mixed
    {
        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                $key = is_string($k) ? strtolower($k) : $k;
                if (is_string($key) && $this->isSensitiveKey($key)) {
                    $out[$k] = '[MASKED]';
                } else {
                    $out[$k] = $this->mask($v);
                }
            }
            return $out;
        }
        if (is_string($value) && strlen($value) > 2000) {
            return $this->limit($value, 2000);
        }
        return $value;
    }

    private function isSensitiveKey(string $key): bool
    {
        foreach ($this->sensitiveKeys as $s) {
            if ($key === $s || str_contains($key, $s)) return true;
        }
        return false;
    }

    private function extractTitle(string $html): ?string
    {
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
            return trim(html_entity_decode(strip_tags($m[1])));
        }
        return null;
    }

    private function limit(string $value, int $max): string
    {
        if (strlen($value) <= $max) return $value;
        return substr($value, 0, $max) . '...[TRUNCATED]';
    }
}
