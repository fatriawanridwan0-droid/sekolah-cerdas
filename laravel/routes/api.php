<?php

use App\Http\Controllers\FinancialTransactionController;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building the API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return response()->json([
        'id' => $request->user()->id,
        'identifier' => $request->user()->identifier,
        'full_name' => $request->user()->full_name,
        'email' => $request->user()->email,
        'role' => $request->user()->role,
        'is_active' => $request->user()->is_active,
    ]);
});

Route::middleware('throttle:auth')->post('/login', function (Request $request) {
    $credentials = $request->validate([
        'identifier' => ['required', 'string', 'max:40'],
        'password' => ['required', 'string'],
    ]);
    $user = \App\Models\User::where('identifier', $credentials['identifier'])->where('is_active', 1)->first();
    if (! $user || ! \App\Support\LegacyPassword::check($credentials['password'], $user->password_hash)) {
        throw ValidationException::withMessages([
            'identifier' => ['Nomor induk atau password salah, atau akun tidak aktif.'],
        ]);
    }
    $token = $user->createToken('postman-api', ['*'], now()->addHours(8));
    return response()->json([
        'token' => $token->plainTextToken,
        'token_type' => 'Bearer',
        'expires_at' => now()->addHours(8)->toISOString(),
        'user' => [
            'id' => $user->id,
            'identifier' => $user->identifier,
            'full_name' => $user->full_name,
            'email' => $user->email,
            'role' => $user->role,
        ],
    ]);
});

Route::middleware('auth:sanctum')->post('/logout', function (Request $request) {
    $request->user()->currentAccessToken()->delete();
    return response()->json(['success' => true, 'message' => 'Token API berhasil dicabut.']);
});

Route::middleware(['auth:sanctum'])->group(function () {
    Route::apiResource('financial-transactions', FinancialTransactionController::class);
    Route::get('financial/summary/{year}', [FinancialTransactionController::class, 'summary']);
});