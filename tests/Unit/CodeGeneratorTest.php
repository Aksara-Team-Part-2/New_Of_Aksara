<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class CodeGeneratorTest extends TestCase
{
    use RefreshDatabase;

    /** D-52: users.id = peran (1) + tahun (2) + nomor urut (4) */
    public function test_id_user_berisi_kode_peran_tahun_dan_nomor_urut(): void
    {
        $this->travelTo(Carbon::parse('2026-03-01 08:00:00'));

        $siswa1 = User::factory()->student()->create();
        $siswa2 = User::factory()->student()->create();
        $guru = User::factory()->teacher()->create();
        $admin = User::factory()->admin()->create();

        $this->assertSame(3260001, $siswa1->id);
        $this->assertSame(3260002, $siswa2->id);
        $this->assertSame(2260001, $guru->id);
        $this->assertSame(1260001, $admin->id);
    }

    /** D-52: nomor yang sudah dipakai tidak dipakai ulang */
    public function test_nomor_urut_tidak_dipakai_ulang_setelah_data_dihapus(): void
    {
        $this->travelTo(Carbon::parse('2026-03-01 08:00:00'));

        User::factory()->create()->delete();
        $baru = User::factory()->create();

        $this->assertSame(3260002, $baru->id);
    }

    /** D-52: nomor urut mulai lagi dari 1 setiap tahun */
    public function test_nomor_urut_mulai_dari_satu_di_tahun_baru(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 10:00:00'));
        User::factory()->create();

        $this->travelTo(Carbon::parse('2027-01-02 10:00:00'));
        $tahunBaru = User::factory()->create();

        $this->assertSame(3270001, $tahunBaru->id);
    }

    /** D-07, D-52: tahun dihitung dengan zona waktu Asia/Jakarta */
    public function test_tahun_mengikuti_zona_waktu_jakarta(): void
    {
        // 31 Desember 2026 pukul 17.30 UTC = 1 Januari 2027 pukul 00.30 WIB
        $this->travelTo(Carbon::parse('2026-12-31 17:30:00', 'UTC'));

        $user = User::factory()->create();

        $this->assertSame(3270001, $user->id);
    }

    /** D-52: nomor urut tidak boleh melebihi jumlah digit */
    public function test_nomor_urut_yang_habis_ditolak(): void
    {
        $this->travelTo(Carbon::parse('2026-03-01 08:00:00'));

        DB::table('code_sequences')->insert([
            'name' => 'users:326', 'last_number' => 9999, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->expectException(RuntimeException::class);

        User::factory()->student()->create();
    }

    /** Peran menentukan helper isAdmin(), isTeacher(), isStudent() */
    public function test_helper_peran_sesuai_role(): void
    {
        $this->assertTrue(User::factory()->admin()->make()->isAdmin());
        $this->assertTrue(User::factory()->teacher()->make()->isTeacher());
        $this->assertTrue(User::factory()->student()->make()->isStudent());
        $this->assertFalse(User::factory()->student()->make()->isTeacher());
    }
}
