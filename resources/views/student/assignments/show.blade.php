<x-layouts::app :title="$assignment->title">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ $assignment->title }}</flux:heading>
                <flux:text>Deadline: {{ $assignment->deadline->format('d/m/Y H:i') }}</flux:text>
            </div>
            
        </div>

        <x-flash />

        <p class="whitespace-pre-line text-sm">{{ $assignment->description }}</p>

        @if ($submission)
            <div class="rounded-lg border border-neutral-200 p-4 text-sm dark:border-neutral-700">
                <p>Dikumpulkan {{ $submission->submitted_at->format('d/m/Y H:i') }} · {{ $submission->isLate() ? 'Terlambat' : 'Tepat waktu' }}</p>
                @if ($submission->pointLog)
                    <p>XP: {{ $submission->pointLog->points }}</p>
                @endif
                <p>Nilai: {{ $submission->grade ?? 'Belum dinilai' }}</p>
                @if ($submission->feedback)
                    <p>Feedback: {{ $submission->feedback }}</p>
                @endif
                @can('delete', $submission)
                    <x-confirm-delete label="Hapus kiriman" name="hapus-kiriman" :action="route('student.submissions.destroy', $submission)" message="Berkas dan XP dari kiriman ini akan dihapus." />
                @endcan
            </div>
        @endif

        @if (! $submission || auth()->user()->can('update', $submission))
            <form method="POST" action="{{ route('student.assignments.submissions.store', $assignment) }}" enctype="multipart/form-data" class="flex max-w-xl flex-col gap-4">
                @csrf
                <flux:input type="file" name="file" required
                    label="{{ $submission ? 'Ganti berkas' : 'Berkas jawaban' }} (PDF, DOC, DOCX, JPG, PNG; maks. {{ config('aksara.uploads.submission.max_kb') / 1024 }} MB)" />
                <p class="text-sm">
                    {{ $submission ? "Kalau berkasnya diganti sekarang, XP dihitung ulang menjadi {$pointsNow} XP." : "Dikumpulkan sekarang dapat {$pointsNow} XP." }}
                </p>
                <div><flux:button type="submit" variant="primary">Kumpulkan</flux:button></div>
            </form>
        @endif
    </div>
</x-layouts::app>
