<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Membuat atau memperbarui akun guru dan siswa dari CSV.
 *
 * Kolom id tidak ada di berkas: id dibuat sistem (D-52), dan akun lama dikenali dari email yang unik.
 * Semua baris diperiksa dulu. Bila ada satu saja yang salah, tidak ada yang disimpan.
 */
class AccountImporter
{
    /** Nama kolom mengikuti tabel users, ditambah class (nama kelas) untuk mendaftarkan siswa. */
    public const COLUMNS = ['name', 'email', 'role', 'password', 'class'];

    public const REQUIRED = ['name', 'email', 'role', 'password'];

    public const MAX_ROWS = 300;

    private const ROLES = [
        'teacher' => User::ROLE_TEACHER, 'guru' => User::ROLE_TEACHER,
        'student' => User::ROLE_STUDENT, 'siswa' => User::ROLE_STUDENT,
    ];

    /** @var array<int, string> */
    private array $errors = [];

    /**
     * @param  Collection<int, array<string, string>>  $rows  berkunci nomor baris
     * @return array{created: int, updated: int}
     */
    public function import(Collection $rows): array
    {
        $this->errors = [];
        $rows = $rows->map(fn (array $row) => [...$row, 'email' => mb_strtolower($row['email']), 'class' => $row['class'] ?? '']);
        $existing = User::query()->whereIn('email', $rows->pluck('email'))->get()->keyBy('email');
        $classes = SchoolClass::query()->get()->groupBy(fn (SchoolClass $class) => mb_strtolower($class->name));

        $accounts = $rows->map(fn (array $row, int $line) => $this->check($row, $line, $existing->get($row['email']), $classes));

        foreach ($rows->groupBy('email', preserveKeys: true)->filter(fn (Collection $same) => $same->count() > 1) as $email => $same) {
            $this->errors[] = 'Baris '.$same->keys()->join(', ', ' dan ').": email {$email} dipakai lebih dari sekali.";
        }

        if ($this->errors !== []) {
            throw ValidationException::withMessages(['file' => $this->errors]);
        }

        return DB::transaction(function () use ($accounts, $existing): array {
            $accounts->each(function (array $account) use ($existing): void {
                $user = $existing->get($account['data']['email']);
                $user === null ? $user = User::create($account['data']) : $user->update($account['data']);
                $user->enrollments()->syncWithoutDetaching($account['class_ids']);
            });

            return ['created' => $accounts->count() - $existing->count(), 'updated' => $existing->count()];
        });
    }

    /**
     * Periksa satu baris dan siapkan datanya.
     *
     * @param  array<string, string>  $row
     * @param  Collection<string, covariant Collection<int, SchoolClass>>  $classes
     * @return array{data: array<string, string>, class_ids: array<int, int>}
     */
    private function check(array $row, int $line, ?User $user, Collection $classes): array
    {
        $role = self::ROLES[mb_strtolower($row['role'])] ?? null;

        $validator = Validator::make($row, [
            'name' => ['required', 'max:70'],
            'email' => ['required', 'email', 'max:80'],
            'password' => [$user === null ? 'required' : 'nullable', Password::default()],
        ], [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute maksimal :max karakter.',
            'email' => 'email tidak benar.',
            'password' => 'password minimal 8 karakter, berisi huruf dan angka.',
            'password.min' => 'password minimal 8 karakter, berisi huruf dan angka.',
            'password.letters' => 'password minimal 8 karakter, berisi huruf dan angka.',
            'password.numbers' => 'password minimal 8 karakter, berisi huruf dan angka.',
        ], ['name' => 'name', 'email' => 'email', 'password' => 'password']);

        $problems = array_unique($validator->errors()->all());

        if ($role === null) {
            $problems[] = 'role harus guru atau siswa.';
        } elseif ($user !== null && $user->role !== $role) {
            $problems[] = "email {$row['email']} sudah dipakai akun dengan peran lain.";
        }

        $classIds = [];
        foreach (array_filter(array_map('trim', explode('|', $row['class']))) as $name) {
            $found = $classes->get(mb_strtolower($name), collect());

            if ($role === User::ROLE_TEACHER) {
                $problems[] = 'class hanya diisi untuk siswa. Guru pengampu dipilih di menu Kelas.';
            } elseif ($found->count() !== 1) {
                $problems[] = $found->isEmpty() ? "kelas {$name} belum ada." : "ada lebih dari satu kelas bernama {$name}.";
            } else {
                $classIds[] = (int) $found->first()->id;
            }
        }

        foreach ($problems as $problem) {
            $this->errors[] = "Baris {$line}: {$problem}";
        }

        return [
            'data' => array_filter([
                'name' => $row['name'], 'email' => $row['email'], 'role' => (string) $role, 'password' => $row['password'],
            ], fn (string $value) => $value !== ''),
            'class_ids' => $classIds,
        ];
    }
}
