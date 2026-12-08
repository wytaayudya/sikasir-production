<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Admin &amp; Laporan - UMKM TJSL | PT POS Indonesia</title>
    @include('partials.design-system')
    <style>
        @keyframes loginFadeSlideUp {
            0% {
                opacity: 0;
                transform: translateY(16px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes cardShake {
            0%, 100% { transform: translateX(0); }
            18% { transform: translateX(-8px); }
            36% { transform: translateX(7px); }
            54% { transform: translateX(-5px); }
            72% { transform: translateX(4px); }
            90% { transform: translateX(-2px); }
        }

        .login-enter {
            animation: loginFadeSlideUp 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        .login-shake {
            animation: cardShake 0.46s cubic-bezier(0.36, 0.07, 0.19, 0.97) both;
        }

        .admin-bg-overlay {
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.92), rgba(30, 41, 59, 0.86));
        }

        .login-input {
            width: 100%;
            border-radius: 0.75rem;
            border: 1px solid #CBD5E1;
            background-color: #F8FAFC;
            color: #1E2433;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
        }

        .login-input::placeholder {
            color: rgba(51, 65, 85, 0.75);
        }

        .login-input:focus {
            outline: none;
            background-color: #FFFFFF;
            border-color: #EA580C;
            box-shadow: 0 0 0 4px rgba(234, 88, 12, 0.16);
        }

        .login-input.is-invalid {
            border-color: #E11D48;
            background-color: #FFF1F2;
        }

        .admin-submit-btn {
            background: linear-gradient(135deg, #1E2433 0%, #334155 100%);
            color: #FFFFFF;
            border: 1px solid #0F172A;
            box-shadow:
                0 6px 16px -3px rgba(15, 23, 42, 0.45),
                inset 0 1px 0 rgba(255, 255, 255, 0.18);
            transition: transform 0.15s ease, box-shadow 0.15s ease, filter 0.15s ease;
        }

        .admin-submit-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            filter: brightness(1.06);
            box-shadow:
                0 10px 22px -4px rgba(234, 88, 12, 0.35),
                inset 0 1px 0 rgba(255, 255, 255, 0.25);
        }

        .admin-submit-btn:disabled {
            opacity: 0.78;
            cursor: not-allowed;
            transform: none;
        }

        @media (prefers-reduced-motion: reduce) {
            .login-enter,
            .login-shake {
                animation: none !important;
            }
            .admin-submit-btn,
            .login-input {
                transition: none !important;
                transform: none !important;
            }
            .animate-spin {
                animation: none !important;
            }
        }
    </style>
</head>
<body class="relative min-h-screen font-sans text-[#1E2433] antialiased bg-[#0F172A] flex flex-col justify-between overflow-x-hidden">

    <!-- Latar Gedung PT POS + Overlay Slate Gelap & Aksen Oranye Tipis -->
    <div class="fixed inset-0 z-0 pointer-events-none" aria-hidden="true">
        <img src="{{ asset('images/pt-pos-bg.jpg') }}" alt=""
             class="w-full h-full object-cover object-center scale-105 opacity-70">
        <div class="absolute inset-0 admin-bg-overlay"></div>
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_85%_18%,rgba(234,88,12,0.22),transparent_48%)]"></div>
        <div class="absolute inset-0 backdrop-blur-[2px]"></div>
    </div>

    <main class="relative z-10 flex-1 flex items-center justify-center px-4 py-6 sm:px-6 lg:px-8">
        <div class="w-full max-w-5xl grid grid-cols-1 md:grid-cols-12 gap-6 lg:gap-10 items-center login-enter">

            <!-- PANEL KIRI: Branding Admin Netral/Gelap -->
            <section class="md:col-span-6 text-white space-y-5 md:pr-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-[#1E2433] text-[#F97316] font-extrabold text-lg flex items-center justify-center shadow-lg border border-orange-500/40">
                        UT
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">UMKM TJSL</span>
                            <span class="px-2 py-0.5 rounded-full bg-orange-500/20 border border-orange-400/40 text-[10px] font-bold uppercase tracking-wider text-orange-200">
                                Admin
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-300 font-medium mt-0.5">
                            Portal Admin &amp; Laporan · PT POS Indonesia
                        </p>
                    </div>
                </div>

                <div class="hidden md:block space-y-4">
                    <h1 class="text-3xl font-extrabold leading-tight tracking-tight text-white">
                        Portal Admin &amp; Laporan
                    </h1>
                    <p class="text-sm text-slate-300 leading-relaxed">
                        Akses khusus pengelola laporan untuk memantau ringkasan omzet harian, transaksi, stok menipis, dan rekam audit log sistem UMKM TJSL.
                    </p>
                    <div class="rounded-2xl bg-white/[0.06] border border-white/10 p-4 text-xs text-slate-300 space-y-1.5">
                        <div class="font-bold text-orange-300 uppercase tracking-wider text-[11px]">Keamanan Akses</div>
                        <p>Setiap percobaan masuk (berhasil maupun gagal) pada portal ini tercatat otomatis ke dalam Audit Log.</p>
                    </div>
                </div>
            </section>

            <!-- PANEL KANAN: Kartu Form Login Admin -->
            <section class="md:col-span-6">
                <div id="adminLoginCard"
                     class="bg-white/[0.96] backdrop-blur-xl rounded-2xl shadow-2xl border border-white/80 p-6 sm:p-8 relative overflow-hidden {{ $errors->any() ? 'login-shake' : '' }}">
                    <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-[#1E2433] via-[#475569] to-[#EA580C]"></div>

                    <div class="mb-5 pt-1">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-300 text-[11px] font-bold text-[#1E2433] mb-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#EA580C]"></span>
                            Akses Pengelola Laporan
                        </span>
                        <h2 class="text-xl sm:text-2xl font-extrabold text-[#1E2433] tracking-tight">
                            Portal Admin &amp; Laporan
                        </h2>
                        <p class="text-xs sm:text-sm text-[#334155] font-medium mt-1">
                            Masuk menggunakan kredensial akun Admin terdaftar.
                        </p>
                    </div>

                    @if($errors->any())
                        <div role="alert" class="mb-4 rounded-xl bg-rose-50 border border-rose-300 px-3.5 py-2.5 text-xs font-semibold text-rose-800 flex items-center gap-2">
                            <svg class="w-4 h-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                            </svg>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.login.attempt') }}" class="space-y-4" id="adminLoginForm" novalidate>
                        @csrf
                        <input type="hidden" name="role_hint" value="admin">

                        <div>
                            <label for="username" class="block text-xs font-bold text-[#1E2433] mb-1.5">Username</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#334155]">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                                    </svg>
                                </span>
                                <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus autocomplete="username"
                                       placeholder="Masukkan username admin"
                                       class="login-input pl-10 pr-3.5 py-2.5 text-sm @error('username') is-invalid @enderror">
                            </div>
                            @error('username')
                                <p class="mt-1.5 text-xs font-semibold text-rose-700">{{ $message }}</p>
                            @enderror
                            <p id="usernameClientError" class="hidden mt-1.5 text-xs font-semibold text-rose-700"></p>
                        </div>

                        <div>
                            <label for="passwordInput" class="block text-xs font-bold text-[#1E2433] mb-1.5">Kata Sandi</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#334155]">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                                    </svg>
                                </span>
                                <input id="passwordInput" type="password" name="password" required autocomplete="current-password"
                                       placeholder="Masukkan kata sandi"
                                       class="login-input pl-10 pr-10 py-2.5 text-sm @error('password') is-invalid @enderror">
                                <button type="button" id="togglePasswordBtn" aria-label="Tampilkan kata sandi" aria-pressed="false"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-[#334155] hover:text-[#1E2433] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#EA580C] rounded-r-xl">
                                    <svg id="eyeOpenIcon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <svg id="eyeClosedIcon" class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                    </svg>
                                </button>
                            </div>

                            <div id="capsLockWarning" role="status" class="hidden mt-1.5 inline-flex items-center gap-1.5 rounded-lg bg-amber-50 border border-amber-300 px-2.5 py-1 text-[11px] font-bold text-amber-900">
                                <span>Caps Lock aktif — periksa huruf besar/kecil.</span>
                            </div>

                            @error('password')
                                <p class="mt-1.5 text-xs font-semibold text-rose-700">{{ $message }}</p>
                            @enderror
                            <p id="passwordClientError" class="hidden mt-1.5 text-xs font-semibold text-rose-700"></p>
                        </div>

                        <div class="flex items-center justify-between pt-0.5">
                            <label for="remember" class="inline-flex items-center gap-2 text-xs font-bold text-[#334155] cursor-pointer">
                                <input id="remember" type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}
                                       class="w-4 h-4 rounded border-[#94A3B8] text-[#EA580C] focus:ring-[#EA580C]">
                                Ingat saya
                            </label>
                        </div>

                        <button type="submit" id="adminSubmitBtn"
                                class="admin-submit-btn w-full py-2.5 px-4 rounded-xl font-bold text-sm flex items-center justify-center gap-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-[#EA580C]">
                            <svg id="adminSpinner" class="hidden w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span id="adminBtnText">Masuk sebagai Admin</span>
                        </button>
                    </form>

                    @if(app()->environment('local'))
                        <div class="mt-5 pt-4 border-t border-[#CBD5E1]">
                            <div class="text-[11px] font-bold text-[#334155] mb-2">Isi Cepat Akun Admin (Local):</div>
                            <button type="button" id="autofillAdminBtn"
                                    class="w-full px-3 py-2 rounded-xl border border-[#CBD5E1] bg-[#F8FAFC] hover:bg-slate-100 hover:border-[#1E2433] text-xs font-bold text-[#1E2433] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#EA580C]">
                                Isi otomatis Admin
                            </button>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </main>

    <footer class="relative z-10 py-3 px-4 text-center text-xs font-medium text-slate-300 flex flex-wrap items-center justify-center gap-x-2 gap-y-1">
        <span>© 2026 PT POS Indonesia · UMKM TJSL v1.0</span>
        <span aria-hidden="true">·</span>
        <a href="{{ route('login') }}"
           class="text-orange-300 hover:text-white underline decoration-white/30 hover:decoration-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-white rounded px-1">
            ← Login Kasir
        </a>
    </footer>

<script>
(function () {
    const form = document.getElementById('adminLoginForm');
    const usernameInput = document.getElementById('username');
    const passwordInput = document.getElementById('passwordInput');
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const eyeOpen = document.getElementById('eyeOpenIcon');
    const eyeClosed = document.getElementById('eyeClosedIcon');
    const capsWarning = document.getElementById('capsLockWarning');
    const submitBtn = document.getElementById('adminSubmitBtn');
    const spinner = document.getElementById('adminSpinner');
    const btnText = document.getElementById('adminBtnText');
    const usernameErr = document.getElementById('usernameClientError');
    const passwordErr = document.getElementById('passwordClientError');

    toggleBtn?.addEventListener('click', function () {
        const isPassword = passwordInput.type === 'password';
        passwordInput.type = isPassword ? 'text' : 'password';
        toggleBtn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
        eyeOpen?.classList.toggle('hidden', isPassword);
        eyeClosed?.classList.toggle('hidden', !isPassword);
    });

    function checkCapsLock(e) {
        if (!capsWarning || typeof e.getModifierState !== 'function') return;
        capsWarning.classList.toggle('hidden', !e.getModifierState('CapsLock'));
    }
    passwordInput?.addEventListener('keydown', checkCapsLock);
    passwordInput?.addEventListener('keyup', checkCapsLock);
    passwordInput?.addEventListener('blur', () => capsWarning?.classList.add('hidden'));

    document.getElementById('autofillAdminBtn')?.addEventListener('click', function () {
        if (usernameInput) usernameInput.value = 'admin_laporan';
        if (passwordInput) passwordInput.value = 'Admin@2026';
        clearFieldError(usernameInput, usernameErr);
        clearFieldError(passwordInput, passwordErr);
        usernameInput?.focus();
    });

    function setFieldError(input, errEl, msg) {
        if (!input || !errEl) return;
        input.classList.add('is-invalid');
        errEl.textContent = msg;
        errEl.classList.remove('hidden');
    }

    function clearFieldError(input, errEl) {
        if (!input || !errEl) return;
        input.classList.remove('is-invalid');
        errEl.textContent = '';
        errEl.classList.add('hidden');
    }

    usernameInput?.addEventListener('input', () => clearFieldError(usernameInput, usernameErr));
    passwordInput?.addEventListener('input', () => clearFieldError(passwordInput, passwordErr));

    form?.addEventListener('submit', function (e) {
        let valid = true;

        if (!usernameInput || usernameInput.value.trim() === '') {
            setFieldError(usernameInput, usernameErr, 'Username wajib diisi.');
            valid = false;
        }
        if (!passwordInput || passwordInput.value.trim() === '') {
            setFieldError(passwordInput, passwordErr, 'Kata sandi wajib diisi.');
            valid = false;
        }

        if (!valid) {
            e.preventDefault();
            const card = document.getElementById('adminLoginCard');
            card?.classList.remove('login-shake');
            void card?.offsetWidth;
            card?.classList.add('login-shake');
            return;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            spinner?.classList.remove('hidden');
            if (btnText) btnText.textContent = 'Memproses...';
        }
    });
})();
</script>
</body>
</html>
