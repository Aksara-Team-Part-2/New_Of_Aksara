@php($days = ['mon' => 'Senin', 'tue' => 'Selasa', 'wed' => 'Rabu', 'thu' => 'Kamis', 'fri' => 'Jumat', 'sat' => 'Sabtu'])
<flux:select name="class_id" label="Kelas">
    @foreach ($classes as $class)
        <option value="{{ $class->id }}" @selected((int) old('class_id', $schedule?->class_id) === $class->id)>{{ $class->name }}</option>
    @endforeach
</flux:select>
<flux:select name="day" label="Hari">
    @foreach ($days as $value => $label)
        <option value="{{ $value }}" @selected(old('day', $schedule?->day) === $value)>{{ $label }}</option>
    @endforeach
</flux:select>
<flux:input name="start_time" type="time" label="Jam mulai" required :value="old('start_time', substr((string) $schedule?->start_time, 0, 5))" />
<flux:input name="end_time" type="time" label="Jam selesai" required :value="old('end_time', substr((string) $schedule?->end_time, 0, 5))" />
<flux:input name="meeting_link" type="url" label="Tautan pertemuan (opsional)" maxlength="150" :value="old('meeting_link', $schedule?->meeting_link)" />
