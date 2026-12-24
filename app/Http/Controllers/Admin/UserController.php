<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Kelola akun guru dan siswa (FR-06, FR-07, FR-15).
 */
class UserController extends Controller
{
    /** Daftar akun, bisa dicari menurut nama, email, atau ID dan disaring menurut peran. */
    public function index(Request $request): View
    {
        $search = trim($request->string('cari')->toString());
        $role = in_array($request->query('peran'), [User::ROLE_TEACHER, User::ROLE_STUDENT], true) ? $request->query('peran') : null;

        return view('admin.users.index', [
            'search' => $search,
            'role' => $role,
            'users' => User::query()
                ->whereIn('role', $role === null ? [User::ROLE_TEACHER, User::ROLE_STUDENT] : [$role])
                ->when($search !== '', fn ($query) => $query->whereAny(['name', 'email', 'id'], 'like', "%{$search}%"))
                ->orderBy('role')->orderBy('name')->paginate(25)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        User::create($request->validated());

        return redirect()->route('admin.users.index')->with('success', 'Akun berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        $this->ensureManageable($user);

        return view('admin.users.edit', compact('user'));
    }

    /** Peran tidak bisa diubah; kata sandi hanya diganti bila diisi (D-50, D-52). */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->ensureManageable($user);

        $data = $request->safe()->only(['name', 'email']);

        if ($request->filled('password')) {
            $data['password'] = $request->string('password')->toString();
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'Akun berhasil diperbarui.');
    }

    /** Guru yang masih mengampu kelas ditolak (D-21); berkas kiriman siswa ikut dihapus (FR-15). */
    public function destroy(User $user): RedirectResponse
    {
        $this->ensureManageable($user);

        if ($user->teaches()->exists()) {
            return back()->with('error', 'Guru ini masih mengampu kelas. Ganti guru pengampunya lebih dulu.');
        }

        $files = $user->submissions()->pluck('file_path')->all();
        $user->delete();
        Storage::disk(config('aksara.uploads.disk'))->delete($files);

        return redirect()->route('admin.users.index')->with('success', 'Akun berhasil dihapus.');
    }

    private function ensureManageable(User $user): void
    {
        abort_if($user->isAdmin(), 403);
    }
}
