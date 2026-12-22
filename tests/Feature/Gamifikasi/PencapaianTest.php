<?php

namespace Tests\Feature\Gamifikasi;

use App\Models\Badge;
use App\Models\PointLog;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Halaman pencapaian siswa, ringkasan di dashboard, dan pengaturan privasi leaderboard (FR-49, FR-52).
 */
class PencapaianTest extends TestCase
{
    use RefreshDatabase;

    /** FR-49: siswa melihat total XP, badge yang terbuka dan terkunci, serta riwayat XP */
    public function test_siswa_melihat_total_xp_dan_koleksi_badge(): void
    {
        $siswa = User::factory()->student()->create();
        $dimiliki = Badge::factory()->create(['name' => 'Badge Dimiliki']);
        Badge::factory()->create(['name' => 'Badge Terkunci']);
        $siswa->badges()->attach($dimiliki);

        PointLog::factory()->for($siswa, 'user')->create(['points' => 10]);
        PointLog::factory()->for($siswa, 'user')
            ->for(QuizAttempt::factory()->for($siswa, 'student'), 'quizAttempt')
            ->forQuizAttempt()->create(['points' => 10]);
        app(GamificationService::class)->recalculateTotal($siswa);

        $this->actingAs($siswa)
            ->get(route('student.achievements.index'))
            ->assertOk()
            ->assertSee('>20<', false)
            ->assertSeeInOrder(['Badge Dimiliki', 'Diperoleh', 'Badge Terkunci', 'Terkunci'])
            ->assertSee('Tugas:')
            ->assertSee('Kuis:');
    }

    /** FR-03: halaman pencapaian hanya untuk siswa */
    public function test_guru_tidak_dapat_membuka_halaman_pencapaian(): void
    {
        $this->actingAs(User::factory()->teacher()->create())
            ->get(route('student.achievements.index'))
            ->assertForbidden();
    }

    /** Komponen <x-gamification-summary> yang dipasang di dashboard siswa */
    public function test_ringkasan_gamifikasi_menampilkan_xp_dan_badge(): void
    {
        $siswa = User::factory()->student()->create(['total_points' => 42]);
        $siswa->badges()->attach(Badge::factory()->create(['name' => 'Pemula']));

        $this->actingAs($siswa);

        $this->blade('<x-gamification-summary :user="$user" />', ['user' => $siswa])
            ->assertSee('42')
            ->assertSee('1 badge diperoleh')
            ->assertSee(route('student.achievements.index'));
    }

    /** FR-52: siswa dapat menyembunyikan namanya dari leaderboard lewat pengaturan profil */
    public function test_siswa_dapat_menyembunyikan_nama_dari_leaderboard(): void
    {
        $siswa = User::factory()->student()->create();
        $this->actingAs($siswa);

        $this->get(route('profile.edit'))->assertOk()->assertSee('Sembunyikan nama saya dari leaderboard');

        Livewire::test('pages::settings.profile')
            ->set('hideFromLeaderboard', true)
            ->call('updateLeaderboardVisibility')
            ->assertHasNoErrors();

        $this->assertTrue($siswa->fresh()?->hide_from_leaderboard);
    }

    /** FR-52: pengaturan ini hanya untuk siswa */
    public function test_guru_tidak_dapat_mengubah_pengaturan_leaderboard_siswa(): void
    {
        $guru = User::factory()->teacher()->create();
        $this->actingAs($guru);

        $this->get(route('profile.edit'))->assertOk()->assertDontSee('Sembunyikan nama saya dari leaderboard');

        Livewire::test('pages::settings.profile')
            ->set('hideFromLeaderboard', true)
            ->call('updateLeaderboardVisibility')
            ->assertForbidden();

        $this->assertFalse($guru->fresh()?->hide_from_leaderboard);
    }
}
