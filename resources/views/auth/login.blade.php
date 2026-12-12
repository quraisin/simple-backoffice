<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title>Masuk · {{ config('app.name', 'Backoffice') }}</title>
    <style>
        :root { color-scheme: dark; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; color: #EDEDF5; background: #14161F; font-synthesis: none; }
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; display: grid; place-items: center; padding: 28px 18px; background: radial-gradient(ellipse at 12% 8%, #292644 0, transparent 34%), #14161F; }
        .shell { width: min(100%, 1000px); min-height: 600px; display: grid; grid-template-columns: 1fr 1fr; overflow: hidden; background: #1D202C; border: 1px solid #2A2E3D; border-radius: 22px; box-shadow: 0 24px 80px #0008; }
        .brand { display: flex; flex-direction: column; justify-content: space-between; padding: 42px; color: #EDEDF5; background: #292644; }
        .brand-mark { display: flex; align-items: center; gap: 12px; font-size: 15px; font-weight: 650; letter-spacing: .01em; }
        .brand-icon { width: 38px; height: 38px; display: grid; place-items: center; border: 1px solid #ffffff36; border-radius: 12px; color: #D4D3E0; }
        .brand-copy { max-width: 360px; padding-bottom: 24px; }
        .eyebrow { margin: 0 0 14px; color: #D4D3E0; font-size: 11px; font-weight: 700; letter-spacing: .16em; text-transform: uppercase; }
        h1 { margin: 0; font-size: clamp(32px, 4vw, 46px); line-height: 1.12; letter-spacing: -.045em; font-weight: 580; }
        .brand-copy p:last-child { max-width: 300px; margin: 18px 0 0; color: #D4D3E0; font-size: 14px; line-height: 1.7; }
        .brand-foot { color: #D4D3E0; font-size: 12px; }
        .form-panel { display: flex; align-items: center; justify-content: center; padding: 48px; }
        .form-wrap { width: min(100%, 350px); }
        .form-wrap h2 { margin: 0; font-size: 25px; line-height: 1.3; letter-spacing: -.03em; font-weight: 620; color: #EDEDF5; }
        .intro { margin: 8px 0 30px; color: #8A8DA6; font-size: 14px; line-height: 1.6; }
        label { display: block; margin-bottom: 8px; color: #EDEDF5; font-size: 13px; font-weight: 620; }
        .field { margin-bottom: 19px; }
        input { width: 100%; height: 47px; padding: 0 14px; border: 1px solid #2A2E3D; border-radius: 9px; outline: none; background: #14161F; color: #EDEDF5; font: inherit; font-size: 14px; transition: border-color .15s, box-shadow .15s; }
        input::placeholder { color: #8A8DA6; }
        input:focus { border-color: #8B7FFF; box-shadow: 0 0 0 3px #8B7FFF26; }
        .error { margin: 7px 0 0; color: #b13e38; font-size: 12px; }
        .alert { margin: 0 0 18px; padding: 11px 13px; border: 1px solid #683d3b; border-radius: 9px; background: #2b1b1a; color: #f1a9a2; font-size: 13px; line-height: 1.5; }
        button { width: 100%; height: 47px; margin-top: 7px; border: 0; border-radius: 9px; background: #8B7FFF; color: #14161F; font: inherit; font-size: 14px; font-weight: 650; cursor: pointer; transition: background .15s, transform .15s; }
        button:hover { background: #A49BFF; }
        button:active { transform: translateY(1px); }
        .secure-note { display: flex; justify-content: center; align-items: center; gap: 7px; margin: 22px 0 0; color: #8A8DA6; font-size: 12px; }
        @media (max-width: 720px) { body { padding: 12px; } .shell { min-height: 0; grid-template-columns: 1fr; border-radius: 16px; } .brand { min-height: 210px; padding: 24px; } .brand-copy { padding: 34px 0 0; } .brand-copy h1 { font-size: 30px; } .brand-copy p:last-child, .brand-foot { display: none; } .form-panel { padding: 34px 24px 38px; } }
    </style>
</head>
<body>
    <main class="shell">
        <section class="brand" aria-label="{{ config('app.name', 'Backoffice') }}">
            <div class="brand-mark">
                <span class="brand-icon" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none"><path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9Z" stroke="currentColor" stroke-width="1.6"/><path d="m8.5 12 2.2 2.2 4.8-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
                <span>{{ config('app.name', 'Backoffice') }}</span>
            </div>
            <div class="brand-copy">
                <p class="eyebrow">Admin workspace</p>
                <h1>Semua operasional, lebih terarah.</h1>
                <p>Masuk ke ruang kerja admin Anda untuk mengelola bisnis dengan aman.</p>
            </div>
            <div class="brand-foot">Akses aman untuk tim Anda</div>
        </section>

        <section class="form-panel">
            <div class="form-wrap">
                <h2>Selamat datang kembali</h2>
                <p class="intro">Masuk dengan email admin Anda untuk melanjutkan.</p>

                @if ($errors->has('email') && old('email'))
                    <div class="alert" role="alert">{{ $errors->first('email') }}</div>
                @endif

                <form method="POST" action="{{ route('login.store') }}">
                    @csrf
                    <div class="field">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email', 'superadmin@admin.com') }}" autocomplete="username" placeholder="nama@perusahaan.com" required autofocus>
                        @error('email')
                            <p class="error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="field">
                        <label for="password">Password</label>
                        <input id="password" name="password" type="password" value="{{ old('password', 'behemoth140191') }}" autocomplete="current-password" placeholder="Masukkan password" required>
                        @error('password')
                            <p class="error">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit">Masuk ke dashboard</button>
                </form>

                <p class="secure-note">
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M4 7V5a4 4 0 1 1 8 0v2M3 7h10v7H3V7Z" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Sesi Anda dilindungi dan berakhir setelah 30 menit tidak aktif
                </p>
            </div>
        </section>
    </main>
</body>
</html>
