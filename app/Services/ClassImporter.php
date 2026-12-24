<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Membuat atau memperbarui kelas dari CSV.
 *
 * Id kelas dibuat sistem (D-52). Kelas lama dikenali dari namanya, guru dikenali dari emailnya.
 * Semua baris diperiksa dulu. Bila ada satu saja yang salah, tidak ada yang disimpan.
 */
class ClassImporter
{
    public const COLUMNS = ['name', 'teacher_email'];

    public const MAX_ROWS = 300;

    /**
     * @param  Collection<int, array<string, string>>  $rows  berkunci nomor baris
     * @return array{created: int, updated: int}
     */
    public function import(Collection $rows): array
    {
        $rows = $rows->map(fn (array $row) => [...$row, 'key' => mb_strtolower($row['name']), 'teacher_email' => mb_strtolower($row['teacher_email'])]);
        $teachers = User::query()->where('role', User::ROLE_TEACHER)->whereIn('email', $rows->pluck('teacher_email'))->get()->keyBy('email');
        $classes = SchoolClass::query()->get()->groupBy(fn (SchoolClass $class) => mb_strtolower($class->name));
        $errors = [];

        foreach ($rows as $line => $row) {
            if ($row['name'] === '' || mb_strlen($row['name']) > 50) {
                $errors[] = "Baris {$line}: name wajib diisi, maksimal 50 karakter.";
            }
            if (! $teachers->has($row['teacher_email'])) {
                $errors[] = "Baris {$line}: ".($row['teacher_email'] === '' ? 'teacher_email wajib diisi.' : "tidak ada akun guru dengan email {$row['teacher_email']}.");
            }
            if ($classes->get($row['key'], collect())->count() > 1) {
                $errors[] = "Baris {$line}: ada lebih dari satu kelas bernama {$row['name']}. Ubah lewat menu Kelas.";
            }
        }

        foreach ($rows->where('key', '!=', '')->groupBy('key', preserveKeys: true)->filter(fn (Collection $same) => $same->count() > 1) as $same) {
            $errors[] = 'Baris '.$same->keys()->join(', ', ' dan ').": kelas {$same->first()['name']} ditulis lebih dari sekali.";
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        return DB::transaction(function () use ($rows, $teachers, $classes): array {
            $updated = 0;

            foreach ($rows as $row) {
                $data = ['name' => $row['name'], 'teacher_id' => $teachers[$row['teacher_email']]->id];
                $class = $classes->get($row['key'])?->first();

                if ($class === null) {
                    SchoolClass::create($data);
                } else {
                    $class->update($data);
                    $updated++;
                }
            }

            return ['created' => $rows->count() - $updated, 'updated' => $updated];
        });
    }
}
