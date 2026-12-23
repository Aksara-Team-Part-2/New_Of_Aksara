<flux:input name="name" label="Nama" maxlength="70" required :value="old('name', $user?->name)" />
<flux:input name="email" type="email" label="Email" maxlength="80" required :value="old('email', $user?->email)" />
@if ($user === null)
    <flux:select name="role" label="Peran">
        <option value="{{ \App\Models\User::ROLE_STUDENT }}" @selected(old('role') === \App\Models\User::ROLE_STUDENT)>Siswa</option>
        <option value="{{ \App\Models\User::ROLE_TEACHER }}" @selected(old('role') === \App\Models\User::ROLE_TEACHER)>Guru</option>
    </flux:select>
@endif
<flux:input name="password" type="password" viewable
    :label="$user === null ? 'Kata sandi' : 'Kata sandi baru (kosongkan bila tidak diganti)'" />
