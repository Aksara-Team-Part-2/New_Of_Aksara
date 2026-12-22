<?php

use App\Http\Controllers\Student;
use App\Http\Controllers\Teacher;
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

    // Kuis (Luthfi)
    Route::resource('classes.quizzes', Teacher\QuizController::class)
        ->shallow()
        ->parameters(['classes' => 'schoolClass']);
    Route::get('quizzes/{quiz}/results', [Teacher\QuizController::class, 'results'])->name('quizzes.results');
    Route::resource('quizzes.questions', Teacher\QuizQuestionController::class)
        ->shallow()
        ->except(['index', 'show']);
});

Route::middleware(['auth', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    // Kuis (Luthfi)
    Route::get('classes/{schoolClass}/quizzes', [Student\QuizController::class, 'index'])->name('classes.quizzes.index');
    Route::post('quizzes/{quiz}/attempts', [Student\QuizAttemptController::class, 'start'])->name('quizzes.attempts.start');
    Route::get('attempts/{attempt}', [Student\QuizAttemptController::class, 'show'])->name('attempts.show');
    Route::patch('attempts/{attempt}/answers', [Student\QuizAttemptController::class, 'saveAnswer'])->name('attempts.answers.save');
    Route::post('attempts/{attempt}/submit', [Student\QuizAttemptController::class, 'submit'])->name('attempts.submit');
});

require __DIR__.'/settings.php';
