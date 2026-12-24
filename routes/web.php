<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\LeaderboardController;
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

// Route per peran. Route fitur baru ditambahkan di dalam grup yang sesuai (KONVENSI bagian 6).
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

    // Akun, kelas, dan jadwal (Nadhwa)
    Route::get('users/import/template', [Admin\AccountImportController::class, 'template'])->name('users.import.template');
    Route::post('users/import', [Admin\AccountImportController::class, 'store'])->name('users.import');
    Route::resource('users', Admin\UserController::class)->except('show');
    Route::get('classes/import/template', [Admin\ClassImportController::class, 'template'])->name('classes.import.template');
    Route::post('classes/import', [Admin\ClassImportController::class, 'store'])->name('classes.import');
    Route::resource('classes', Admin\SchoolClassController::class)->parameters(['classes' => 'schoolClass']);
    Route::post('classes/{schoolClass}/students', [Admin\SchoolClassController::class, 'addStudents'])->name('classes.students.store');
    Route::delete('classes/{schoolClass}/students/{student}', [Admin\SchoolClassController::class, 'removeStudent'])->name('classes.students.destroy');
    Route::resource('schedules', Admin\ClassScheduleController::class)->except('show')->parameters(['schedules' => 'classSchedule']);

    // Gamifikasi (Luthfi)
    Route::resource('badges', Admin\BadgeController::class)->except('show');
});

Route::middleware(['auth', 'role:teacher'])->prefix('teacher')->name('teacher.')->group(function () {
    Route::get('dashboard', [Teacher\DashboardController::class, 'index'])->name('dashboard');

    // Kelas, materi, tugas, dan rekap (Nadhwa)
    Route::resource('classes', Teacher\SchoolClassController::class)->only(['index', 'show'])->parameters(['classes' => 'schoolClass']);
    Route::get('classes/{schoolClass}/students', [Teacher\SchoolClassController::class, 'students'])->name('classes.students');
    Route::get('schedules/{classSchedule}/edit', [Teacher\ClassScheduleController::class, 'edit'])->name('schedules.edit');
    Route::patch('schedules/{classSchedule}', [Teacher\ClassScheduleController::class, 'update'])->name('schedules.update');
    Route::resource('classes.materials', Teacher\MaterialController::class)->shallow()->parameters(['classes' => 'schoolClass']);
    Route::resource('classes.assignments', Teacher\AssignmentController::class)->shallow()->parameters(['classes' => 'schoolClass']);
    Route::get('assignments/{assignment}/submissions', [Teacher\SubmissionController::class, 'index'])->name('assignments.submissions.index');
    Route::get('submissions/{submission}/download', [Teacher\SubmissionController::class, 'download'])->name('submissions.download');
    Route::patch('submissions/{submission}/grade', [Teacher\SubmissionController::class, 'grade'])->name('submissions.grade');
    Route::get('grades/import/template', [Teacher\GradeImportController::class, 'template'])->name('grades.import.template');
    Route::post('grades/import', [Teacher\GradeImportController::class, 'store'])->name('grades.import');
    Route::get('classes/{schoolClass}/recap', [Teacher\GradeController::class, 'recap'])->name('classes.recap');
    Route::get('classes/{schoolClass}/recap/export', [Teacher\MonitoringController::class, 'exportRecap'])->name('classes.recap.export');
    Route::get('classes/{schoolClass}/needs-attention', [Teacher\MonitoringController::class, 'needsAttention'])->name('classes.needs-attention');

    // Kuis (Luthfi)
    Route::resource('classes.quizzes', Teacher\QuizController::class)
        ->shallow()
        ->parameters(['classes' => 'schoolClass']);
    Route::get('quizzes/{quiz}/results', [Teacher\QuizController::class, 'results'])->name('quizzes.results');
    Route::resource('quizzes.questions', Teacher\QuizQuestionController::class)
        ->shallow()
        ->except(['index', 'show']);

    // Gamifikasi (Luthfi)
    Route::patch('classes/{schoolClass}/leaderboard', [LeaderboardController::class, 'update'])
        ->name('classes.leaderboard.update');
});

Route::middleware(['auth', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('dashboard', [Student\DashboardController::class, 'index'])->name('dashboard');

    // Kelas, materi, tugas, dan rapor (Nadhwa)
    Route::resource('classes', Student\SchoolClassController::class)->only(['index', 'show'])->parameters(['classes' => 'schoolClass']);
    Route::get('classes/{schoolClass}/materials', [Student\MaterialController::class, 'index'])->name('classes.materials.index');
    Route::get('materials/{material}/download', [Student\MaterialController::class, 'download'])->name('materials.download');
    Route::get('classes/{schoolClass}/assignments', [Student\AssignmentController::class, 'index'])->name('classes.assignments.index');
    Route::get('assignments/{assignment}', [Student\AssignmentController::class, 'show'])->name('assignments.show');
    Route::post('assignments/{assignment}/submissions', [Student\SubmissionController::class, 'store'])->name('assignments.submissions.store');
    Route::delete('submissions/{submission}', [Student\SubmissionController::class, 'destroy'])->name('submissions.destroy');
    Route::get('grades', [Student\GradeController::class, 'report'])->name('grades.report');

    // Kuis (Luthfi)
    Route::get('classes/{schoolClass}/quizzes', [Student\QuizController::class, 'index'])->name('classes.quizzes.index');
    Route::post('quizzes/{quiz}/attempts', [Student\QuizAttemptController::class, 'start'])->name('quizzes.attempts.start');
    Route::get('attempts/{attempt}', [Student\QuizAttemptController::class, 'show'])->name('attempts.show');
    Route::patch('attempts/{attempt}/answers', [Student\QuizAttemptController::class, 'saveAnswer'])->name('attempts.answers.save');
    Route::post('attempts/{attempt}/submit', [Student\QuizAttemptController::class, 'submit'])->name('attempts.submit');

    // Gamifikasi (Luthfi)
    Route::get('achievements', [Student\AchievementController::class, 'index'])->name('achievements.index');
});

// Leaderboard kelas: admin, guru pengampu, dan siswa terdaftar (izinnya di SchoolClassPolicy@viewLeaderboard).
Route::middleware(['auth', 'role:admin,teacher,student'])->group(function () {
    Route::get('classes/{schoolClass}/leaderboard', [LeaderboardController::class, 'show'])
        ->name('classes.leaderboard');
});

require __DIR__.'/settings.php';
