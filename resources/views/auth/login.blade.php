<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - UMKM TJSL | PT POS Indonesia</title>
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

        .login-bg-overlay {
            background: linear-gradient(135deg, rgba(234, 88, 12, 0.85), rgba(17, 24, 39, 0.85));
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
            color: rgba(71, 85, 105, 0.72);
        }

        .login-input:focus {
            outline: none;
            background-color: #FFFFFF;
            border-color: #EA580C;
            box-shadow: 0 0 0 4px rgba(234, 88, 12, 0.18);
        }

        .login-input.is-invalid {
            border-color: #E11D48;
            background-color: #FFF1F2;
        }

        .login-submit-btn {
            background: linear-gradient(135deg, #EA580C 0%, #C2410C 100%);
            color: #FFFFFF;
            border: 1px solid #9A3412;
            box-shadow:
                0 6px 16px -3px rgba(234, 88, 12, 0.48),
                inset 0 1px 0 rgba(255, 255, 255, 0.28);
            transition: transform 0.15s ease, box-shadow 0.15s ease, filter 0.15s ease;
        }

        .login-submit-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            filter: brightness(1.05);
            box-shadow:
                0 10px 22px -4px rgba(234, 88, 12, 0.56),
                inset 0 1px 0 rgba(255, 255, 255, 0.35);
        }

        .login-submit-btn:active:not(:disabled) {
            transform: translateY(0);
        }

        .login-submit-btn:disabled {
            opacity: 0.78;
            cursor: not-allowed;
            transform: none;
        }

        @media (prefers-reduced-motion: reduce) {
            .login-enter,
            .login-shake {
                animation: none !important;
            }
            .login-submit-btn,
            .login-input,
            .role-pill-btn {
                transition: none !important;
                transform: none !important;
            }
            .animate-spin {
                animation: none !important;
            }
        }
    </style>
</head>
<body class="relative min-h-screen font-sans text-[#1E2433] antialiased bg-[#111827] flex flex-col justify-between overflow-x-hidden">

    <!-- Latar Gedung PT POS Indonesia + Overlay Gradien Oranye ke Gelap -->
    <div class="fixed inset-0 z-0 pointer-events-none" aria-hidden="true">
        <img src="{{ asset('images/pt-pos-bg.jpg') }}" alt=""
             class="w-full h-full object-cover object-center scale-105">
        <div class="absolute inset-0 login-bg-overlay"></div>
        <div class="absolute inset-0 backdrop-blur-[2px]"></div>
    </div>

    <!-- Konten Utama Split Screen -->
    <main class="relative z-10 flex-1 flex items-center justify-center px-4 py-6 sm:px-6 lg:px-8">
        <div class="w-full max-w-5xl grid grid-cols-1 md:grid-cols-12 gap-6 lg:gap-10 items-center login-enter">

            <!-- PANEL KIRI: Branding (Ringkas di Mobile <768px, Lengkap di Desktop) -->
            <section class="md:col-span-6 text-white space-y-5 md:pr-4">
                <!-- Header Brand (Selalu Tampil di Mobile & Desktop) -->
                <div class="flex items-center justify-between md:justify-start gap-3">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-white text-[#EA580C] font-extrabold text-lg flex items-center justify-center shadow-lg border border-orange-200">
                            UT
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">UMKM TJSL</span>
                                <span class="px-2 py-0.5 rounded-full bg-white/15 border border-white/25 text-[10px] font-bold uppercase tracking-wider text-orange-100">
                                    PT POS Indonesia
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-orange-100 font-medium mt-0.5">
                                Kelola kasir &amp; operasional UMKM lebih cepat
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Konten Lengkap Branding (Khusus Desktop >=768px) -->
                <div class="hidden md:block space-y-5">
                    <h1 class="text-3xl lg:text-[2.15rem] font-extrabold leading-tight tracking-tight text-white">
                        Satu Portal Terpadu untuk Operasional Toko UMKM TJSL
                    </h1>

                    <!-- 3 Poin Keunggulan dengan Ikon -->
                    <ul class="space-y-3.5 text-sm">
                        <li class="flex items-start gap-3.5">
                            <span class="shrink-0 w-9 h-9 rounded-xl bg-white/15 border border-white/25 text-orange-200 flex items-center justify-center shadow-sm">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 14.625h2.25m3.375 0h.008v.008h-.008v-.008zm-3.375 3.375h2.25m3.375 0h.008v.008h-.008v-.008zm-3.375-1.688h5.625"/>
                                </svg>
                            </span>
                            <div>
                                <div class="font-bold text-white">Transaksi cepat &amp; akurat</div>
                                <div class="text-xs text-slate-200 mt-0.5">Scan barcode instan, pembayaran Tunai &amp; QRIS, serta hitung kembalian otomatis.</div>
                            </div>
                        </li>

                        <li class="flex items-start gap-3.5">
                            <span class="shrink-0 w-9 h-9 rounded-xl bg-white/15 border border-white/25 text-orange-200 flex items-center justify-center shadow-sm">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/>
                                </svg>
                            </span>
                            <div>
                                <div class="font-bold text-white">Pantau stok produk real-time</div>
                                <div class="text-xs text-slate-200 mt-0.5">Kelola katalog barang, stok opname harian, dan peringatan stok menipis dalam satu layar.</div>
                            </div>
                        </li>

                        <li class="flex items-start gap-3.5">
                            <span class="shrink-0 w-9 h-9 rounded-xl bg-white/15 border border-white/25 text-orange-200 flex items-center justify-center shadow-sm">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/>
                                </svg>
                            </span>
                            <div>
                                <div class="font-bold text-white">Laporan harian otomatis</div>
                                <div class="text-xs text-slate-200 mt-0.5">Rekap omzet, mutasi stok, tutup kasir, dan audit log tercatat rapi setiap hari.</div>
                            </div>
                        </li>
                    </ul>

                    <!-- Ilustrasi SVG Sederhana: Kasir, Inventori & Laporan -->
                    <div class="pt-2">
                        <div class="rounded-2xl bg-white/10 border border-white/15 backdrop-blur-sm p-4 flex items-center justify-between gap-4">
                            <svg class="w-full max-w-[260px] h-20 text-white" viewBox="0 0 300 90" fill="none" aria-hidden="true">
                                <line x1="8" y1="78" x2="292" y2="78" stroke="rgba(255,255,255,0.3)" stroke-width="2" stroke-linecap="round" stroke-dasharray="6 6"/>
                                <!-- Mesin Kasir / POS -->
                                <rect x="16" y="34" width="46" height="34" rx="5" fill="rgba(255,255,255,0.16)" stroke="#FED7AA" stroke-width="1.8"/>
                                <rect x="22" y="40" width="34" height="14" rx="2" fill="rgba(234,88,12,0.55)"/>
                                <rect x="12" y="68" width="54" height="8" rx="3" fill="rgba(255,255,255,0.28)"/>
                                <!-- Panah Alur -->
                                <path d="M80 52H112M106 46L113 52L106 58" stroke="#FDBA74" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <!-- Gudang / Stok -->
                                <rect x="126" y="30" width="46" height="44" rx="6" fill="rgba(245,158,11,0.32)" stroke="#FDE68A" stroke-width="1.8"/>
                                <path d="M142 30V45L149 41L156 45V30" fill="rgba(255,255,255,0.35)"/>
                                <!-- Panah Alur -->
                                <path d="M186 52H216M210 46L217 52L210 58" stroke="#FDBA74" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <!-- Laporan Harian -->
                                <rect x="230" y="26" width="50" height="48" rx="6" fill="rgba(234,88,12,0.55)" stroke="#FED7AA" stroke-width="1.8"/>
                                <rect x="239" y="54" width="7" height="12" rx="1.5" fill="#FDE68A"/>
                                <rect x="251" y="45" width="7" height="21" rx="1.5" fill="#FFFFFF"/>
                                <rect x="263" y="37" width="7" height="29" rx="1.5" fill="#FDBA74"/>
                            </svg>
                            <div class="text-right shrink-0">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-orange-200">Terintegrasi</div>
                                <div class="text-xs font-semibold text-white mt-0.5">POS ↔ Stok ↔ Laporan</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- PANEL KANAN: Kartu Form Login Glassmorphism -->
            <section class="md:col-span-6">
                <div id="loginCard"
                     class="bg-white/[0.96] backdrop-blur-xl rounded-2xl shadow-2xl border border-white/80 p-6 sm:p-8 relative overflow-hidden {{ $errors->any() ? 'login-shake' : '' }}">
                    <div id="cardAccentBar" class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-[#EA580C] via-[#F97316] to-[#F59E0B] transition-colors"></div>

                    <!-- Sapaan -->
                    <div class="mb-5 pt-1">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-orange-50 border border-orange-200 text-[11px] font-bold text-[#9A3412] mb-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#EA580C]"></span>
                            Portal Kasir UMKM TJSL
                        </span>
                        <h2 id="loginHeading" class="text-xl sm:text-2xl font-extrabold text-[#1E2433] tracking-tight">
                            Selamat datang kembali
                        </h2>
                        <p id="roleGreetingText" class="text-xs sm:text-sm text-[#334155] font-medium mt-1">
                            Masuk ke meja kasir POS &amp; kendali operasional toko UMKM TJSL.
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

                    <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4" id="loginForm" novalidate>
                        @csrf
                        <input type="hidden" name="role_hint" id="roleHintInput" value="kasir">

                        <!-- Username -->
                        <div>
                            <label for="username" class="block text-xs font-bold text-[#1E2433] mb-1.5">Username</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#334155]">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                                    </svg>
                                </span>
                                <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus autocomplete="username"
                                       placeholder="Masukkan username akun Anda"
                                       aria-describedby="usernameClientError @error('username') usernameServerError @enderror"
                                       class="login-input pl-10 pr-3.5 py-2.5 text-sm @error('username') is-invalid @enderror">
                            </div>
                            @error('username')
                                <p id="usernameServerError" class="mt-1.5 text-xs font-semibold text-rose-700">{{ $message }}</p>
                            @enderror
                            <p id="usernameClientError" class="hidden mt-1.5 text-xs font-semibold text-rose-700"></p>
                        </div>

                        <!-- Kata Sandi -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="passwordInput" class="block text-xs font-bold text-[#1E2433]">Kata Sandi</label>
                                <button type="button" id="forgotPasswordBtn"
                                        class="text-xs font-bold text-[#9A3412] hover:text-[#EA580C] hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-[#EA580C] rounded">
                                    Lupa kata sandi?
                                </button>
                            </div>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#334155]">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                                    </svg>
                                </span>
                                <input id="passwordInput" type="password" name="password" required autocomplete="current-password"
                                       placeholder="Masukkan kata sandi"
                                       aria-describedby="capsLockWarning passwordClientError @error('password') passwordServerError @enderror"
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

                            <!-- Peringatan Caps Lock -->
                            <div id="capsLockWarning" role="status" class="hidden mt-1.5 inline-flex items-center gap-1.5 rounded-lg bg-amber-50 border border-amber-300 px-2.5 py-1 text-[11px] font-bold text-amber-900">
                                <svg class="w-3.5 h-3.5 text-amber-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                                </svg>
                                <span>Caps Lock aktif — periksa huruf besar/kecil.</span>
                            </div>

                            @error('password')
                                <p id="passwordServerError" class="mt-1.5 text-xs font-semibold text-rose-700">{{ $message }}</p>
                            @enderror
                            <p id="passwordClientError" class="hidden mt-1.5 text-xs font-semibold text-rose-700"></p>
                        </div>

                        <!-- Ingat Saya -->
                        <div class="flex items-center justify-between pt-0.5">
                            <label for="remember" class="inline-flex items-center gap-2 text-xs font-bold text-[#334155] cursor-pointer">
                                <input id="remember" type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}
                                       class="w-4 h-4 rounded border-[#94A3B8] text-[#EA580C] focus:ring-[#EA580C]">
                                Ingat saya
                            </label>
                        </div>

                        <!-- Tombol Masuk + State Loading -->
                        <button type="submit" id="loginSubmitBtn"
                                class="login-submit-btn w-full py-2.5 px-4 rounded-xl font-bold text-sm flex items-center justify-center gap-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-[#EA580C]">
                            <svg id="loginSpinner" class="hidden w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span id="loginBtnText">Masuk</span>
                        </button>
                    </form>

                    <!-- Placeholder Info Lupa Kata Sandi (Aman, Tanpa Error 404) -->
                    <div id="forgotPasswordPanel" class="hidden mt-4 rounded-xl bg-orange-50 border border-orange-200 px-3.5 py-2.5 text-xs text-[#1E2433]">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="font-bold">Butuh reset kata sandi?</span>
                                <p class="text-[#475569] mt-0.5">Silakan hubungi Admin Toko untuk memperbarui kata sandi akun Anda melalui menu Pengguna.</p>
                            </div>
                            <button type="button" id="closeForgotPanelBtn" aria-label="Tutup informasi lupa kata sandi"
                                    class="text-[#475569] hover:text-[#1E2433] font-bold px-1">✕</button>
                        </div>
                    </div>

                    @if(app()->environment('local'))
                        <!-- Tombol Seeder Khusus Environment Local -->
                        <div class="mt-5 pt-4 border-t border-[#CBD5E1]">
                            <div class="text-[11px] font-bold text-[#334155] mb-2">Isi Cepat Akun Demo (Local):</div>
                            <button type="button" id="autofillKasirBtn"
                                    class="w-full px-3 py-2 rounded-xl border border-[#CBD5E1] bg-[#F8FAFC] hover:bg-orange-50 hover:border-[#EA580C] text-xs font-bold text-[#1E2433] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#EA580C]">
                                Isi otomatis Kasir
                            </button>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </main>

    <!-- Footer Resmi + Link Halus Login Admin -->
    <footer class="relative z-10 py-3 px-4 text-center text-xs font-medium text-white/90 flex flex-wrap items-center justify-center gap-x-2 gap-y-1">
        <span>© 2026 PT POS Indonesia · UMKM TJSL v1.0</span>
        <span aria-hidden="true">·</span>
        <a href="{{ route('admin.login') }}"
           class="text-orange-200 hover:text-white underline decoration-white/40 hover:decoration-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-white rounded px-1">
            Masuk sebagai Admin
        </a>
    </footer>

<script>
(function () {
    const form = document.getElementById('loginForm');
    const usernameInput = document.getElementById('username');
    const passwordInput = document.getElementById('passwordInput');
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const eyeOpen = document.getElementById('eyeOpenIcon');
    const eyeClosed = document.getElementById('eyeClosedIcon');
    const capsWarning = document.getElementById('capsLockWarning');
    const submitBtn = document.getElementById('loginSubmitBtn');
    const spinner = document.getElementById('loginSpinner');
    const btnText = document.getElementById('loginBtnText');
    const usernameErr = document.getElementById('usernameClientError');
    const passwordErr = document.getElementById('passwordClientError');

    // 1. Toggle show / hide kata sandi
    toggleBtn?.addEventListener('click', function () {
        const isPassword = passwordInput.type === 'password';
        passwordInput.type = isPassword ? 'text' : 'password';
        toggleBtn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
        toggleBtn.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        eyeOpen?.classList.toggle('hidden', isPassword);
        eyeClosed?.classList.toggle('hidden', !isPassword);
    });

    // 2. Deteksi Caps Lock
    function checkCapsLock(e) {
        if (!capsWarning || typeof e.getModifierState !== 'function') return;
        const capsOn = e.getModifierState('CapsLock');
        capsWarning.classList.toggle('hidden', !capsOn);
    }
    passwordInput?.addEventListener('keydown', checkCapsLock);
    passwordInput?.addEventListener('keyup', checkCapsLock);
    passwordInput?.addEventListener('blur', function () {
        capsWarning?.classList.add('hidden');
    });

    // 3. Placeholder Lupa Kata Sandi
    const forgotBtn = document.getElementById('forgotPasswordBtn');
    const forgotPanel = document.getElementById('forgotPasswordPanel');
    const closeForgotBtn = document.getElementById('closeForgotPanelBtn');

    forgotBtn?.addEventListener('click', function () {
        forgotPanel?.classList.toggle('hidden');
    });
    closeForgotBtn?.addEventListener('click', function () {
        forgotPanel?.classList.add('hidden');
    });

    // 4. Tombol Isi Otomatis Seeder (hanya dirender pada environment local)
    document.getElementById('autofillKasirBtn')?.addEventListener('click', function () {
        if (usernameInput) usernameInput.value = 'kasir_admin';
        if (passwordInput) passwordInput.value = 'Kasir@2026';
        clearFieldError(usernameInput, usernameErr);
        clearFieldError(passwordInput, passwordErr);
        usernameInput?.focus();
    });

    // 5. Validasi client-side berbahasa Indonesia + loading state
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
            const card = document.getElementById('loginCard');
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
