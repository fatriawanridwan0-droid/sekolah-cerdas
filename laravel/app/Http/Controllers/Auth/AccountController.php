<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;

use App\Support\LegacyPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function show()
    {
        return view('auth.change-password');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:10', 'max:100', 'confirmed'],
        ]);

        $user = Auth::user();
        if (! LegacyPassword::check($data['current_password'], $user->password_hash)) {
            return back()->withErrors(['current_password' => 'Password saat ini salah.']);
        }

        $user->password_hash = Hash::make($data['password']);
        $user->must_change_password = 0;
        $user->save();

        return redirect('/')->with('status', 'Password berhasil diperbarui.');
    }
}


