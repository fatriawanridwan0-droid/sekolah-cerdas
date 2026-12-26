<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Audit
{
    public static function log(Request $request, string $event, ?string $entityType = null, $entityId = null, array $details = [], ?int $actorId = null): void
    {
        try {
            $impersonatorId = $request->session()->get('impersonator_id');
            if ($impersonatorId) {
                $details['impersonatedBy'] = (int) $impersonatorId;
            }

            $action = self::inferAction($event);
            $meta = [
                'action' => $action,
                'url' => $request->fullUrl(),
                'path' => '/' . ltrim($request->path(), '/'),
                'method' => $request->method(),
                'route' => optional($request->route())->getName(),
                'user_agent' => (string) $request->userAgent(),
                'referrer' => $request->headers->get('referer'),
            ];
            // Simpan meta tanpa menimpa detail yang sudah diberikan caller.
            $details = $meta + $details;

            DB::table('audit_logs')->insert([
                'actor_id' => $actorId ?? $request->user()?->id,
                'event_type' => $event,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'details' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'ip_address' => $request->ip(),
            ]);
        } catch (\Throwable $e) {
            // Kegagalan audit tidak boleh menghentikan operasi yang sudah valid.
            Log::warning('Audit log gagal: '.$e->getMessage());
        }
    }

    public static function inferAction(string $event): string
    {
        $e = strtolower($event);
        return match (true) {
            str_contains($e, 'login_failed') => 'failed',
            str_contains($e, 'login') => 'login',
            str_contains($e, 'logout') => 'logout',
            str_contains($e, 'created') || str_contains($e, 'registered') || str_contains($e, 'submitted') => 'created',
            str_contains($e, 'updated') || str_contains($e, 'changed') || str_contains($e, 'reset') || str_contains($e, 'synced') || str_contains($e, 'adjusted') || str_contains($e, 'recorded') || str_contains($e, 'graded') || str_contains($e, 'promoted') || str_contains($e, 'rollover') || str_contains($e, 'activated') || str_contains($e, 'saved') => 'updated',
            str_contains($e, 'deleted') || str_contains($e, 'removed') || str_contains($e, 'destroyed') => 'deleted',
            default => 'other',
        };
    }
}
