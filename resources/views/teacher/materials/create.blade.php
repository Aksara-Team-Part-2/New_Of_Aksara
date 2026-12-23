<x-layouts::app :title="'Unggah materi'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Unggah materi</flux:heading>
                <flux:text>{{ $schoolClass->name }}</flux:text>
            </div>
            
        </div>

        <x-flash />

        <form method="POST" action="{{ route('teacher.classes.materials.store', $schoolClass) }}" enctype="multipart/form-data" class="flex max-w-xl flex-col gap-4">
            @csrf
            @include('teacher.materials.form', ['material' => null])
            <flux:input type="file" name="file" label="Berkas (PDF, DOC, DOCX, PPT, PPTX; maks. {{ config('aksara.uploads.material.max_kb') / 1024 }} MB)" required />
            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
                <flux:button :href="route('teacher.classes.materials.index', $schoolClass)">Batal</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
