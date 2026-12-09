<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// FR-02: setelah login, setiap peran diarahkan ke dashboard-nya sendiri.
Route::middleware(['auth'])->get('dashboard', function () {
    /** @var User $user */
    $user = auth()->user();

    return redirect()->route(match ($user->role) {
        User::ROLE_ADMIN => 'admin.dashboard',
        User::ROLE_TEACHER => 'teacher.dashboard',
        default => 'student.dashboard',
    });
})->name('dashboard');

// Dashboard per peran. Sementara memakai view bawaan starter kit; nanti diganti
// Admin\DashboardController, Teacher\DashboardController, dan Student\DashboardController
// milik Nadhwa (KONVENSI bagian 5). Route fitur lain ditambahkan di grup yang sama.
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['auth', 'role:teacher'])->prefix('teacher')->name('teacher.')->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['auth', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
