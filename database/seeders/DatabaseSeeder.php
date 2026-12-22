<?php

namespace Database\Seeders;

use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Jangan memakai trait WithoutModelEvents: trait itu mematikan event model,
     * sehingga HasCodedId tidak berjalan dan id kosong (D-52).
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Admin Aksara',
            'email' => 'admin@aksara.test',
            'password' => 'aksara123',
        ]);

        $guru = User::factory()->teacher()->create([
            'name' => 'Guru Contoh',
            'email' => 'guru@aksara.test',
            'password' => 'aksara123',
        ]);

        $siswa = User::factory()->student()->create([
            'name' => 'Siswa Contoh',
            'email' => 'siswa@aksara.test',
            'password' => 'aksara123',
        ]);

        $kelas = SchoolClass::factory()->for($guru, 'teacher')->create([
            'name' => 'X IPA 1 - Fisika',
        ]);

        $kelas->students()->attach($siswa);

        $this->call([BadgeSeeder::class, QuizSeeder::class]);
    }
}
