<?php

use App\Http\Controllers\PublicController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| HALAMAN PUBLIK (VIEW-ONLY — DATA DIAMBIL DARI /api/...)
|--------------------------------------------------------------------------
*/
Route::view('/', 'welcome')->name('home');
Route::view('/cara-pesan', 'how-to-order')->name('how-to-order');
Route::view('/cari-kendaraan', 'catalog')->name('vehicles.catalog');

Route::get('/nota/{code}', function (string $code) {
    return view('admin.invoice', [
        'code' => strtoupper(trim($code)),
    ]);
})->name('booking.invoice');

// Fallback pencarian nota dari form navbar/footer publik
Route::get('/cek-nota', [PublicController::class, 'checkBooking'])->name('booking.check');

/*
|--------------------------------------------------------------------------
| AUTENTIKASI SESSION ADMIN (STATEFUL SANCTUM)
|--------------------------------------------------------------------------
*/
Route::get('/login', function () {
    if (Auth::check()) {
        return redirect()->route('admin.dashboard');
    }
    return view('auth.login');
})->name('login');

Route::get('/portal/login', fn () => redirect()->route('login'));

Route::post('/login', function (Request $request) {
    $credentials =$request->validate([
        'email'    => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (Auth::attempt($credentials, $request->boolean('remember'))) {$request->session()->regenerate();
        return redirect()->intended(route('admin.dashboard'));
    }

    return back()->withErrors([
        'email' => 'Email atau kata sandi admin tidak sesuai.',
    ])->onlyInput('email');
})->name('login.post');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();$request->session()->regenerateToken();
    return redirect()->route('login');
})->name('logout');

/*
|--------------------------------------------------------------------------
| PORTAL ADMIN (VIEW-ONLY — DATA DIAMBIL DARI /api/admin/...)
|--------------------------------------------------------------------------
*/
Route::prefix('portal')->name('admin.')->middleware('auth')->group(function () {
    Route::view('/dashboard', 'admin.dashboard')->name('dashboard');

    Route::get('/transactions', function (Request $request) {
        return view('admin.transactions', [
            'selectedCode' => strtoupper(trim((string) $request->query('code', ''))),
        ]);
    })->name('transactions');

    Route::get('/scan', function (Request $request) {
        return view('admin.transactions', [
            'selectedCode' => strtoupper(trim((string) $request->query('code', ''))),
        ]);
    })->name('scan');

    Route::get('/invoice/{code?}', function (?string $code = null) {
        return view('admin.invoice', [
            'code' => strtoupper(trim((string) ($code ?: 'RNTL-DEMO01'))),
        ]);
    })->name('invoice');

    Route::view('/vehicles', 'admin.vehicles')->name('vehicles.index');
});