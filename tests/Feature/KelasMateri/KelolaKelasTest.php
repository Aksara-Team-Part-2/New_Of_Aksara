<?php

namespace Tests\Feature\KelasMateri;

use App\Models\Assignment;
use App\Models\ClassSchedule;
use App\Models\Material;
use App\Models\PointLog;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\SchoolClass;
use App\Models\Submission;
use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kelas, anggota, dan jadwal (FR-08 s.d. FR-12).
 */
class KelolaKelasTest extends TestCase
{
    use RefreshDatabase;

    /** FR-08, FR-09: admin mengelola kelas dan anggotanya */
    public function test_admin_dapat_mengelola_kelas_dan_siswa(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->create();
        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.classes.create'))->assertOk();

        $this->post(route('admin.classes.store'), ['name' => 'X IPA 2', 'teacher_id' => $teacher->id]);
        $class = SchoolClass::query()->firstOrFail();
        $this->get(route('admin.classes.index'))->assertOk()->assertSee('X IPA 2');
        $this->get(route('admin.classes.edit', $class))->assertOk();
        $this->put(route('admin.classes.update', $class), ['name' => 'X IPA 3', 'teacher_id' => $teacher->id]);
        $this->assertSame('X IPA 3', $class->refresh()->name);

        $this->post(route('admin.classes.students.store', $class), ['student_ids' => [$student->id]]);
        $this->assertTrue($class->hasStudent($student));
        $this->get(route('admin.classes.show', $class))->assertOk()->assertSee($student->email);
        $this->post(route('admin.classes.students.store', $class), ['student_ids' => [$student->id]])
            ->assertSessionHasErrors('student_ids.0');

        $this->delete(route('admin.classes.students.destroy', [$class, $student]));
        $this->assertFalse($class->hasStudent($student));
    }

    /** FR-08, FR-43: menghapus kelas menghitung ulang XP siswa */
    public function test_hapus_kelas_menghitung_ulang_xp(): void
    {
        $log = PointLog::factory()->create();
        app(GamificationService::class)->recalculateTotal($log->user);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('admin.classes.destroy', $log->class_id))
            ->assertRedirect(route('admin.classes.index'));

        $this->assertSame(0, $log->user->refresh()->total_points);
    }

    /** FR-08: guru pengampu harus akun guru */
    public function test_pengampu_bukan_guru_ditolak(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.classes.store'), ['name' => 'X', 'teacher_id' => User::factory()->create()->id])
            ->assertSessionHasErrors('teacher_id');
    }

    /** FR-10: admin mengelola jadwal */
    public function test_admin_dapat_mengelola_jadwal(): void
    {
        $class = SchoolClass::factory()->create();
        $data = ['class_id' => $class->id, 'day' => 'mon', 'start_time' => '07:00', 'end_time' => '08:30', 'meeting_link' => null];
        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('admin.schedules.create'))->assertOk();

        $this->post(route('admin.schedules.store'), $data)->assertRedirect(route('admin.schedules.index'));
        $schedule = ClassSchedule::query()->firstOrFail();
        $this->get(route('admin.schedules.index'))->assertOk()->assertSee('Senin');
        $this->get(route('admin.schedules.edit', $schedule))->assertOk();

        $this->put(route('admin.schedules.update', $schedule), [...$data, 'day' => 'tue']);
        $this->assertSame('tue', $schedule->refresh()->day);

        $this->put(route('admin.schedules.update', $schedule), [...$data, 'end_time' => '06:00', 'meeting_link' => 'javascript:alert(1)'])
            ->assertSessionHasErrors(['end_time', 'meeting_link']);

        $this->delete(route('admin.schedules.destroy', $schedule));
        $this->assertModelMissing($schedule);
    }

    /** FR-11, FR-12: guru pengampu melihat kelas, siswa, dan mengubah tautan pertemuan */
    public function test_guru_pengampu_melihat_kelas_dan_mengubah_tautan(): void
    {
        $schedule = ClassSchedule::factory()->create();
        $class = $schedule->schoolClass;
        $student = User::factory()->create();
        $class->students()->attach($student);
        $this->actingAs($class->teacher);

        $this->get(route('teacher.dashboard'))->assertOk()->assertSee($class->name);
        $this->get(route('teacher.classes.index'))->assertOk()->assertSee($class->name);
        $this->get(route('teacher.classes.show', $class))->assertOk();
        $this->get(route('teacher.classes.students', $class))->assertOk()->assertSee($student->email);
        $this->get(route('teacher.schedules.edit', $schedule))->assertOk();
        $this->patch(route('teacher.schedules.update', $schedule), ['meeting_link' => 'https://zoom.us/j/1']);

        $this->assertSame('https://zoom.us/j/1', $schedule->refresh()->meeting_link);
    }

    /** NFR-03: guru lain dan siswa di luar kelas ditolak */
    public function test_akses_kelas_lain_ditolak(): void
    {
        $schedule = ClassSchedule::factory()->create();
        $this->actingAs(User::factory()->teacher()->create());
        $this->get(route('teacher.classes.show', $schedule->class_id))->assertForbidden();
        $this->patch(route('teacher.schedules.update', $schedule), ['meeting_link' => null])->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->get(route('student.classes.show', $schedule->class_id))->assertForbidden();
    }

    /** Siswa melihat kelas yang diikutinya beserta jadwal */
    public function test_siswa_melihat_kelasnya(): void
    {
        $schedule = ClassSchedule::factory()->create();
        $student = User::factory()->create();
        $schedule->schoolClass->students()->attach($student);
        $this->actingAs($student);

        $this->get(route('student.classes.index'))->assertOk()->assertSee($schedule->schoolClass->name);
        $this->get(route('student.classes.show', $schedule->class_id))->assertOk()->assertSee('Buka pertemuan');
    }

    /** FR-09: beberapa siswa ditambahkan sekaligus; bila satu tidak valid, tidak ada yang masuk */
    public function test_admin_menambah_beberapa_siswa_sekaligus(): void
    {
        $class = SchoolClass::factory()->create();
        $students = User::factory()->student()->count(3)->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('admin.classes.students.store', $class), ['student_ids' => [$students[0]->id, $class->teacher_id]])
            ->assertSessionHasErrors('student_ids.1');
        $this->post(route('admin.classes.students.store', $class), [])->assertSessionHasErrors('student_ids');
        $this->assertSame(0, $class->students()->count());

        $this->post(route('admin.classes.students.store', $class), ['student_ids' => $students->modelKeys()])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', '3 siswa berhasil ditambahkan.');
        $this->assertSame(3, $class->students()->count());
    }

    /** Halaman kelas siswa memuat tugas, materi, dan kuis kelas itu saja */
    public function test_halaman_kelas_siswa_menampilkan_isi_kelas(): void
    {
        $this->freezeTime();
        $class = SchoolClass::factory()->create();
        $student = User::factory()->student()->create();
        $class->students()->attach($student);
        Assignment::factory()->for($class)->create(['title' => 'Laporan gaya', 'deadline' => now()->addWeek()]);
        $graded = Assignment::factory()->for($class)->create(['title' => 'Soal vektor']);
        Submission::factory()->for($graded)->create(['student_id' => $student->id, 'grade' => 88]);
        Material::factory()->for($class)->create(['title' => 'Hukum Newton']);
        QuizQuestion::factory()->for(Quiz::factory()->for($class)->create(['title' => 'Kuis gerak']))->create();
        Quiz::factory()->for($class)->create(['title' => 'Kuis tanpa soal']);
        Material::factory()->create(['title' => 'Materi kelas lain']);

        $this->actingAs($student)->get(route('student.classes.show', $class))
            ->assertOk()
            ->assertSee(['Laporan gaya', 'Kumpulkan, +20 XP', 'Nilai 88', 'Hukum Newton', 'Kuis gerak', 'Mulai'])
            ->assertDontSee('Kuis tanpa soal')
            ->assertDontSee('Materi kelas lain');
    }

    /** Halaman kelas guru menampilkan kiriman yang belum dinilai dan tautan ke daftar lengkap */
    public function test_halaman_kelas_guru_menampilkan_isi_kelas(): void
    {
        $class = SchoolClass::factory()->create();
        $student = User::factory()->student()->create();
        $class->students()->attach($student);
        $assignment = Assignment::factory()->for($class)->create(['title' => 'Laporan gaya']);
        Submission::factory()->for($assignment)->create(['student_id' => $student->id]);
        Material::factory()->for($class)->count(6)->create();

        $this->actingAs($class->teacher)->get(route('teacher.classes.show', $class))
            ->assertOk()
            ->assertSee(['Laporan gaya', '1 dari 1 siswa mengumpulkan', 'Nilai (1)', 'Lihat semua (6)', $student->name]);
    }
}
