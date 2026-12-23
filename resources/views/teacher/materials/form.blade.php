<flux:input name="title" label="Judul" maxlength="150" required :value="old('title', $material?->title)" />
<flux:textarea name="description" label="Deskripsi (opsional)" maxlength="1000">{{ old('description', $material?->description) }}</flux:textarea>
