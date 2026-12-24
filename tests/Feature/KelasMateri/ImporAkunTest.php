<?php

namespace Tests\Feature\KelasMateri;

use App\Models\SchoolClass;
use App\Models\User;
use App\Services\AccountImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Admin membuat dan memperbarui akun lewat CSV (FR-06).
 */
class ImporAkunTest extends TestCase
{
    use RefreshDatabase;

    private SchoolClass $schoolClass;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolClass = SchoolClass::factory()->create(['name' => 'X IPA 1']);
        $this->actingAs(User::factory()->admin()->create());
    }

    private function unggah(string $isi, string $nama = 'akun.csv'): TestResponse
    {
        return $this->from(route('admin.dashboard'))->post(route('admin.users.import'), [
            'file' => UploadedFile::fake()->createWithContent($nama, $isi),
        ]);
    }

    /** @return array<int, string> */
    private function kesalahan(TestResponse $response): array
    {
        $response->assertSessionHasErrorsIn('admin.users.import', 'file');

        return session('errors')->getBag('admin.users.import')->get('file');
    }

    public function test_akun_baru_dibuat_dengan_id_dari_sistem(): void
    {
        $this->unggah("name;email;role;password;class\nBu Rina;Rina@aksara.test;guru;rahasia123;\nBudi;budi@aksara.test;Siswa;rahasia123;x ipa 1\n")
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', '2 akun dibuat, 0 akun diperbarui.');

        $rina = User::query()->where('email', 'rina@aksara.test')->firstOrFail();
        $budi = User::query()->where('email', 'budi@aksara.test')->firstOrFail();

        $this->assertTrue($rina->isTeacher());
        $this->assertStringStartsWith('2', (string) $rina->id);
        $this->assertStringStartsWith('3', (string) $budi->id);
        $this->assertTrue(Hash::check('rahasia123', $budi->password));
        $this->assertTrue($this->schoolClass->hasStudent($budi));
    }

    public function test_akun_lama_dikenali_dari_email_dan_tidak_digandakan(): void
    {
        $budi = User::factory()->student()->create(['name' => 'Budi', 'email' => 'budi@aksara.test']);
        $this->schoolClass->students()->attach($budi);

        $this->unggah("name,email,role,password,class\nBudi Santoso,budi@aksara.test,siswa,,X IPA 1\n")
            ->assertSessionHas('success', '0 akun dibuat, 1 akun diperbarui.');

        $this->assertSame(1, User::query()->where('email', 'budi@aksara.test')->count());
        $this->assertSame('Budi Santoso', $budi->refresh()->name);
        $this->assertTrue(Hash::check('password', $budi->password));
        $this->assertSame(1, $this->schoolClass->students()->count());
    }

    public function test_satu_baris_salah_membatalkan_semuanya(): void
    {
        SchoolClass::factory()->count(2)->create(['name' => 'Kembar']);
        User::factory()->teacher()->create(['email' => 'guru@aksara.test']);
        $before = User::query()->count();

        $errors = $this->kesalahan($this->unggah(implode("\n", [
            'name;email;role;password;class',
            'Benar;benar@aksara.test;siswa;rahasia123;',
            ';salah;kepala;pendek;',
            'Tanpa Sandi;baru@aksara.test;siswa;;XI IPA 9|Kembar',
            '',
            'Guru;guru@aksara.test;siswa;;',
            'Guru Kelas;g2@aksara.test;guru;rahasia123;X IPA 1',
            'Dobel;benar@aksara.test;siswa;rahasia123;',
        ])));

        $this->assertSame($before, User::query()->count());
        $this->assertEqualsCanonicalizing([
            'Baris 3: name wajib diisi.',
            'Baris 3: email tidak benar.',
            'Baris 3: password minimal 8 karakter, berisi huruf dan angka.',
            'Baris 3: role harus guru atau siswa.',
            'Baris 4: password wajib diisi.',
            'Baris 4: kelas XI IPA 9 belum ada.',
            'Baris 4: ada lebih dari satu kelas bernama Kembar.',
            'Baris 6: email guru@aksara.test sudah dipakai akun dengan peran lain.',
            'Baris 7: class hanya diisi untuk siswa. Guru pengampu dipilih di menu Kelas.',
            'Baris 2 dan 8: email benar@aksara.test dipakai lebih dari sekali.',
        ], $errors);
    }

    public function test_berkas_yang_tidak_sesuai_template_ditolak(): void
    {
        $this->assertStringContainsString('Kolom role, password tidak ditemukan', $this->kesalahan($this->unggah("name;email\nA;a@b.c\n"))[0]);
        $this->assertStringContainsString('belum berisi data', $this->kesalahan($this->unggah("name;email;role;password\n"))[0]);
        $this->assertStringContainsString('harus CSV', $this->kesalahan($this->unggah('x', 'akun.xlsx'))[0]);

        $tooMany = "name;email;role;password\n".str_repeat("A;a@b.c;siswa;rahasia123\n", AccountImporter::MAX_ROWS + 1);
        $this->assertStringContainsString('Maksimal 300 baris', $this->kesalahan($this->unggah($tooMany))[0]);
    }

    public function test_csv_dari_excel_lama_tetap_terbaca(): void
    {
        $this->unggah((string) mb_convert_encoding("name;email;role;password\r\nRené;rene@aksara.test;siswa;rahasia123\r\n", 'Windows-1252', 'UTF-8'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'rene@aksara.test', 'name' => 'René']);
    }

    public function test_template_bisa_diunduh_dan_langsung_diunggah(): void
    {
        $template = $this->get(route('admin.users.import.template'))->assertOk()->assertDownload('template-akun.csv')->getContent();

        $this->assertStringContainsString('name;email;role;password;class', (string) $template);
        $this->unggah((string) $template)->assertSessionHas('success', '2 akun dibuat, 0 akun diperbarui.');
    }

    public function test_selain_admin_ditolak(): void
    {
        $this->actingAs($this->schoolClass->teacher);

        $this->get(route('admin.users.import.template'))->assertForbidden();
        $this->unggah("name;email;role;password\n")->assertForbidden();
    }
}
