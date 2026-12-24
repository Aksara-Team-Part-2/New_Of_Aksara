<flux:input name="title" label="Judul tugas" maxlength="150" required :value="old('title', $assignment?->title)" />
<flux:textarea name="description" label="Instruksi (opsional)" maxlength="2000">{{ old('description', $assignment?->description) }}</flux:textarea>
<flux:input type="datetime-local" name="deadline" label="Deadline" required :value="old('deadline', $assignment?->deadline->format('Y-m-d\TH:i'))" />
