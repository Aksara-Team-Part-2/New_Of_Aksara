<?php

namespace Tests\Feature\Gamifikasi;

use App\Models\Badge;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Admin mengelola master badge beserta ikonnya (FR-37, FR-38, FR-39, D-48).
 */
class MasterBadgeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('aksara.uploads.badge_icon.disk'));
        $this->admin = User::factory()->admin()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function isianBadge(array $ubah = []): array
    {
        return array_merge([
            'name' => 'Rajin',
            'description' => 'Mengumpulkan 100 XP.',
            'trigger_type' => Badge::TRIGGER_XP_THRESHOLD,
            'requirement_value' => 100,
            'icon' => UploadedFile::fake()->image('rajin.png', 64, 64),
        ], $ubah);
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('aksara.uploads.badge_icon.disk'));
    }

    /** FR-37: admin membuat badge dan ikonnya tersimpan di disk publik */
    public function test_admin_dapat_membuat_badge_dengan_ikon(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('admin.badges.index'))->assertOk();
        $this->get(route('admin.badges.create'))->assertOk();

        $this->post(route('admin.badges.store'), $this->isianBadge())
            ->assertRedirect(route('admin.badges.index'));

        $badge = Badge::query()->firstOrFail();
        $this->assertSame(100, $badge->requirement_value);
        $this->assertStringStartsWith('badges/', $badge->icon_path);
        $this->disk()->assertExists($badge->icon_path);

        $this->get(route('admin.badges.index'))->assertSee('Rajin');
    }

    /** FR-38, D-48: pemicu tidak dikenal, nilai syarat kosong, ikon SVG, dan ikon > 512 KB ditolak */
    public function test_isian_badge_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.badges.store'), $this->isianBadge(['trigger_type' => 'login_count']))
            ->assertSessionHasErrors('trigger_type');

        $this->post(route('admin.badges.store'), $this->isianBadge(['requirement_value' => null]))
            ->assertSessionHasErrors('requirement_value');

        $this->post(route('admin.badges.store'), $this->isianBadge([
            'icon' => UploadedFile::fake()->create('ikon.svg', 5, 'image/svg+xml'),
        ]))->assertSessionHasErrors('icon');

        $this->post(route('admin.badges.store'), $this->isianBadge([
            'icon' => UploadedFile::fake()->image('besar.png')->size(600),
        ]))->assertSessionHasErrors('icon');

        $this->assertDatabaseCount('badges', 0);
    }

    /** FR-38: nilai syarat tidak disimpan untuk pemicu kuis */
    public function test_nilai_syarat_diabaikan_untuk_pemicu_kuis(): void
    {
        $this->actingAs($this->admin)->post(route('admin.badges.store'), $this->isianBadge([
            'trigger_type' => Badge::TRIGGER_PERFECT_QUIZ,
            'requirement_value' => 5,
        ]));

        $this->assertNull(Badge::query()->firstOrFail()->requirement_value);
    }

    /** D-48: mengganti ikon menghapus berkas ikon lama; tanpa ikon baru, ikon lama dipertahankan */
    public function test_admin_dapat_mengubah_badge_dan_mengganti_ikon(): void
    {
        $this->actingAs($this->admin)->post(route('admin.badges.store'), $this->isianBadge());
        $badge = Badge::query()->firstOrFail();
        $ikonLama = $badge->icon_path;

        $this->get(route('admin.badges.edit', $badge))->assertOk();

        $this->put(route('admin.badges.update', $badge), $this->isianBadge(['name' => 'Rajin Sekali', 'icon' => null]))
            ->assertRedirect(route('admin.badges.index'));
        $this->assertSame('Rajin Sekali', $badge->fresh()?->name);
        $this->assertSame($ikonLama, $badge->fresh()?->icon_path);

        $this->put(route('admin.badges.update', $badge), $this->isianBadge([
            'icon' => UploadedFile::fake()->image('baru.jpg', 64, 64),
        ]));

        $this->disk()->assertMissing($ikonLama);
        $this->disk()->assertExists((string) $badge->fresh()?->icon_path);
    }

    /** FR-39: menghapus badge ikut menghapus perolehan siswa dan berkas ikonnya */
    public function test_hapus_badge_menghapus_perolehan_siswa_dan_ikon(): void
    {
        $this->actingAs($this->admin)->post(route('admin.badges.store'), $this->isianBadge());
        $badge = Badge::query()->firstOrFail();
        $siswa = User::factory()->student()->create();
        $siswa->badges()->attach($badge);

        $this->delete(route('admin.badges.destroy', $badge))->assertRedirect(route('admin.badges.index'));

        $this->assertModelMissing($badge);
        $this->assertDatabaseCount('user_badges', 0);
        $this->disk()->assertMissing($badge->icon_path);
    }

    /** FR-03: guru dan siswa tidak bisa membuka master badge */
    public function test_selain_admin_tidak_dapat_mengelola_badge(): void
    {
        $this->actingAs(User::factory()->teacher()->create())
            ->get(route('admin.badges.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->student()->create())
            ->post(route('admin.badges.store'), $this->isianBadge())
            ->assertForbidden();
    }
}
