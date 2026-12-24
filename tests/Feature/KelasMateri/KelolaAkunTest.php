<?php

namespace Tests\Feature\KelasMateri;

use App\Models\SchoolClass;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Admin mengelola akun guru dan siswa (FR-06, FR-07, FR-15).
 */
class KelolaAkunTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    /** FR-06: admin menambah, melihat, dan mengubah akun */
    public function test_admin_dapat_menambah_dan_mengubah_akun(): void
    {
        $this->actingAs($this->admin);
        $this->get(route('admin.users.index'))->assertOk();
        $this->get(route('admin.users.create'))->assertOk();

        $this->post(route('admin.users.store'), [
            'name' => 'Guru Baru', 'email' => 'baru@aksara.test', 'role' => User::ROLE_TEACHER, 'password' => 'rahasia123',
        ])->assertRedirect(route('admin.users.index'));

        $user = User::query()->where('email', 'baru@aksara.test')->firstOrFail();
        $this->assertStringStartsWith('2', (string) $user->id);
        $this->get(route('admin.users.edit', $user))->assertOk()->assertSee('Guru Baru');

        $this->put(route('admin.users.update', $user), ['name' => 'Guru Lama', 'email' => 'baru@aksara.test'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Guru Lama', $user->refresh()->name);
        $this->assertTrue(Hash::check('rahasia123', $user->password));

        $this->put(route('admin.users.update', $user), ['name' => 'Guru Lama', 'email' => 'baru@aksara.test', 'password' => 'sandiBaru123']);
        $this->assertTrue(Hash::check('sandiBaru123', $user->refresh()->password));
    }

    /** FR-06: isian salah ditolak dan peran tidak bisa diubah (D-52, D-54) */
    public function test_isian_akun_tidak_valid_ditolak(): void
    {
        $student = User::factory()->create();
        $this->actingAs($this->admin);

        $this->post(route('admin.users.store'), [
            'name' => str_repeat('a', 71), 'email' => $student->email, 'role' => User::ROLE_ADMIN, 'password' => 'abcdefgh',
        ])->assertSessionHasErrors(['name', 'email', 'role', 'password']);

        $this->put(route('admin.users.update', $student), [
            'name' => 'X', 'email' => $student->email, 'role' => User::ROLE_TEACHER,
        ])->assertSessionHasErrors('role');
    }

    /** FR-07: guru yang masih mengampu kelas tidak bisa dihapus */
    public function test_guru_pengampu_tidak_bisa_dihapus(): void
    {
        $class = SchoolClass::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $class->teacher))
            ->assertSessionHas('error');

        $this->assertModelExists($class->teacher);
    }

    /** FR-15: menghapus akun siswa ikut menghapus berkas kirimannya */
    public function test_hapus_siswa_menghapus_berkas_kiriman(): void
    {
        Storage::fake(config('aksara.uploads.disk'));
        $submission = Submission::factory()->create();
        Storage::disk(config('aksara.uploads.disk'))->put($submission->file_path, 'isi');

        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $submission->student))
            ->assertRedirect(route('admin.users.index'));

        $this->assertModelMissing($submission);
        Storage::disk(config('aksara.uploads.disk'))->assertMissing($submission->file_path);
    }

    /** FR-03: selain admin ditolak, dan akun admin tidak bisa diubah dari sini */
    public function test_hak_akses_kelola_akun(): void
    {
        $this->actingAs(User::factory()->teacher()->create())->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin))->assertForbidden();
    }

    /** Admin mencari akun menurut nama, email, atau ID dan menyaring peran */
    public function test_admin_dapat_mencari_akun(): void
    {
        $budi = User::factory()->student()->create(['name' => 'Budi Santoso', 'email' => 'budi@aksara.test']);
        User::factory()->teacher()->create(['name' => 'Budiman Guru', 'email' => 'guru@aksara.test']);
        User::factory()->student()->create(['name' => 'Citra', 'email' => 'citra@aksara.test']);
        $this->actingAs($this->admin);

        $this->get(route('admin.users.index', ['cari' => 'budi']))->assertOk()
            ->assertSee(['Budi Santoso', 'Budiman Guru'])->assertDontSee('Citra');
        $this->get(route('admin.users.index', ['cari' => 'budi', 'peran' => User::ROLE_STUDENT]))
            ->assertSee('Budi Santoso')->assertDontSee('Budiman Guru');
        $this->get(route('admin.users.index', ['cari' => $budi->id]))->assertSee('Budi Santoso')->assertDontSee('Citra');
        $this->get(route('admin.users.index', ['cari' => 'tidak ada']))->assertSee('Tidak ada akun yang cocok');
        $this->get(route('admin.users.index', ['cari' => $this->admin->email]))->assertSee('Tidak ada akun yang cocok');
    }
}
