{{-- Isian soal yang sama untuk tambah dan ubah. $question null saat menambah. --}}
<flux:textarea name="question" label="Pertanyaan" rows="3" maxlength="1000" required>{{ old('question', $question?->question) }}</flux:textarea>

@foreach (\App\Models\QuizQuestion::CHOICES as $choice)
    @php($field = 'option_'.strtolower($choice))
    <flux:input :name="$field" :label="'Pilihan '.$choice" maxlength="150" required
        :value="old($field, $question?->{$field})" />
@endforeach

<flux:select name="answer" label="Kunci jawaban" required>
    @foreach (\App\Models\QuizQuestion::CHOICES as $choice)
        <option value="{{ $choice }}" @selected(old('answer', $question?->answer) === $choice)>{{ $choice }}</option>
    @endforeach
</flux:select>
