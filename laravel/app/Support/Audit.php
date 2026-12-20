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
            DB::table('audit_logs')->insert([
                'actor_id' => $actorId ?? $request->user()?->id,
                'event_type' => $event,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'details' => json_encode($details, JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);
        } catch (\Throwable $e) {
            // Kegagalan audit tidak boleh menghentikan operasi yang sudah valid.
            Log::warning('Audit log gagal: '.$e->getMessage());
        }
    }
}
