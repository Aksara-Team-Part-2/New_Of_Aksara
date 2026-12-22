<?php

namespace Tests\Feature\Gamifikasi;

use App\Models\PointLog;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Akses leaderboard kelas dan pengaturannya (FR-46, FR-48, FR-51, FR-52).
 */
class LeaderboardTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $siswa;

    private SchoolClass $kelas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = User::factory()->teacher()->create();
        $this->siswa = User::factory()->student()->create(['name' => 'Ani Aktif']);
        $this->kelas = SchoolClass::factory()->for($this->guru, 'teacher')->create();
        $this->kelas->students()->attach($this->siswa);
        PointLog::factory()->for($this->siswa, 'user')->for($this->kelas, 'schoolClass')->create(['points' => 10]);
    }

    /** FR-46: siswa terdaftar, guru pengampu, dan admin dapat melihat leaderboard */
    public function test_anggota_pengampu_dan_admin_dapat_melihat_leaderboard(): void
    {
        foreach ([$this->siswa, $this->guru, User::factory()->admin()->create()] as $pengguna) {
            $this->actingAs($pengguna)
                ->get(route('classes.leaderboard', $this->kelas))
                ->assertOk()
                ->assertSee('Ani Aktif');
        }
    }

    /** FR-48: pengguna yang bukan anggota atau pengampu kelas ditolak */
    public function test_bukan_anggota_kelas_ditolak(): void
    {
        $this->actingAs(User::factory()->student()->create())
            ->get(route('classes.leaderboard', $this->kelas))
            ->assertForbidden();

        $this->actingAs(User::factory()->teacher()->create())
            ->get(route('classes.leaderboard', $this->kelas))
            ->assertForbidden();
    }

    /** FR-51: guru pengampu mematikan leaderboard; siswa tidak bisa melihatnya, guru masih bisa */
    public function test_guru_pengampu_dapat_mematikan_leaderboard(): void
    {
        $this->actingAs($this->guru)
            ->from(route('classes.leaderboard', $this->kelas))
            ->patch(route('teacher.classes.leaderboard.update', $this->kelas), ['leaderboard_enabled' => 0])
            ->assertRedirect(route('classes.leaderboard', $this->kelas));

        $this->assertFalse($this->kelas->fresh()?->leaderboard_enabled);
        $this->get(route('classes.leaderboard', $this->kelas))->assertOk()->assertSee('sedang dimatikan');

        $this->actingAs($this->siswa)
            ->get(route('classes.leaderboard', $this->kelas))
            ->assertForbidden();

        $this->actingAs($this->guru)
            ->patch(route('teacher.classes.leaderboard.update', $this->kelas), ['leaderboard_enabled' => 1]);
        $this->assertTrue($this->kelas->fresh()?->leaderboard_enabled);
    }

    /** FR-51: guru lain tidak bisa mengubah, dan nilai yang tidak valid ditolak */
    public function test_pengaturan_leaderboard_tidak_valid_ditolak(): void
    {
        $this->actingAs(User::factory()->teacher()->create())
            ->patch(route('teacher.classes.leaderboard.update', $this->kelas), ['leaderboard_enabled' => 0])
            ->assertForbidden();

        $this->actingAs($this->guru)
            ->patch(route('teacher.classes.leaderboard.update', $this->kelas), ['leaderboard_enabled' => 'mungkin'])
            ->assertSessionHasErrors('leaderboard_enabled');

        $this->assertTrue($this->kelas->fresh()?->leaderboard_enabled);
    }

    /** FR-52: nama siswa yang disembunyikan tidak terlihat oleh siswa lain, tetapi terlihat oleh guru */
    public function test_nama_tersembunyi_di_leaderboard(): void
    {
        $this->siswa->update(['hide_from_leaderboard' => true]);
        $lain = User::factory()->student()->create();
        $this->kelas->students()->attach($lain);

        $this->actingAs($lain)
            ->get(route('classes.leaderboard', $this->kelas))
            ->assertSee('Siswa (disembunyikan)')
            ->assertDontSee('Ani Aktif');

        $this->actingAs($this->guru)
            ->get(route('classes.leaderboard', $this->kelas))
            ->assertSee('Ani Aktif');
    }
}
