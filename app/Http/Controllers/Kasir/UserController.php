<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Distributor;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::where('role', '!=', 'distributor')
            ->orderBy('role')
            ->orderBy('name')
            ->get();
        $distributors = collect();

        return view('kasir.users.index', compact('users', 'distributors'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:64', 'alpha_dash', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['nullable', Rule::in(['kasir'])],
            'access_scope' => ['nullable', Rule::in(['both', 'pos', 'admin'])],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => trim($validated['username']),
            'email' => $validated['email'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => 'kasir',
            'access_scope' => $validated['access_scope'] ?? 'both',
            'distributor_id' => null,
            'is_active' => true,
        ]);

        AuditService::log(
            'user.created',
            "Menambahkan akun {$user->name} ({$user->username} / {$user->role} / {$user->access_scope})",
            $user,
            null,
            ['username' => $user->username, 'role' => $user->role, 'access_scope' => $user->access_scope]
        );

        return back()->with('success', "Pengguna {$user->name} ({$user->username}) berhasil ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:64', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['nullable', Rule::in(['kasir'])],
            'access_scope' => ['nullable', Rule::in(['both', 'pos', 'admin'])],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $old = $user->only(['name', 'username', 'email', 'role', 'access_scope', 'distributor_id']);
        $data = [
            'name' => $validated['name'],
            'username' => trim($validated['username']),
            'email' => $validated['email'] ?? null,
            'role' => 'kasir',
            'access_scope' => $validated['access_scope'] ?? ($user->access_scope ?? 'both'),
            'distributor_id' => null,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        AuditService::log(
            'user.updated',
            "Memperbarui akun {$user->name}",
            $user,
            $old,
            $user->only(['name', 'username', 'email', 'role', 'access_scope', 'distributor_id'])
        );

        return back()->with('success', "Pengguna {$user->name} berhasil diperbarui.");
    }

    public function toggleActive(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $old = $user->is_active;
        $user->update(['is_active' => ! $old]);

        AuditService::log(
            'user.status_changed',
            ($user->is_active ? 'Mengaktifkan' : 'Menonaktifkan')." akun {$user->name}",
            $user,
            ['is_active' => $old],
            ['is_active' => $user->is_active]
        );

        return back()->with('success', "Status akun {$user->name} diperbarui.");
    }
}
