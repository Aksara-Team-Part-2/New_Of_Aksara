<?php

namespace Tests\Feature\Tugas;

use App\Models\Assignment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Guru mengunduh template dan mengunggah nilai lewat CSV (FR-23, FR-24).
 */
class ImporNilaiTest extends TestCase
{
    use RefreshDatabase;

    private Assignment $assignment;

    private Submission $budi;

    private Submission $citra;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assignment = Assignment::factory()->create(['title' => 'Laporan gaya']);
        $this->budi = $this->kiriman('Budi');
        $this->citra = $this->kiriman('Citra');
        $this->actingAs($this->assignment->schoolClass->teacher);
    }

    private function kiriman(string $nama): Submission
    {
        $student = User::factory()->student()->create(['name' => $nama]);
        $this->assignment->schoolClass->students()->attach($student);

        return Submission::factory()->for($this->assignment)->create(['student_id' => $student->id]);
    }

    private function unggah(string $isi): TestResponse
    {
        return $this->from(route('teacher.dashboard'))->post(route('teacher.grades.import'), [
            'file' => UploadedFile::fake()->createWithContent('nilai.csv', $isi),
        ]);
    }

    private function template(?Assignment $assignment = null): string
    {
        return (string) $this->get(route('teacher.grades.import.template', ['assignment' => $assignment?->id]))->assertOk()->getContent();
    }

    /** @return array<int, string> */
    private function kesalahan(TestResponse $response): array
    {
        $response->assertSessionHasErrorsIn('teacher.grades.import', 'file');

        return session('errors')->getBag('teacher.grades.import')->get('file');
    }

    public function test_template_berisi_id_lalu_nilai_disimpan(): void
    {
        $this->budi->student->update(['name' => '=Budi']);
        $template = $this->template();

        $this->assertStringContainsString("{$this->budi->student_id};'=Budi;;", $template);
        $this->assertStringContainsString("{$this->assignment->id};", $template);

        $this->unggah(str_replace("'=Budi;;", "'=Budi;85;\"Bagus; rapikan grafik\"", $template))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', '1 nilai disimpan. 1 baris tanpa nilai dilewati.');

        $this->assertSame(85, $this->budi->refresh()->grade);
        $this->assertSame('Bagus; rapikan grafik', $this->budi->feedback);
        $this->assertNull($this->citra->refresh()->grade);
    }

    public function test_template_satu_tugas_memuat_nilai_lama_dan_template_umum_tidak(): void
    {
        $this->budi->update(['grade' => 70, 'feedback' => '-kurang lengkap']);
        $other = Submission::factory()->create();

        $this->assertStringContainsString("Budi;70;\"'-kurang lengkap\"", $this->template($this->assignment));
        $this->assertStringNotContainsString('Budi', $this->template());
        $this->assertStringNotContainsString($other->student->name, $this->template());

        // Diunggah apa adanya, isinya tidak berubah.
        $this->unggah($this->template($this->assignment));
        $this->assertSame('-kurang lengkap', $this->budi->refresh()->feedback);
    }

    public function test_satu_baris_salah_membatalkan_semuanya(): void
    {
        $other = Submission::factory()->create();
        [$a, $budi, $citra] = [$this->assignment->id, $this->budi->student_id, $this->citra->student_id];

        $errors = $this->kesalahan($this->unggah(implode("\n", [
            'assignment_id;student_id;grade;feedback',
            "{$a};{$budi};90;",
            "{$a};{$citra};101;",
            "{$a};{$citra};8,5;".str_repeat('a', 1001),
            "{$other->assignment_id};{$other->student_id};80;",
        ])));

        $this->assertSame([
            'Baris 3: grade harus angka bulat 0 sampai 100.',
            'Baris 4: grade harus angka bulat 0 sampai 100.',
            'Baris 4: feedback maksimal 1000 karakter.',
            'Baris 5: kiriman tidak ditemukan. Jangan ubah kolom assignment_id dan student_id dari template.',
            'Baris 3 dan 4: siswa dan tugasnya sama.',
        ], $errors);
        $this->assertNull($this->budi->refresh()->grade);
        $this->assertNull($other->refresh()->grade);
    }

    public function test_template_tanpa_nilai_diberi_tahu(): void
    {
        $this->assertSame(['Belum ada nilai yang diisi. Isi kolom grade dulu.'], $this->kesalahan($this->unggah($this->template())));
    }

    public function test_guru_lain_dan_siswa_ditolak(): void
    {
        $this->get(route('teacher.assignments.submissions.index', $this->assignment))->assertOk()->assertSee('Unduh template nilai');

        $this->actingAs(User::factory()->teacher()->create())
            ->get(route('teacher.grades.import.template', ['assignment' => $this->assignment->id]))->assertForbidden();
        $this->actingAs($this->budi->student)->get(route('teacher.grades.import.template'))->assertForbidden();
    }
}
