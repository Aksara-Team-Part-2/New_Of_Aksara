<?php

/*
| Angka aturan bisnis dan pengaturan berkas Aksara (KONVENSI bagian 9).
| Kode membacanya dengan config('aksara....'); jangan menulis angka ini langsung di kode.
*/

return [
    'xp' => [
        'on_time' => 10,          // D-03: XP dasar tugas tepat waktu
        'early_bonus_max' => 10,  // D-03 (revisi 22 Des): bonus 0-10, makin awal dikumpulkan makin besar
        'late' => 3,              // D-03
        'quiz_completed' => 10,   // D-06
    ],
    'quiz' => [
        'default_passing_score' => 70,      // D-02
        'submit_tolerance_seconds' => 30,   // D-29
    ],
    'leaderboard' => [
        'top_n' => 10,            // D-19
    ],
    'attention' => [
        'min_problem_assignments' => 2,   // D-39
        'window_days' => 30,              // D-39
    ],
    'uploads' => [
        'disk' => env('AKSARA_UPLOAD_DISK', 'local'),   // D-47
        'material' => ['max_kb' => 10240, 'mimes' => ['pdf', 'doc', 'docx', 'ppt', 'pptx']], // D-23
        'submission' => ['max_kb' => 5120, 'mimes' => ['pdf', 'doc', 'docx', 'jpg', 'png']], // D-23
        'badge_icon' => ['disk' => 'public', 'max_kb' => 512, 'mimes' => ['png', 'jpg', 'webp']], // D-48
    ],
];
