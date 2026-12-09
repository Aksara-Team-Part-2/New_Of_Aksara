<?php

namespace Tests\Feature\Akses;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardPeranTest extends TestCase
{
    use RefreshDatabase;

    /** FR-02: admin diarahkan ke dashboard admin */
    public function test_admin_diarahkan_ke_dashboard_admin(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))->assertOk();
    }

    /** FR-02: guru diarahkan ke dashboard guru */
    public function test_guru_diarahkan_ke_dashboard_guru(): void
    {
        $this->actingAs(User::factory()->teacher()->create())
            ->get(route('dashboard'))
            ->assertRedirect(route('teacher.dashboard'));

        $this->get(route('teacher.dashboard'))->assertOk();
    }

    /** FR-02: siswa diarahkan ke dashboard siswa */
    public function test_siswa_diarahkan_ke_dashboard_siswa(): void
    {
        $this->actingAs(User::factory()->student()->create())
            ->get(route('dashboard'))
            ->assertRedirect(route('student.dashboard'));

        $this->get(route('student.dashboard'))->assertOk();
    }

    /** FR-03: pengguna tidak bisa membuka halaman peran lain */
    public function test_pengguna_tidak_bisa_membuka_halaman_peran_lain(): void
    {
        $this->actingAs(User::factory()->teacher()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs(User::factory()->student()->create())
            ->get(route('teacher.dashboard'))
            ->assertForbidden();
    }

    /** FR-03: tamu yang membuka halaman peran diarahkan ke login */
    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('student.dashboard'))->assertRedirect(route('login'));
    }
}
