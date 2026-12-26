<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $action = trim((string) $request->query('action', ''));
        $event = trim((string) $request->query('event_type', ''));
        $actor = trim((string) $request->query('actor_id', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $query = DB::table('audit_logs as al')
            ->leftJoin('users as u', 'u.id', '=', 'al.actor_id')
            ->select('al.*', 'u.full_name as actor_name', 'u.identifier as actor_identifier', 'u.role as actor_role');

        if ($q !== '') {
            $like = '%' . $q . '%';
            $query->where(function ($w) use ($like) {
                $w->where('al.event_type', 'like', $like)
                    ->orWhere('al.entity_type', 'like', $like)
                    ->orWhere('al.ip_address', 'like', $like)
                    ->orWhere('al.details', 'like', $like)
                    ->orWhere('u.full_name', 'like', $like)
                    ->orWhere('u.identifier', 'like', $like);
            });
        }
        if ($event !== '') {
            $query->where('al.event_type', 'like', '%' . $event . '%');
        }
        if ($actor !== '' && ctype_digit($actor)) {
            $query->where('al.actor_id', (int) $actor);
        }
        if ($dateFrom !== '') {
            $query->whereDate('al.created_at', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $query->whereDate('al.created_at', '<=', $dateTo);
        }

        // Filter action from JSON details (MySQL JSON_EXTRACT) with fallback LIKE
        if ($action !== '') {
            $query->where(function ($w) use ($action) {
                $w->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(al.details, '$.action')) = ?", [$action])
                    ->orWhere('al.details', 'like', '%"action":"' . $action . '"%');
            });
        }

        $logs = $query->orderByDesc('al.created_at')->orderByDesc('al.id')->paginate(50)->withQueryString();

        $actors = DB::table('audit_logs as al')
            ->join('users as u', 'u.id', '=', 'al.actor_id')
            ->select('u.id', 'u.full_name', 'u.identifier')
            ->groupBy('u.id', 'u.full_name', 'u.identifier')
            ->orderBy('u.full_name')
            ->limit(200)
            ->get();

        $actions = ['created', 'updated', 'deleted', 'created_or_updated', 'view', 'login', 'logout', 'failed', 'error', 'other'];

        return view('admin.audit-logs.index', compact('logs', 'q', 'action', 'event', 'actor', 'dateFrom', 'dateTo', 'actors', 'actions'));
    }

    public function show($id)
    {
        $log = DB::table('audit_logs as al')
            ->leftJoin('users as u', 'u.id', '=', 'al.actor_id')
            ->select('al.*', 'u.full_name as actor_name', 'u.identifier as actor_identifier', 'u.role as actor_role', 'u.email as actor_email')
            ->where('al.id', (int) $id)
            ->first();

        abort_if(! $log, 404, 'Log tidak ditemukan.');

        $details = [];
        if (! empty($log->details)) {
            $decoded = json_decode($log->details, true);
            $details = is_array($decoded) ? $decoded : ['raw' => $log->details];
        }

        return response()->json([
            'id' => $log->id,
            'created_at' => (string) $log->created_at,
            'actor' => [
                'id' => $log->actor_id,
                'name' => $log->actor_name,
                'identifier' => $log->actor_identifier,
                'role' => $log->actor_role,
                'email' => $log->actor_email,
            ],
            'event_type' => $log->event_type,
            'action' => $details['action'] ?? \App\Support\Audit::inferAction((string) $log->event_type),
            'status_code' => $details['status_code'] ?? ($details['response']['status_code'] ?? null),
            'status_text' => $details['status_text'] ?? null,
            'entity_type' => $log->entity_type,
            'entity_id' => $log->entity_id,
            'ip_address' => $log->ip_address,
            'url' => $details['url'] ?? null,
            'path' => $details['path'] ?? null,
            'method' => $details['method'] ?? null,
            'route' => $details['route'] ?? null,
            'user_agent' => $details['user_agent'] ?? null,
            'referrer' => $details['referrer'] ?? null,
            'details' => $details,
            'details_pretty' => json_encode($details, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }
}
