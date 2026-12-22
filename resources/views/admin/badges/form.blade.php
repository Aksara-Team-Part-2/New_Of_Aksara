{{-- Isian badge untuk buat dan ubah. $badge null saat membuat. --}}
<flux:input name="name" label="Nama badge" maxlength="50" required :value="old('name', $badge?->name)" />

<flux:input name="description" label="Deskripsi" maxlength="150" required :value="old('description', $badge?->description)" />

<flux:select name="trigger_type" label="Jenis pemicu" required>
    @foreach ([
        \App\Models\Badge::TRIGGER_XP_THRESHOLD => 'Total XP mencapai nilai syarat',
        \App\Models\Badge::TRIGGER_ON_TIME_COUNT => 'Jumlah tugas tepat waktu mencapai nilai syarat',
        \App\Models\Badge::TRIGGER_QUIZ_PASSED => 'Lulus kuis (skor ≥ batas tuntas)',
        \App\Models\Badge::TRIGGER_PERFECT_QUIZ => 'Kuis dengan skor 100',
        \App\Models\Badge::TRIGGER_QUIZ_IMPROVED => 'Skor kuis naik dari rata-rata sebelumnya',
    ] as $value => $label)
        <option value="{{ $value }}" @selected(old('trigger_type', $badge?->trigger_type) === $value)>{{ $label }}</option>
    @endforeach
</flux:select>

<div>
    <flux:input name="requirement_value" type="number" min="1" max="65535" label="Nilai syarat"
        :value="old('requirement_value', $badge?->requirement_value)" />
    <flux:text class="mt-1 text-xs">Wajib untuk pemicu total XP dan jumlah tugas tepat waktu; diabaikan untuk pemicu kuis.</flux:text>
</div>

<div>
    <flux:input name="icon" type="file" label="Ikon (png, jpg, atau webp, maks. 512 KB)" accept=".png,.jpg,.jpeg,.webp" />
    @if ($badge)
        <div class="mt-2 flex items-center gap-2 text-sm text-neutral-500">
            <x-badge-icon :badge="$badge" /> Ikon sekarang. Kosongkan bila tidak ingin mengganti.
        </div>
    @endif
</div>
