<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ImpersonationController extends Controller
{
    // Super admin (pusat kontrol / tim IT) dapat masuk sebagai akun lain untuk mendiagnosis bug,
    // lalu kembali ke akun asal. Admin sekolah biasa tidak punya izin ini (system.impersonate = super-only).
    // Setiap perpindahan dicatat di audit log.
    public function start(Request $request, $id)
    {
        $admin = $request->user();
        if (! Gate::allows('system.impersonate')) {
            abort(403);
        }
        if ($request->session()->has('impersonator_id')) {
            return redirect('/admin/users')->with('flash', ['type' => 'warning', 'message' => 'Sedang dalam mode "masuk sebagai". Kembali ke admin terlebih dahulu.']);
        }
        $target = User::where('id', (int) $id)->where('is_active', 1)->first();
        if (! $target || $target->id === $admin->id) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Akun tujuan tidak ditemukan atau tidak aktif.']);
        }
        Audit::log($request, 'admin.impersonation_started', 'user', $target->id, [
            'adminId' => $admin->id, 'targetIdentifier' => $target->identifier, 'targetRole' => $target->role,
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


