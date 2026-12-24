@props(['title', 'route', 'columns', 'id' => 'impor'])

@php($messages = $errors->getBag($route)->get('file'))

{{-- Unduh template lalu unggah CSV. Templatenya ada di route bernama $route.template. --}}
<section id="{{ $id }}" {{ $attributes }}>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="bagian-judul">{{ $title }}</h2>
        @isset($unduh)
            {{ $unduh }}
        @else
            <a href="{{ route($route.'.template') }}" data-unduh class="inline-flex items-center gap-2 font-semibold underline underline-offset-4"><x-icon name="download" /> Unduh template</a>
        @endisset
    </div>

    <form method="POST" action="{{ route($route) }}" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-end gap-3">
        @csrf
        <div class="min-w-0 flex-1 basis-64">
            {{-- Tanpa prop label, supaya Flux tidak menampilkan kesalahan pertama dua kali. --}}
            <flux:field>
                <flux:label>Berkas CSV</flux:label>
                <flux:input type="file" name="file" accept=".csv,text/csv" required />
            </flux:field>
        </div>
        <flux:button type="submit" variant="primary">Unggah</flux:button>
    </form>

    @if ($messages !== [])
        <div class="mt-4 text-sm text-red-600" role="alert">
            <p class="font-semibold">Belum ada yang disimpan. Perbaiki ini di berkasnya, lalu unggah lagi:</p>
            <ul class="mt-1 list-disc ps-5">
                @foreach (array_slice($messages, 0, 10) as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
            @if (count($messages) > 10)
                <p class="mt-1">Dan {{ count($messages) - 10 }} masalah lain.</p>
            @endif
        </div>
    @endif

    <details class="mt-4 text-sm">
        <summary class="w-fit font-semibold">Cara mengisi</summary>
        <dl class="mt-2 grid gap-x-4 gap-y-1 sm:grid-cols-[6rem_1fr]">
            @foreach ($columns as $column => $help)
                <dt class="font-semibold">{{ $column }}</dt>
                <dd class="text-zinc-600 dark:text-zinc-300">{{ $help }}</dd>
            @endforeach
        </dl>
        {{ $slot }}
    </details>
</section>
