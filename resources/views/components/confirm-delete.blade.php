@props(['name', 'action', 'message', 'label' => 'Hapus'])

{{-- Tombol hapus dengan dialog konfirmasi. --}}
<flux:modal.trigger :name="$name">
    <button type="button" class="text-red-600 underline">{{ $label }}</button>
</flux:modal.trigger>

<flux:modal :name="$name" class="max-w-md text-start">
    <form method="POST" action="{{ $action }}" class="flex flex-col gap-4">
        @csrf
        @method('DELETE')
        <flux:heading size="lg">{{ $label }}?</flux:heading>
        <flux:text>{{ $message }}</flux:text>
        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button>Batal</flux:button></flux:modal.close>
            <flux:button type="submit" variant="danger">{{ $label }}</flux:button>
        </div>
    </form>
</flux:modal>
