<flux:input name="name" label="Nama kelas" maxlength="50" required placeholder="X IPA 1 - Fisika" :value="old('name', $schoolClass?->name)" />
<flux:select name="teacher_id" label="Guru pengampu">
    @foreach ($teachers as $teacher)
        <option value="{{ $teacher->id }}" @selected((int) old('teacher_id', $schoolClass?->teacher_id) === $teacher->id)>{{ $teacher->name }}</option>
    @endforeach
</flux:select>
