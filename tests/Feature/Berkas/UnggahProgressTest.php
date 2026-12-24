<?php

namespace Tests\Feature\Berkas;

use App\Http\Middleware\ReturnUploadRedirect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Unggahan dengan progress bar mendapat alamat tujuan sebagai JSON,
 * dan pesannya tetap tersedia di halaman berikutnya.
 */
class UnggahProgressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        User::factory()->teacher()->create(['email' => 'ratna@aksara.test']);
        $this->actingAs(User::factory()->admin()->create());
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function unggah(string $isi, array $headers = [ReturnUploadRedirect::HEADER => '1']): TestResponse
    {
        return $this->from(route('admin.dashboard'))->post(route('admin.classes.import'), [
            'file' => UploadedFile::fake()->createWithContent('kelas.csv', $isi),
        ], $headers);
    }

    public function test_unggahan_berhasil_memberi_alamat_dan_pesannya_tetap_ada(): void
    {
        $url = $this->unggah("name;teacher_email\nXII MIPA 1;ratna@aksara.test\n")
            ->assertOk()
            ->assertJsonStructure(['redirect'])
            ->json('redirect');

        $this->get($url)->assertOk()->assertSee('1 kelas dibuat');
    }

    public function test_kesalahan_berkas_tetap_tampil_di_halaman_asal(): void
    {
        $url = $this->unggah("name;teacher_email\nXII MIPA 1;tidakada@aksara.test\n")->assertOk()->json('redirect');

        $this->assertStringStartsWith(route('admin.dashboard'), $url);
        $this->get($url)->assertOk()->assertSee('Belum ada yang disimpan')->assertSee('Baris 2');
    }

    public function test_tanpa_progress_bar_tetap_dialihkan_seperti_biasa(): void
    {
        $this->unggah("name;teacher_email\nXII MIPA 1;ratna@aksara.test\n", [])->assertRedirect();
    }

    public function test_jawaban_yang_bukan_pengalihan_tidak_diubah(): void
    {
        $this->get(route('admin.dashboard'), [ReturnUploadRedirect::HEADER => '1'])->assertOk()->assertSee('Sekolah saat ini');
    }
}
