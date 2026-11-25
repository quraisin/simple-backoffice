<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard · {{ config('app.name', 'Backoffice') }}</title>
    <style>
        :root { color-scheme: dark; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; color: #e8eeeb; background: #0d1412; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; }
        header { height: 72px; display: flex; align-items: center; justify-content: space-between; padding: 0 max(24px, calc((100vw - 1160px) / 2)); border-bottom: 1px solid #283831; background: #141d19; }
        .brand { display: flex; align-items: center; gap: 11px; font-size: 14px; font-weight: 680; }
        .mark { display: grid; place-items: center; width: 34px; height: 34px; border-radius: 10px; background: #1c5945; color: white; }
        .user { display: flex; align-items: center; gap: 18px; color: #a0ada6; font-size: 13px; }
        button { padding: 9px 13px; border: 1px solid #34453c; border-radius: 8px; background: #18231d; color: #d5dfda; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
        button:hover { background: #223229; }
        main { width: min(calc(100% - 40px), 1160px); margin: 50px auto; }
        .eyebrow { margin: 0 0 9px; color: #8db9a0; font-size: 11px; font-weight: 700; letter-spacing: .13em; text-transform: uppercase; }
        h1 { margin: 0; font-size: 30px; font-weight: 620; letter-spacing: -.04em; }
        .welcome { margin: 10px 0 32px; color: #a0ada6; font-size: 14px; }
        .panel { padding: 28px; border: 1px solid #283831; border-radius: 14px; background: #141d19; box-shadow: 0 8px 30px #0003; }
        .panel h2 { margin: 0 0 8px; font-size: 16px; font-weight: 650; }
        .panel p { margin: 0; color: #a0ada6; font-size: 14px; line-height: 1.65; }
        @media (max-width: 600px) { header { padding: 0 16px; } .user { gap: 10px; } .user span { display: none; } main { width: calc(100% - 32px); margin-top: 34px; } }
    </style>
</head>
<body>
    <header>
        <div class="brand">
            <span class="mark" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none"><path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9Z" stroke="currentColor" stroke-width="1.7"/><path d="m8.5 12 2.2 2.2 4.8-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            {{ config('app.name', 'Backoffice') }}
        </div>
        <div class="user">
            <span>{{ auth()->user()->email }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Keluar</button>
            </form>
        </div>
    </header>
    <main>
        <p class="eyebrow">Overview</p>
        <h1>Dashboard</h1>
        <p class="welcome">Selamat datang kembali. Anda masuk sebagai admin.</p>
        <section class="panel">
            <h2>Ruang kerja siap</h2>
            <p>Modul pengelolaan admin, produk, kategori, cart, dan order akan ditambahkan pada tahap berikutnya.</p>
        </section>
    </main>
</body>
</html>
