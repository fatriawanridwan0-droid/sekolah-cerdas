<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Access\PermissionService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function __construct(private readonly PermissionService $permissions)
    {
    }

    // Hanya Super Admin yang boleh masuk sebagai akun lain untuk diagnosis.
    // Setiap perpindahan dicatat di audit log dan identitas admin asli disimpan di sesi.
    public function start(Request $request, $id)
    {
        $admin = $request->user();
        if (! $this->permissions->isSuperAdmin($admin)) {
            abort(403, 'Hanya Super Admin yang dapat menggunakan fitur ini.');
        }
        if ($request->session()->has('impersonator_id')) {
            return redirect('/admin/users')->with('flash', ['type' => 'warning', 'message' => 'Sedang dalam mode "masuk sebagai". Kembali ke admin terlebih dahulu.']);
        }
        $target = User::where('id', (int) $id)->where('is_active', 1)->first();
        if (! $target || $target->id === $admin->id) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Akun tujuan tidak ditemukan atau tidak aktif.']);
        }
        if ($this->permissions->isSuperAdmin($target)) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Akun Super Admin tidak dapat diimpersonasi.']);
        }
        Audit::log($request, 'admin.impersonation_started', 'user', $target->id, [
            'adminId' => $admin->id, 'targetId' => $target->id,
            'targetIdentifier' => $target->identifier, 'targetRole' => $target->role,
        ], $admin->id);
        $request->session()->put([
            'impersonator_id' => $admin->id,
            'impersonator_name' => $admin->full_name,
        ]);
        Auth::login($target);
        $request->session()->regenerate();

        return redirect('/')->with('flash', ['type' => 'info', 'message' => "Anda masuk sebagai {$target->full_name} ({$target->role}). Kembali ke admin lewat tombol di atas."]);
    }

    public function stop(Request $request)
    {
        $impersonatorId = (int) $request->session()->get('impersonator_id');
        if (! $impersonatorId) {
            return redirect('/');
        }
        $admin = User::where('id', $impersonatorId)->where('is_active', 1)->first();
        $targetId = $request->user()?->id;
        $request->session()->forget(['impersonator_id', 'impersonator_name']);
        if (! $admin) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('/login')->with('flash', ['type' => 'danger', 'message' => 'Akun admin asal tidak aktif. Silakan login kembali.']);
        }
        Audit::log($request, 'admin.impersonation_stopped', 'user', $targetId, ['adminId' => $admin->id], $admin->id);
        Auth::login($admin);
        $request->session()->regenerate();

        return redirect('/admin')->with('flash', ['type' => 'success', 'message' => 'Kembali ke akun admin.']);
    }
}
