<?php

namespace App\Actions\Auditing;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RecordHttpAudit
{
    /** @var list<string> */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        '_token',
        'authorization',
        'cookie',
        'secret',
        'recovery_code',
        'two_factor',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /** @var list<string> */
    private const IGNORED_METHODS = ['HEAD', 'OPTIONS'];

    public function execute(Request $request, Response $response, User $user, float $startedAt): void
    {
        $method = strtoupper($request->method());

        if (in_array($method, self::IGNORED_METHODS, true)) {
            return;
        }

        $routeName = $request->route()?->getName();
        $redactTwoFactorCode = is_string($routeName) && str_contains($routeName, 'two-factor');

        AuditLog::query()->create([
            'user_id' => $user->getKey(),
            'user_name' => $user->name,
            'user_email' => $user->email,
            'request_id' => (string) Str::uuid(),
            'method' => $method,
            'route_name' => $routeName,
            'path' => '/'.ltrim($request->path(), '/'),
            'route_parameters' => $this->normalizeRouteParameters($request),
            'request_data' => $method === 'GET' ? null : $this->sanitize($request->all(), $redactTwoFactorCode),
            'status_code' => $response->getStatusCode(),
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
            'duration_ms' => max(0, (int) round((microtime(true) - $startedAt) * 1000)),
            'occurred_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeRouteParameters(Request $request): array
    {
        $route = $request->route();
        if ($route === null) {
            return [];
        }

        $normalized = [];
        foreach ($route->parameters() as $key => $value) {
            $normalized[(string) $key] = $value instanceof Model ? $value->getRouteKey() : $value;
        }

        return $normalized;
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function sanitize(array $data, bool $redactTwoFactorCode = false): array
    {
        foreach ($data as $key => $value) {
            $lowerKey = Str::lower((string) $key);

            if ($this->isSensitiveKey($lowerKey, $redactTwoFactorCode)) {
                $data[$key] = '[REDACTED]';

                continue;
            }

            if ($value instanceof UploadedFile) {
                $data[$key] = [
                    'name' => $value->getClientOriginalName(),
                    'size' => $value->getSize(),
                    'mime_type' => $value->getClientMimeType(),
                ];

                continue;
            }

            if (is_array($value)) {
                $data[$key] = $this->sanitize($value, $redactTwoFactorCode);

                continue;
            }

            if (is_string($value) && Str::length($value) > 2000) {
                $data[$key] = Str::limit($value, 2000, '... [TRUNCATED]');
            }
        }

        return $data;
    }

    private function isSensitiveKey(string $lowerKey, bool $redactTwoFactorCode): bool
    {
        if (in_array($lowerKey, self::SENSITIVE_KEYS, true)) {
            return true;
        }

        if ($redactTwoFactorCode && $lowerKey === 'code') {
            return true;
        }

        return str_contains($lowerKey, 'password')
            || str_contains($lowerKey, 'secret')
            || str_contains($lowerKey, 'token')
            || str_contains($lowerKey, 'recovery_code');
    }
}
