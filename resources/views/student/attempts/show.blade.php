<x-layouts::app :title="$attempt->quiz->title">
    {{--
        Jawaban disimpan setiap kali dipilih lewat fetch (FR-62). Penghitung waktu memakai waktu server
        dari endsAt(); saat habis, form dikirim otomatis (FR-33). Server tetap memeriksa batas waktu (FR-34).
    --}}
    <div class="flex max-w-3xl flex-col gap-4"
        x-data="{
            remaining: {{ max(0, (int) now()->diffInSeconds($attempt->endsAt(), false)) }},
            status: '',
            get clock() {
                const m = Math.floor(this.remaining / 60);
                const s = this.remaining % 60;
                return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            },
            start() {
                const timer = setInterval(() => {
                    this.remaining = Math.max(0, this.remaining - 1);
                    if (this.remaining === 0) {
                        clearInterval(timer);
                        this.$refs.form.submit();
                    }
                }, 1000);
            },
            async save(questionId, choice) {
                this.status = 'Menyimpan...';
                const response = await fetch('{{ route('student.attempts.answers.save', $attempt) }}', {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({ quiz_question_id: questionId, choice: choice }),
                });
                this.status = response.ok ? 'Jawaban tersimpan' : 'Gagal menyimpan, waktu mungkin sudah habis';
            },
        }"
        x-init="start()">

        <div class="sticky top-0 z-10 flex items-center justify-between gap-4 rounded-lg border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-zinc-800">
            <div>
                <flux:heading size="lg">{{ $attempt->quiz->title }}</flux:heading>
                <p class="text-sm text-neutral-500" x-text="status"></p>
            </div>
            <div class="text-end">
                <p class="text-xs text-neutral-500">Sisa waktu</p>
                <p class="font-mono text-2xl font-semibold" x-text="clock"></p>
            </div>
        </div>

        <x-flash />

        <form x-ref="form" method="POST" action="{{ route('student.attempts.submit', $attempt) }}" class="flex flex-col gap-4">
            @csrf

            @foreach ($attempt->quiz->questions as $question)
                <fieldset class="rounded-lg border border-neutral-200 p-4 dark:border-neutral-700">
                    <legend class="px-1 font-medium">{{ $loop->iteration }}. {{ $question->question }}</legend>

                    <div class="mt-2 flex flex-col gap-2">
                        @foreach (\App\Models\QuizQuestion::CHOICES as $choice)
                            <label class="flex cursor-pointer items-center gap-3 rounded-md px-2 py-1 hover:bg-neutral-100 dark:hover:bg-neutral-700">
                                <input type="radio" name="answers[{{ $question->id }}]" value="{{ $choice }}"
                                    @checked($savedAnswers->get($question->id) === $choice)
                                    x-on:change="save({{ $question->id }}, '{{ $choice }}')">
                                <span>{{ $choice }}. {{ $question->{'option_'.strtolower($choice)} }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            <div>
                <flux:button type="submit" variant="primary"
                    onclick="return confirm('Kirim jawaban sekarang? Setelah dikirim, jawaban tidak bisa diubah.')">
                    Kirim jawaban
                </flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
