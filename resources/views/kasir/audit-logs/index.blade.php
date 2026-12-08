@extends('layouts.app')

@section('title', 'Audit Log')
@section('heading', 'Audit Log Sistem (Read-Only)')

@section('content')
<div class="space-y-5">
    <div class="sk-card p-4">
        <form method="GET" action="{{ route('audit-logs.index') }}" class="flex flex-wrap gap-3 items-end text-sm">
            <div>
                <label class="sk-label">Aksi</label>
                <input type="text" name="action" value="{{ $action }}" placeholder="product.updated, po.created..." class="sk-input px-3 py-2 text-sm">
            </div>
            <div>
                <label class="sk-label">Pengguna</label>
                <select name="user_id" class="sk-input px-3 py-2 text-sm">
                    <option value="">Semua</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" @selected((string) $userId === (string) $u->id)>{{ $u->name }} ({{ $u->role }})</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="sk-btn-primary px-4 py-2 text-sm">Filter</button>
        </form>
    </div>

    <div class="sk-card overflow-hidden">
        <div class="sk-table-wrap">
            <table class="sk-table">
                <thead class="sk-thead">
                <tr>
                    <th class="py-3 px-4">Waktu</th>
                    <th class="py-3 px-4">Aktor</th>
                    <th class="py-3 px-4">Aksi</th>
                    <th class="py-3 px-4">Deskripsi</th>
                    <th class="py-3 px-4">Detail Perubahan</th>
                </tr>
                </thead>
                <tbody class="sk-tbody text-xs">
                @forelse($logs as $log)
                    <tr>
                        <td class="py-3 px-4 whitespace-nowrap text-[#475569] sk-num">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                        <td class="py-3 px-4 font-bold text-[#1E2433]">{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td class="py-3 px-4 font-mono font-bold text-[#475569]">{{ $log->action }}</td>
                        <td class="py-3 px-4 text-[#1E2433]">{{ $log->description }}</td>
                        <td class="py-3 px-4 font-mono text-[11px] text-[#475569]">
                            @if($log->old_values)
                                <div>Lama: {{ json_encode($log->old_values) }}</div>
                            @endif
                            @if($log->new_values)
                                <div>Baru: {{ json_encode($log->new_values) }}</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-sm text-[#475569]">Belum ada audit log.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-[#E2E8F0]">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
