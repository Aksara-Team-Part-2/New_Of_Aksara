<?php

namespace Tests\Feature\KelasMateri;

use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Admin membuat dan memperbarui kelas lewat CSV (FR-08).
 */
class ImporKelasTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->teacher()->create(['email' => 'ratna@aksara.test']);
        $this->actingAs(User::factory()->admin()->create());
    }

    private function unggah(string $isi): TestResponse
    {
        return $this->from(route('admin.dashboard'))->post(route('admin.classes.import'), [
            'file' => UploadedFile::fake()->createWithContent('kelas.csv', $isi),
        ]);
    }

    public function test_kelas_baru_dibuat_dan_kelas_lama_diperbarui(): void
    {
        $old = SchoolClass::factory()->create(['name' => 'XII MIPA 1 - Fisika']);

        $this->unggah("name;teacher_email\nXII MIPA 1 - Fisika;Ratna@aksara.test\nXII MIPA 2 - Fisika;ratna@aksara.test\n")
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', '1 kelas dibuat, 1 kelas diperbarui.');

        $this->assertSame(2, SchoolClass::query()->count());
        $this->assertTrue($old->refresh()->isTaughtBy($this->teacher));
        $this->assertStringStartsWith('10', (string) SchoolClass::query()->where('name', 'XII MIPA 2 - Fisika')->value('id'));
    }

    public function test_satu_baris_salah_membatalkan_semuanya(): void
    {
        SchoolClass::factory()->count(2)->create(['name' => 'Kembar']);
        User::factory()->student()->create(['email' => 'siswa@aksara.test']);

        $this->unggah(implode("\n", [
            'name;teacher_email',
            'Benar;ratna@aksara.test',
            ';ratna@aksara.test',
            'Kelas A;siswa@aksara.test',
            'Kembar;ratna@aksara.test',
            'benar;ratna@aksara.test',
            'Tanpa Guru;',
        ]))->assertSessionHasErrorsIn('admin.classes.import', 'file');

        $this->assertSame(2, SchoolClass::query()->count());
        $this->assertSame([
            'Baris 3: name wajib diisi, maksimal 50 karakter.',
            'Baris 4: tidak ada akun guru dengan email siswa@aksara.test.',
            'Baris 5: ada lebih dari satu kelas bernama Kembar. Ubah lewat menu Kelas.',
            'Baris 7: teacher_email wajib diisi.',
            'Baris 2 dan 6: kelas Benar ditulis lebih dari sekali.',
        ], session('errors')->getBag('admin.classes.import')->get('file'));
    }

    public function test_kesalahan_hanya_tampil_di_formulir_kelas(): void
    {
        $html = (string) $this->followingRedirects()->unggah("name\nX\n")->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'Belum ada yang disimpan.'));
        $this->assertStringContainsString('Kolom teacher_email tidak ditemukan', $html);
    }

    public function test_template_bisa_diunduh_dan_langsung_diunggah(): void
    {
        $template = (string) $this->get(route('admin.classes.import.template'))->assertOk()->assertDownload('template-kelas.csv')->getContent();

        $this->unggah($template)->assertSessionHas('success', '2 kelas dibuat, 0 kelas diperbarui.');
    }

    public function test_selain_admin_ditolak(): void
    {
        $this->actingAs($this->teacher);

        $this->get(route('admin.classes.import.template'))->assertForbidden();
        $this->unggah("name;teacher_email\n")->assertForbidden();
    }
}
