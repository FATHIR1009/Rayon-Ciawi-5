<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login - Rayon Ciawi 5</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --navy: #1E2B49;
            --navy-soft: #304970;
            --navy-muted: #455B8A;
            --orange: #E8863A;
            --orange-dark: #d9772e;
            --surface: #F1F4F8;
            --border: #E2E8F0;
            --muted: #6B7C96;
            --danger: #B91C1C;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--surface);
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
            color: var(--navy);
            overflow: hidden;
            padding: 24px;
            position: relative;
        }

        .circle {
            position: fixed;
            width: 240px;
            height: 240px;
            border-radius: 50%;
            opacity: 0.3;
            pointer-events: none;
        }

        .circle-top {
            top: -40px;
            left: -40px;
            background: var(--navy-soft);
        }

        .circle-bottom {
            right: -100px;
            bottom: -100px;
            background: var(--navy-muted);
        }

        .auth-shell {
            width: 460px;
            max-width: 100%;
            position: relative;
            z-index: 1;
        }

        .alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: var(--danger);
            color: #fff;
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 16px;
            font-size: 12px;
            line-height: 1.5;
            box-shadow: 0 8px 18px rgba(185, 28, 28, 0.18);
        }

        .alert svg { flex: 0 0 auto; margin-top: 1px; }

        .alert strong { display: block; font-weight: 700; }

        .card {
            background: #fff;
            border-radius: 24px;
            padding: 40px 48px 44px;
            box-shadow: 0 16px 48px rgba(48, 73, 112, 0.10);
        }

        .card-title {
            margin: 0;
            text-align: center;
            font-size: 23px;
            font-weight: 800;
            letter-spacing: -0.01em;
            color: var(--navy);
        }

        .card-subtitle {
            margin: 8px 0 26px;
            text-align: center;
            font-size: 12px;
            color: var(--muted);
        }

        .tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px;
            padding: 4px;
            margin-bottom: 24px;
            background: var(--surface);
            border-radius: 10px;
        }

        .tab {
            height: 38px;
            border: 0;
            border-radius: 7px;
            background: transparent;
            color: var(--muted);
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
        }

        .tab:hover { color: var(--navy); }

        .tab.is-active {
            background: #fff;
            color: var(--navy);
            box-shadow: 0 2px 8px rgba(48, 73, 112, 0.12);
        }

        .field { margin-bottom: 20px; }

        .field label {
            display: block;
            margin-bottom: 7px;
            font-size: 12px;
            font-weight: 700;
            color: var(--navy);
        }

        .input-wrap { position: relative; }

        .field input {
            width: 100%;
            height: 45px;
            border: 1px solid var(--border);
            border-radius: 9.5px;
            background: var(--surface);
            padding: 0 16px;
            font-family: inherit;
            font-size: 13px;
            color: var(--navy);
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .field input::placeholder { color: var(--muted); }

        .field input:focus {
            border-color: var(--orange);
            box-shadow: 0 0 0 3px rgba(232, 134, 58, 0.15);
        }

        .field.has-error input {
            border: 2px solid var(--danger);
            padding-left: 15px;
        }

        .field input[type="password"] { padding-right: 46px; }

        .toggle-password {
            position: absolute;
            top: 50%;
            right: 14px;
            transform: translateY(-50%);
            display: flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
            padding: 0;
            border: 0;
            background: transparent;
            color: var(--muted);
            cursor: pointer;
        }

        .toggle-password:hover { color: var(--navy); }

        .field-error {
            margin: 6px 0 0;
            font-size: 11px;
            font-weight: 600;
            color: var(--danger);
        }

        .hint {
            margin: 0 0 18px;
            padding: 10px 14px;
            border-radius: 8px;
            background: rgba(232, 134, 58, 0.08);
            border: 1px solid rgba(232, 134, 58, 0.25);
            font-size: 11px;
            line-height: 1.5;
            color: var(--navy-soft);
        }

        .submit {
            width: 100%;
            height: 42px;
            margin-top: 8px;
            border: 0;
            border-radius: 8px;
            background: var(--orange);
            color: #fff;
            font-family: inherit;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            cursor: pointer;
            transition: background 0.15s ease, transform 0.15s ease;
        }

        .submit:hover { background: var(--orange-dark); }
        .submit:active { transform: translateY(1px); }

        .back-link {
            display: block;
            margin-top: 22px;
            text-align: center;
            font-size: 12px;
            color: var(--muted);
            text-decoration: none;
        }

        .back-link:hover { color: var(--navy); }

        [hidden] { display: none !important; }

        @media (max-width: 520px) {
            body { overflow: auto; }
            .card { padding: 32px 26px 36px; }
        }
    </style>
</head>
<body>
    <span class="circle circle-top"></span>
    <span class="circle circle-bottom"></span>

    @php($activeMode = old('mode', $errors->has('login') || $errors->has('password') ? 'staff' : 'student'))

    <div class="auth-shell">
        @if ($errors->any())
            <div class="alert" role="alert">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
                <div>
                    <strong>Login gagal</strong>
                    {{ $errors->first() }}
                </div>
            </div>
        @endif

        <div class="card">
            <h1 class="card-title">Login Rayon Ciawi 5</h1>
            <p class="card-subtitle">Masuk dengan NIS atau akun admin</p>

            <div class="tabs" role="tablist">
                <button type="button" class="tab" data-tab="student" role="tab">Siswa</button>
                <button type="button" class="tab" data-tab="staff" role="tab">Admin</button>
            </div>

            <form method="POST" action="{{ route('login') }}" novalidate>
                @csrf
                <input type="hidden" name="mode" id="login-mode" value="{{ $activeMode }}">

                <div data-panel="student">
                    <div class="field {{ $errors->has('nis') ? 'has-error' : '' }}">
                        <label for="nis">NIS</label>
                        <div class="input-wrap">
                            <input
                                type="text"
                                id="nis"
                                name="nis"
                                value="{{ old('nis', old('login')) }}"
                                placeholder="Contoh: 12209001"
                                inputmode="numeric"
                                maxlength="20"
                                autocomplete="off"
                                @if ($activeMode !== 'student') disabled @endif
                            >
                        </div>
                        @error('nis')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field {{ $errors->has('password') ? 'has-error' : '' }}">
                        <label for="student_password">Password</label>
                        <div class="input-wrap">
                            <input
                                type="password"
                                id="student_password"
                                name="password"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                @if ($activeMode !== 'student') disabled @endif
                            >
                            <button type="button" class="toggle-password" data-toggle-password aria-label="Tampilkan password">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <p class="hint">Masukkan NIS dan password akun Anda. Password awal adalah NIS dan dapat diubah melalui menu Profil.</p>
                </div>

                <div data-panel="staff" @if ($activeMode !== 'staff') hidden @endif>
                    <div class="field {{ $errors->has('login') ? 'has-error' : '' }}">
                        <label for="login">Username</label>
                        <div class="input-wrap">
                            <input
                                type="text"
                                id="login"
                                name="login"
                                value="{{ old('login') }}"
                                placeholder="Masukkan username"
                                autocomplete="username"
                                maxlength="50"
                                @if ($activeMode !== 'staff') disabled @endif
                            >
                        </div>
                        @error('login')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field {{ $errors->has('password') ? 'has-error' : '' }}">
                        <label for="password">Password</label>
                        <div class="input-wrap">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                @if ($activeMode !== 'staff') disabled @endif
                            >
                            <button type="button" class="toggle-password" data-toggle-password aria-label="Tampilkan password">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <p class="hint">Khusus Pembimbing Siswa dan Bendahara.</p>
                </div>

                <button type="submit" class="submit">Masuk</button>
            </form>
        </div>

        <a class="back-link" href="{{ route('home') }}">&larr; Kembali ke halaman utama</a>
    </div>

    <script>
        (function () {
            var form = document.querySelector('form');
            var modeInput = document.getElementById('login-mode');
            var tabs = document.querySelectorAll('[data-tab]');
            var panels = document.querySelectorAll('[data-panel]');

            function activate(mode) {
                modeInput.value = mode;

                tabs.forEach(function (tab) {
                    tab.classList.toggle('is-active', tab.dataset.tab === mode);
                    tab.setAttribute('aria-selected', tab.dataset.tab === mode ? 'true' : 'false');
                });

                panels.forEach(function (panel) {
                    var isActive = panel.dataset.panel === mode;
                    panel.hidden = !isActive;
                    panel.querySelectorAll('input').forEach(function (input) {
                        input.disabled = !isActive;
                    });
                });
            }

            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () { activate(tab.dataset.tab); });
            });

            document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var input = button.closest('.input-wrap').querySelector('input');
                    var isHidden = input.type === 'password';

                    input.type = isHidden ? 'text' : 'password';
                    button.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
                    button.style.color = isHidden ? '#1E2B49' : '#6B7C96';
                });
            });

            activate(modeInput.value);
        })();
    </script>
</body>
</html>
