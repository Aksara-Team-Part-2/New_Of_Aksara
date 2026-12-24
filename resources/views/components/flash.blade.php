{{-- Pesan sukses atau gagal dari redirect()->with('success' / 'error', ...) --}}
@if (session('success'))
    <div {{ $attributes->class('rounded-lg border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-700 dark:bg-green-950 dark:text-green-200') }}>
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div {{ $attributes->class('rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-700 dark:bg-red-950 dark:text-red-200') }}>
        {{ session('error') }}
    </div>
@endif
