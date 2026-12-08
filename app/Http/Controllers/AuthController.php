<?php

namespace App\Http\Controllers;

use App\Models\CashierShift;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectForUser(Auth::user());
        }

        return view('auth.login');
    }

    public function showAdminLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectForUser(Auth::user());
        }

        return view('auth.admin-login');
    }

    public function login(Request $request): RedirectResponse
    {
        return $this->processLogin($request);
    }

    public function adminLogin(Request $request): RedirectResponse
    {
        return $this->processLogin($request, 'admin');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user && $user->isKasir() && $user->hasPosAccess()) {
            $hasOpenShift = CashierShift::where('cashier_id', $user->id)
                ->where('status', 'open')
                ->exists();

            if ($hasOpenShift) {
                return redirect()
                    ->route('shifts.index')
                    ->with('error', 'Shift kasir masih aktif. Anda harus melakukan Tutup Kasir terlebih dahulu sebelum keluar.');
            }
        }

        if ($user) {
            AuditService::log('auth.logout', "User {$user->name} ({$user->username} / {$user->role}) logout", $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function processLogin(Request $request, ?string $forcedRoleHint = null): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'role_hint' => ['nullable', 'in:kasir,distributor,admin'],
        ]);

        $username = trim($credentials['username']);
        $roleHint = $forcedRoleHint ?? ($credentials['role_hint'] ?? null);
        $loginRoute = $forcedRoleHint === 'admin' ? 'admin.login' : 'login';

        $user = User::where('username', $username)->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            if ($roleHint === 'admin') {
                AuditService::log(
                    'auth.admin_login_failed',
                    "Percobaan login admin gagal untuk username '{$username}'",
                    null,
                    null,
                    ['username' => $username, 'reason' => 'invalid_credentials']
                );
            }

            return redirect()->route($loginRoute)->withErrors([
                'username' => 'Username atau kata sandi salah.',
            ])->withInput($request->only('username', 'role_hint'));
        }

        if (! $user->is_active) {
            if ($user->isAdmin() || $roleHint === 'admin') {
                AuditService::log(
                    'auth.admin_login_failed',
                    "Login admin ditolak (akun nonaktif) untuk {$user->username}",
                    $user,
                    null,
                    ['username' => $user->username, 'reason' => 'inactive_account'],
                    $user->id
                );
            }

            return redirect()->route($loginRoute)->withErrors([
                'username' => 'Akun Anda sedang dinonaktifkan. Hubungi Administrator.',
            ])->withInput($request->only('username', 'role_hint'));
        }

        if ($user->isDistributor()) {
            return redirect()->route($loginRoute)->withErrors([
                'username' => 'Akun tidak memiliki akses masuk ke UMKM TJSL.',
            ])->withInput($request->only('username', 'role_hint'));
        }

        if ($roleHint !== null && $user->role !== $roleHint) {
            if ($user->isAdmin() || $roleHint === 'admin') {
                AuditService::log(
                    'auth.admin_login_failed',
                    "Login ditolak (ketidakcocokan peran: pilih {$roleHint}, akun {$user->role}) untuk {$user->username}",
                    $user,
                    null,
                    ['username' => $user->username, 'role_hint' => $roleHint, 'actual_role' => $user->role],
                    $user->id
                );
            }

            $roleLabel = match ($roleHint) {
                'kasir' => 'Kasir',
                'distributor' => 'Distributor',
                'admin' => 'Admin',
                default => ucfirst($roleHint),
            };

            return redirect()->route($loginRoute)->withErrors([
                'username' => "Akun ini bukan akun {$roleLabel}.",
            ])->withInput($request->only('username', 'role_hint'));
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        if ($user->isAdmin()) {
            AuditService::log(
                'auth.admin_login',
                "Admin {$user->name} ({$user->username}) berhasil login",
                $user,
                null,
                ['username' => $user->username, 'role' => 'admin'],
                $user->id
            );
        } else {
            AuditService::log('auth.login', "User {$user->name} ({$user->username} / {$user->role}) login ke sistem", $user);
        }

        $request->session()->flash('login_success', "Selamat datang kembali, {$user->name}.");

        return $this->redirectForUser($user);
    }

    private function redirectForUser(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->isDistributor()) {
            return redirect()->route('distributor.dashboard');
        }

        return $user->hasPosAccess()
            ? redirect()->route('pos.index')
            : redirect()->route('kasir.dashboard');
    }
}
