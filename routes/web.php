<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Root path shows Login if guest, or redirects to Applications if authenticated
Route::get('/', function () {
    if (Auth::check()) {
        return redirect('/applications');
    }
    return inertia('Auth/Login');
})->name('login');

// Handle standard session login for the admin panel
Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (Auth::attempt($credentials)) {
        $request->session()->regenerate();
        return redirect()->intended('/applications');
    }

    return back()->withErrors([
        'email' => 'The provided credentials do not match our records.',
    ]);
});

// Handle session logout
Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/');
});

// Authenticated Dashboard Routes
Route::middleware('auth')->group(function () {
    Route::get('/applications', function () {
        return inertia('Applications');
    })->name('applications');

    Route::get('/users', function () {
        return inertia('Users');
    })->name('users');

    Route::get('/mappings', function () {
        return inertia('Mappings');
    })->name('mappings');

    Route::get('/sessions', function () {
        return inertia('Sessions');
    })->name('sessions');

    Route::get('/audit-logs', function () {
        return inertia('AuditLogs');
    })->name('audit-logs');
});
