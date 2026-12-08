@extends('layouts.app')

@section('title', 'Kelola Pengguna')
@section('heading', 'Manajemen Akun Pengguna')

@section('content')
<div class="space-y-6">
    <div class="sk-card p-5">
        <h2 class="text-base font-extrabold text-[#1E2433] mb-1">Tambah Pengguna Baru</h2>
        <p class="text-xs text-[#475569] mb-4">Atur hak akses akun <span class="font-bold text-[#1E2433]">kasir</span>: POS Saja, Admin Toko Saja, atau Keduanya.</p>
        <form method="POST" action="{{ route('users.store') }}" class="grid grid-cols-1 md:grid-cols-5 gap-3 text-sm">
            @csrf
            <input type="hidden" name="role" value="kasir">
            <input type="text" name="name" placeholder="Nama Lengkap *" required class="sk-input px-3 py-2 text-sm">
            <input type="text" name="username" placeholder="Username *" required class="sk-input px-3 py-2 font-mono text-xs">
            <input type="password" name="password" placeholder="Kata Sandi min 6 *" required class="sk-input px-3 py-2 text-sm">
            <select name="access_scope" class="sk-input px-3 py-2 text-sm" title="Hak Akses Kasir">
                <option value="both">Akses: POS + Admin Toko</option>
                <option value="pos">Akses: Kasir (POS) Saja</option>
                <option value="admin">Akses: Admin Toko Saja</option>
            </select>
            <button type="submit" class="sk-btn-primary px-4 py-2 text-sm">Tambah Akun</button>
        </form>
    </div>

    <div class="sk-card overflow-hidden">
        <div class="sk-table-wrap">
            <table class="sk-table">
                <thead class="sk-thead">
                <tr>
                    <th class="py-3 px-4">Nama</th>
                    <th class="py-3 px-4">Username / Email</th>
                    <th class="py-3 px-4">Role &amp; Hak Akses</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4 text-right">Aksi</th>
                </tr>
                </thead>
                <tbody class="sk-tbody">
                @foreach($users as $u)
                    <tr>
                        <td class="py-3.5 px-4 font-bold text-[#1E2433]">{{ $u->name }}</td>
                        <td class="py-3.5 px-4 text-xs text-[#475569]">
                            <div class="font-mono font-bold text-[#1E2433]">{{ $u->username }}</div>
                            <div>{{ $u->email ?? '-' }}</div>
                        </td>
                        <td class="py-3.5 px-4 space-x-1">
                            <span class="px-2.5 py-0.5 text-[11px] uppercase sk-badge-dark">
                                {{ $u->role }}
                            </span>
                            @if($u->isKasir())
                                <span class="sk-badge-slate px-2.5 py-0.5 text-[11px]">
                                    {{ $u->access_scope === 'pos' ? 'POS Saja' : ($u->access_scope === 'admin' ? 'Admin Saja' : 'POS + Admin') }}
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $u->is_active ? 'bg-emerald-100 border border-emerald-300 text-emerald-900' : 'sk-badge-slate' }}">
                                {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-right space-x-1.5">
                            <button type="button" onclick="document.getElementById('edit-user-{{ $u->id }}').classList.toggle('hidden')"
                                    class="sk-btn-ghost px-3 py-1 text-xs">Edit</button>
                            @if($u->id !== auth()->id())
                                <form method="POST" action="{{ route('users.toggle', $u) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="sk-btn-secondary px-3 py-1 text-xs">
                                        {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                    <tr id="edit-user-{{ $u->id }}" class="hidden bg-[#F8FAFC]">
                        <td colspan="5" class="p-4">
                            <form method="POST" action="{{ route('users.update', $u) }}" class="grid grid-cols-1 md:grid-cols-5 gap-3 text-xs">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="role" value="kasir">
                                <input type="text" name="name" value="{{ $u->name }}" required class="sk-input px-2.5 py-1.5 text-xs">
                                <input type="text" name="username" value="{{ $u->username }}" required class="sk-input px-2.5 py-1.5 font-mono text-xs">
                                <input type="password" name="password" placeholder="Kata sandi baru (opsional)" class="sk-input px-2.5 py-1.5 text-xs">
                                <select name="access_scope" class="sk-input px-2.5 py-1.5 text-xs">
                                    <option value="both" @selected(($u->access_scope ?? 'both') === 'both')>POS + Admin Toko</option>
                                    <option value="pos" @selected($u->access_scope === 'pos')>POS Saja</option>
                                    <option value="admin" @selected($u->access_scope === 'admin')>Admin Toko Saja</option>
                                </select>
                                <button type="submit" class="sk-btn-secondary px-3 py-1.5 text-xs">Update</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
