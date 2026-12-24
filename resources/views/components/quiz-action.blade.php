@props(['quiz', 'attempt' => null])

{{-- Tombol kuis untuk siswa: mulai, lanjutkan, atau lihat hasil. --}}
@if ($attempt === null)
    <form method="POST" action="{{ route('student.quizzes.attempts.start', $quiz) }}"
        onsubmit="return confirm('Waktu mulai dihitung setelah kamu menekan Mulai. Lanjutkan?')">
        @csrf
        <flux:button type="submit" size="sm" variant="primary" aria-label="Mulai kuis {{ $quiz->title }}">Mulai</flux:button>
    </form>
@elseif ($attempt->isFinished())
    <a href="{{ route('student.attempts.show', $attempt) }}" class="text-sm underline">Selesai, skor {{ $attempt->score }}</a>
@else
    <flux:button size="sm" :href="route('student.attempts.show', $attempt)" aria-label="Lanjutkan kuis {{ $quiz->title }}">Lanjutkan</flux:button>
@endif
