<?php

namespace Tests\Feature\KelasMateri;

use App\Models\Material;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Materi kelas (FR-13 s.d. FR-16).
 */
class MateriTest extends TestCase
{
    use RefreshDatabase;

    private SchoolClass $class;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('aksara.uploads.disk'));
        $this->class = SchoolClass::factory()->create();
        $this->student = User::factory()->create();
        $this->class->students()->attach($this->student);
    }

    /** FR-13, FR-15: guru mengunggah, mengubah, mengunduh, dan menghapus materi */
    public function test_guru_dapat_mengelola_materi(): void
    {
        $this->actingAs($this->class->teacher);
        $this->get(route('teacher.classes.materials.create', $this->class))->assertOk();
        $this->post(route('teacher.classes.materials.store', $this->class), [
            'title' => 'Bab 1', 'file' => UploadedFile::fake()->create('bab1.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $material = Material::query()->firstOrFail();
        Storage::disk(config('aksara.uploads.disk'))->assertExists($material->file_path);
        $this->get(route('teacher.classes.materials.index', $this->class))->assertOk()->assertSee('Bab 1');
        $this->get(route('teacher.materials.show', $material))->assertDownload('bab-1.pdf');
        $this->get(route('teacher.materials.edit', $material))->assertOk();
        $this->put(route('teacher.materials.update', $material), ['title' => 'Bab 1 revisi']);
        $this->assertSame('Bab 1 revisi', $material->refresh()->title);

        $this->delete(route('teacher.materials.destroy', $material));
        $this->assertModelMissing($material);
        Storage::disk(config('aksara.uploads.disk'))->assertMissing($material->file_path);
    }

    /** FR-14: jenis atau ukuran berkas di luar ketentuan ditolak */
    public function test_berkas_materi_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->class->teacher);

        foreach ([['a.exe', 10], ['a.pdf', 10241]] as [$name, $size]) {
            $this->post(route('teacher.classes.materials.store', $this->class), [
                'title' => 'X', 'file' => UploadedFile::fake()->create($name, $size),
            ])->assertSessionHasErrors('file');
        }

        $this->assertSame(0, Material::query()->count());
    }

    /** FR-16: siswa terdaftar melihat dan mengunduh materi */
    public function test_siswa_dapat_mengunduh_materi(): void
    {
        $material = Material::factory()->for($this->class)->create();
        Storage::disk(config('aksara.uploads.disk'))->put($material->file_path, 'isi');
        $this->actingAs($this->student);

        $this->get(route('student.classes.materials.index', $this->class))->assertOk()->assertSee($material->title);
        $this->get(route('student.materials.download', $material))->assertDownload();
    }

    /** NFR-03: siswa dan guru di luar kelas ditolak */
    public function test_akses_materi_kelas_lain_ditolak(): void
    {
        $material = Material::factory()->for($this->class)->create();

        $this->actingAs(User::factory()->create())
            ->get(route('student.materials.download', $material))->assertForbidden();
        $this->actingAs(User::factory()->teacher()->create())
            ->delete(route('teacher.materials.destroy', $material))->assertForbidden();
    }
}
