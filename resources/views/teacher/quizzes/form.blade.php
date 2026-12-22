{{-- Isian kuis yang sama untuk buat dan ubah. $quiz null saat membuat; $locked = sudah ada pengerjaan. --}}
@php($locked = $locked ?? false)

<flux:input name="title" label="Judul kuis" maxlength="150" required
    :value="old('title', $quiz?->title)" />

<div>
    <flux:input name="duration_minutes" type="number" min="1" max="300" label="Durasi (menit)" required
        :value="old('duration_minutes', $quiz?->duration_minutes)" />
    @if ($locked)
        <flux:text class="mt-1 text-xs">Durasi dikunci karena kuis sudah dikerjakan siswa.</flux:text>
    @endif
</div>

<flux:input name="passing_score" type="number" min="0" max="100" label="Batas tuntas (0–100)" required
    :value="old('passing_score', $quiz?->passing_score ?? config('aksara.quiz.default_passing_score'))" />
