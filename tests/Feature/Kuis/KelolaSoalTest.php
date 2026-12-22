<?php

namespace Tests\Feature\Kuis;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guru mengelola soal pilihan ganda (FR-28) yang dikunci setelah kuis dikerjakan (FR-29).
 */
class KelolaSoalTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = User::factory()->teacher()->create();
        $kelas = SchoolClass::factory()->for($this->guru, 'teacher')->create();
        $this->quiz = Quiz::factory()->for($kelas)->create();
    }

    /**
     * @return array<string, string>
     */
    private function isianSoal(array $ubah = []): array
    {
        return array_merge([
            'question' => 'Ibu kota Indonesia adalah ...',
            'option_a' => 'Bandung',
            'option_b' => 'Jakarta',
            'option_c' => 'Surabaya',
            'option_d' => 'Medan',
            'answer' => 'B',
        ], $ubah);
    }

    /** FR-28: guru menambah soal beserta kunci jawaban */
    public function test_guru_dapat_menambah_soal(): void
    {
        $this->actingAs($this->guru);

        $this->get(route('teacher.quizzes.questions.create', $this->quiz))->assertOk();

        $this->post(route('teacher.quizzes.questions.store', $this->quiz), $this->isianSoal())
            ->assertRedirect(route('teacher.quizzes.show', $this->quiz));

        $this->assertDatabaseHas('quiz_questions', [
            'quiz_id' => $this->quiz->id,
            'option_b' => 'Jakarta',
            'answer' => 'B',
        ]);
    }

    /** FR-28: kunci jawaban di luar A-D dan pilihan lebih dari 150 karakter ditolak */
    public function test_isian_soal_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->guru)
            ->post(route('teacher.quizzes.questions.store', $this->quiz), $this->isianSoal([
                'answer' => 'E',
                'option_a' => str_repeat('a', 151),
                'question' => '',
            ]))
            ->assertSessionHasErrors(['answer', 'option_a', 'question']);

        $this->assertDatabaseCount('quiz_questions', 0);
    }

    /** FR-28: guru mengubah dan menghapus soal */
    public function test_guru_dapat_mengubah_dan_menghapus_soal(): void
    {
        $soal = QuizQuestion::factory()->for($this->quiz)->create();
        $this->actingAs($this->guru);

        $this->get(route('teacher.questions.edit', $soal))->assertOk();

        $this->put(route('teacher.questions.update', $soal), $this->isianSoal(['answer' => 'C']))
            ->assertRedirect(route('teacher.quizzes.show', $this->quiz));
        $this->assertSame('C', $soal->fresh()?->answer);

        $this->delete(route('teacher.questions.destroy', $soal))
            ->assertRedirect(route('teacher.quizzes.show', $this->quiz));
        $this->assertModelMissing($soal);
    }

    /** FR-29: setelah ada pengerjaan, soal tidak bisa ditambah, diubah, atau dihapus */
    public function test_soal_dikunci_setelah_kuis_dikerjakan(): void
    {
        $soal = QuizQuestion::factory()->for($this->quiz)->create(['answer' => 'A']);
        QuizAttempt::factory()->for($this->quiz)->create();
        $this->actingAs($this->guru);

        $this->get(route('teacher.quizzes.questions.create', $this->quiz))->assertForbidden();
        $this->post(route('teacher.quizzes.questions.store', $this->quiz), $this->isianSoal())->assertForbidden();
        $this->put(route('teacher.questions.update', $soal), $this->isianSoal(['answer' => 'D']))->assertForbidden();
        $this->delete(route('teacher.questions.destroy', $soal))->assertForbidden();

        $this->assertSame('A', $soal->fresh()?->answer);
        $this->assertDatabaseCount('quiz_questions', 1);
    }

    /** NFR-03: guru lain tidak bisa menambah soal di kuis kelas yang tidak diampunya */
    public function test_guru_lain_tidak_dapat_menambah_soal(): void
    {
        $this->actingAs(User::factory()->teacher()->create())
            ->post(route('teacher.quizzes.questions.store', $this->quiz), $this->isianSoal())
            ->assertForbidden();

        $this->assertDatabaseCount('quiz_questions', 0);
    }
}
