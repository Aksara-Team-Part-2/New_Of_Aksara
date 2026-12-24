<x-layouts::app :title="'Kiriman tugas'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Kiriman: {{ $assignment->title }}</flux:heading>
                <flux:text>Deadline: {{ $assignment->deadline->format('d/m/Y H:i') }}</flux:text>
            </div>
            @if ($submissions->isNotEmpty())
                <div class="flex flex-wrap gap-2">
                    <flux:button :href="route('teacher.grades.import.template', ['assignment' => $assignment])" data-unduh>Unduh template nilai</flux:button>
                    <flux:button :href="route('teacher.dashboard').'#impor-nilai'">Unggah nilai CSV</flux:button>
                </div>
            @endif
        </div>

        <x-flash />

        @if ($errors->any())
            <p class="text-sm text-red-600">{{ $errors->first() }}</p>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 dark:border-neutral-700">
                    <tr><th class="py-2 pe-4">Siswa</th><th class="py-2 pe-4">Status</th><th class="py-2 pe-4">Berkas</th><th class="py-2 pe-4">Nilai dan feedback</th></tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr class="border-b border-neutral-100 align-top dark:border-neutral-800">
                            <td class="py-2 pe-4">{{ $student->name }}</td>
                            <td class="py-2 pe-4">@php($submission = $submissions->get($student->id))
                                @if ($submission === null)
                                    Belum mengumpulkan
                                @else
                                    {{ $submission->isLate() ? 'Terlambat' : 'Tepat waktu' }}<br>
                                    <span class="text-neutral-500">{{ $submission->submitted_at->format('d/m/Y H:i') }}</span>
                                @endif</td>
                            <td class="py-2 pe-4">@if ($submission)<a href="{{ route('teacher.submissions.download', $submission) }}" data-unduh class="underline">Unduh</a>@endif</td>
                            <td class="py-2 pe-4">@if ($submission)
                                    <form method="POST" action="{{ route('teacher.submissions.grade', $submission) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" name="grade" min="0" max="100" required value="{{ $submission->grade }}" aria-label="Nilai" class="w-20 rounded border border-neutral-300 bg-transparent px-2 py-1">
                                        <input type="text" name="feedback" maxlength="1000" value="{{ $submission->feedback }}" placeholder="Feedback" aria-label="Feedback" class="rounded border border-neutral-300 bg-transparent px-2 py-1">
                                        <flux:button type="submit" size="sm">Simpan</flux:button>
                                    </form>
                                @endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-neutral-500">Belum ada siswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
