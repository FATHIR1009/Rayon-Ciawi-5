<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Ditolak - Rayon Ciawi 5</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #F1F4F8;
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
            color: #1E2B49;
            position: relative;
            overflow: hidden;
        }

        .circle {
            position: fixed;
            width: 240px;
            height: 240px;
            border-radius: 50%;
            opacity: 0.3;
            pointer-events: none;
        }

        .circle-top { top: -40px; left: -40px; background: #304970; }
        .circle-bottom { right: -100px; bottom: -100px; background: #455B8A; }

        .card {
            position: relative;
            z-index: 1;
            width: 460px;
            max-width: 100%;
            padding: 48px 44px;
            text-align: center;
            background: #fff;
            border-radius: 24px;
            box-shadow: 0 16px 48px rgba(48, 73, 112, 0.10);
        }

        .icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 64px;
            height: 64px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: rgba(185, 28, 28, 0.08);
            color: #B91C1C;
        }

        .code {
            margin: 0;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.18em;
            color: #E8863A;
            text-transform: uppercase;
        }

        h1 {
            margin: 8px 0 10px;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.01em;
        }

        p {
            margin: 0;
            font-size: 13px;
            line-height: 1.6;
            color: #6B7C96;
        }

        .actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 28px;
        }

        .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 42px;
            border: 0;
            border-radius: 8px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.15s ease;
        }

        .btn-primary { background: #E8863A; color: #fff; }
        .btn-primary:hover { background: #d9772e; }

        .btn-ghost {
            background: transparent;
            color: #6B7C96;
            font-weight: 600;
            letter-spacing: 0;
            text-transform: none;
        }

        .btn-ghost:hover { color: #1E2B49; }
    </style>
</head>
<body>
    <span class="circle circle-top"></span>
    <span class="circle circle-bottom"></span>

    <div class="card">
        <div class="icon">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="11" width="18" height="11" rx="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
        </div>

        <p class="code">403</p>
        <h1>Akses Ditolak</h1>
        <p>Halaman ini hanya dapat diakses oleh role tertentu. Akun Anda tidak memiliki izin untuk membuka halaman tersebut.</p>

        <div class="actions">
            @auth
                <a href="{{ auth()->user()->dashboardUrl() }}" class="btn btn-primary">Ke Dashboard Saya</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-primary">Masuk</a>
            @endauth
            <a href="{{ route('home') }}" class="btn btn-ghost">Kembali ke halaman utama</a>
        </div>
    </div>
</body>
</html>
