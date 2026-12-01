<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="dark">
    <title>@yield('title', 'Admin') · {{ config('app.name', 'Backoffice') }}</title>
    <style>
        :root {
            color-scheme: dark;
            --palette-bg: #14161F;
            --palette-surface: #1D202C;
            --palette-surface-alt: #1A1D29;
            --palette-border: #2A2E3D;
            --palette-violet: #8B7FFF;
            --palette-violet-hover: #A49BFF;
            --palette-violet-soft: rgba(139, 127, 255, .14);
            --palette-mint: #4ADE80;
            --palette-text: #EDEDF5;
            --palette-muted: #8A8DA6;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: var(--palette-text);
            background: var(--palette-bg);
            font-synthesis: none;
        }
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; background: var(--palette-bg); }
        a { color: inherit; text-decoration: none; }
        .topbar { min-height: 68px; display: flex; align-items: center; justify-content: space-between; gap: 24px; padding: 0 max(24px, calc((100vw - 1180px) / 2)); border-bottom: 1px solid #2A2E3D; background: #1D202C; }
        .brand { display: flex; align-items: center; gap: 11px; white-space: nowrap; font-size: 14px; font-weight: 680; }
        .mark { display: grid; place-items: center; width: 34px; height: 34px; border-radius: 10px; background: #8B7FFF; color: #14161F; }
        .nav, .account { display: flex; align-items: center; gap: 8px; }
        .nav a, .account a { padding: 9px 11px; border-radius: 8px; color: #8A8DA6; font-size: 13px; }
        .nav a:hover, .account a:hover, .nav a.active { background: #2A2E3D; color: #EDEDF5; }
        .nav-menu { position: relative; flex: 0 0 auto; }
        .nav-menu > summary { display: flex; align-items: center; gap: 9px; padding: 9px 11px; border-radius: 8px; color: #8A8DA6; cursor: pointer; font-size: 13px; list-style: none; white-space: nowrap; }
        .nav-menu > summary::-webkit-details-marker { display: none; }
        .nav-menu > summary::after { content: ''; width: 7px; height: 7px; border-right: 1.5px solid currentColor; border-bottom: 1.5px solid currentColor; transform: rotate(45deg) translateY(-2px); transition: transform .16s ease; }
        .nav-menu > summary:hover, .nav-menu[open] > summary, .nav-menu > summary.active { background: #2A2E3D; color: #EDEDF5; }
        .nav-menu[open] > summary::after { transform: rotate(225deg) translate(-1px, -1px); }
        .nav-menu > summary:focus-visible, .nav-dropdown a:focus-visible { outline: 2px solid #8B7FFF; outline-offset: 2px; }
        .nav-dropdown { position: absolute; z-index: 30; top: calc(100% + 7px); left: 0; display: grid; min-width: 218px; gap: 3px; padding: 7px; border: 1px solid #2A2E3D; border-radius: 11px; background: #1D202C; box-shadow: 0 16px 38px #0008; }
        .nav .nav-dropdown a { display: block; padding: 10px 11px; border-radius: 7px; color: #D4D3E0; font-size: 13px; }
        .nav .nav-dropdown a:hover, .nav .nav-dropdown a.active { background: #2A2E3D; color: #fff; }
        .account { gap: 10px; }
        .account span { max-width: 200px; overflow: hidden; color: #8A8DA6; font-size: 12px; text-overflow: ellipsis; white-space: nowrap; }
        .logout { padding: 8px 11px; border: 1px solid #2A2E3D; border-radius: 8px; background: transparent; color: #D4D3E0; font: inherit; font-size: 12px; cursor: pointer; }
        main { width: min(calc(100% - 40px), 1180px); margin: 42px auto 72px; }
        h1 { margin: 0; font-size: 28px; font-weight: 630; letter-spacing: -.04em; }
        h2 { margin: 0; font-size: 17px; font-weight: 640; }
        .muted { color: #8A8DA6; }
        .eyebrow { margin: 0 0 8px; color: #4ADE80; font-size: 11px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; }
        .page-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; margin-bottom: 25px; }
        .panel { padding: 22px; border: 1px solid #2A2E3D; border-radius: 13px; background: #1D202C; box-shadow: 0 8px 30px #0003; }
        .panel + .panel { margin-top: 18px; }
        .button, button.button { display: inline-flex; align-items: center; justify-content: center; min-height: 38px; padding: 9px 13px; border: 1px solid #2A2E3D; border-radius: 8px; background: #1D202C; color: #EDEDF5; font: inherit; font-size: 13px; font-weight: 620; cursor: pointer; }
        .button:hover { background: #2A2E3D; }
        .button.primary { border-color: #8B7FFF; background: #8B7FFF; color: #14161F; }
        .button.primary:hover { background: #A49BFF; }
        .button.danger { border-color: #693b38; background: #351f1d; color: #f2b4ae; }
        .button.danger:hover { background: #492725; }
        .flash { margin-bottom: 20px; padding: 12px 14px; border: 1px solid rgba(74, 222, 128, .3); border-radius: 9px; background: #292644; color: #4ADE80; font-size: 13px; }
        .errors { margin-bottom: 18px; padding: 12px 16px; border: 1px solid #683d3b; border-radius: 9px; background: #2b1b1a; color: #f1a9a2; font-size: 13px; }
        .errors ul { margin: 0; padding-left: 18px; }
        label { display: block; margin: 0 0 7px; color: #D4D3E0; font-size: 12px; font-weight: 630; }
        input, select, textarea { width: 100%; min-height: 40px; padding: 9px 11px; border: 1px solid #2A2E3D; border-radius: 8px; outline: 0; background: #14161F; color: #EDEDF5; font: inherit; font-size: 13px; }
        input:focus, select:focus, textarea:focus { border-color: #8B7FFF; box-shadow: 0 0 0 3px #8B7FFF24; }
        textarea { min-height: 88px; resize: vertical; }
        .field { margin-bottom: 17px; }
        .field small { display: block; margin-top: 6px; color: #8A8DA6; font-size: 11px; line-height: 1.5; }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .table-wrap { overflow: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { padding: 12px 14px; color: #8A8DA6; font-size: 10px; font-weight: 700; letter-spacing: .09em; text-transform: uppercase; }
        td { padding: 15px 14px; border-top: 1px solid #2A2E3D; color: #D4D3E0; font-size: 13px; }
        tbody tr:hover { background: #2A2E3D; }
        .badge { display: inline-flex; align-items: center; padding: 4px 8px; border: 1px solid #2A2E3D; border-radius: 999px; color: #8A8DA6; font-size: 10px; font-weight: 700; }
        .badge.active { border-color: rgba(74, 222, 128, .3); background: #292644; color: #4ADE80; }
        .badge.inactive { border-color: #603b38; background: #2b1b1a; color: #e5aaa3; }
        .toolbar { display: flex; align-items: end; gap: 12px; flex-wrap: wrap; }
        .toolbar .field { flex: 1 1 210px; margin: 0; }
        .toolbar .field.compact { flex: 0 1 170px; }
        .inline { display: inline; }
        .actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .check-group { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 7px 12px; }
        .check { display: flex; align-items: center; gap: 8px; margin: 0; padding: 8px 9px; border: 1px solid #2A2E3D; border-radius: 7px; color: #D4D3E0; font-size: 12px; font-weight: 450; }
        .check input { width: 15px; min-height: 15px; height: 15px; margin: 0; accent-color: #8B7FFF; }
        .permission-group { padding: 15px 0; border-top: 1px solid #2A2E3D; }
        .permission-group:first-of-type { border-top: 0; }
        .permission-group h3 { margin: 0 0 10px; color: #EDEDF5; font-size: 13px; }
        .detail-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
        .detail-label { margin-bottom: 5px; color: #8A8DA6; font-size: 11px; }
        .detail-value { color: #EDEDF5; font-size: 14px; overflow-wrap: anywhere; }
        .section-head { display: flex; align-items: center; justify-content: space-between; gap: 15px; margin-bottom: 17px; }
        .pagination { display: flex; justify-content: space-between; gap: 14px; align-items: center; margin-top: 17px; color: #8A8DA6; font-size: 12px; }
        .site-footer { padding: 18px 20px; border-top: 1px solid #2A2E3D; color: #8A8DA6; text-align: center; font-size: 12px; }
        .modal-backdrop { position: fixed; z-index: 10; inset: 0; display: grid; place-items: center; padding: 18px; background: #000a; }
        .modal { width: min(100%, 480px); padding: 24px; border: 1px solid #2A2E3D; border-radius: 14px; background: #1D202C; box-shadow: 0 25px 80px #0009; }
        .modal h2 { margin-bottom: 9px; }
        .modal p { color: #8A8DA6; font-size: 13px; line-height: 1.6; }
        .modal-backdrop[hidden] { display: none; }
        @media (max-width: 840px) { .topbar { padding: 12px 18px; flex-wrap: wrap; } .nav { order: 3; width: 100%; overflow: visible; flex-wrap: wrap; } .nav a { white-space: nowrap; } .detail-grid { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 580px) { main { width: calc(100% - 28px); margin-top: 28px; } .topbar { gap: 10px; } .brand { margin-right: auto; } .account span { display: none; } .page-head { align-items: flex-start; flex-direction: column; } .grid, .check-group, .detail-grid { grid-template-columns: 1fr; } .panel { padding: 16px; } td, th { padding-inline: 10px; } }
    </style>
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="mark" aria-hidden="true">◈</span>
            {{ config('app.name', 'Backoffice') }}
        </a>
        <nav class="nav" aria-label="Navigasi utama">
            <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])>Dashboard</a>
            @hasrole('super-admin')
                <details class="nav-menu">
                    <summary @class(['active' => request()->routeIs('admin-management.*')])>Company Management</summary>
                    <div class="nav-dropdown" role="group" aria-label="Company Management">
                        <a href="{{ route('admin-management.index') }}" @class(['active' => request()->routeIs('admin-management.*')])>Admin Management</a>
                    </div>
                </details>
            @endhasrole
            @if (auth()->user()->can('products.view') || auth()->user()->can('product-categories.view'))
                <details class="nav-menu">
                    <summary @class(['active' => request()->routeIs('products.*', 'product-categories.*')])>Products</summary>
                    <div class="nav-dropdown" role="group" aria-label="Products">
                        @can('products.view')<a href="{{ route('products.index') }}" @class(['active' => request()->routeIs('products.*')])>Products</a>@endcan
                        @can('product-categories.view')<a href="{{ route('product-categories.index') }}" @class(['active' => request()->routeIs('product-categories.*')])>Product Category</a>@endcan
                    </div>
                </details>
            @endif
            @if (auth()->user()->can('customers.view') || auth()->user()->can('orders.view') || auth()->user()->can('carts.view'))
                <details class="nav-menu">
                    <summary @class(['active' => request()->routeIs('customers.*', 'orders.*', 'carts.*')])>Commerce</summary>
                    <div class="nav-dropdown" role="group" aria-label="Commerce">
                        @can('customers.view')<a href="{{ route('customers.index') }}" @class(['active' => request()->routeIs('customers.*')])>Customers</a>@endcan
                        @can('orders.view')<a href="{{ route('orders.index') }}" @class(['active' => request()->routeIs('orders.*')])>Orders</a>@endcan
                        @can('carts.view')<a href="{{ route('carts.index') }}" @class(['active' => request()->routeIs('carts.*')])>Carts</a>@endcan
                    </div>
                </details>
            @endif
            <a href="{{ route('documentation.index') }}" @class(['active' => request()->routeIs('documentation.*')])>Documentation</a>
        </nav>
        <div class="account">
            <span>{{ auth()->user()->email }}</span>
            <a href="{{ route('profile.edit') }}">Profil</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="logout" type="submit">Keluar</button>
            </form>
        </div>
    </header>
    <main>
        @if (session('status'))
            <div class="flash" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="errors" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="errors" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        @yield('content')
    </main>
    <footer class="site-footer">
        © {{ date('Y') }} QuraisEnterprise. Hak cipta sepenuhnya dimiliki oleh QuraisEnterprise.
    </footer>
    <script>
        document.addEventListener('click', (event) => {
            document.querySelectorAll('.nav-menu[open]').forEach((menu) => {
                if (!menu.contains(event.target)) menu.open = false;
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') return;

            document.querySelectorAll('.nav-menu[open]').forEach((menu) => {
                menu.open = false;
                menu.querySelector('summary')?.focus();
            });
        });
    </script>
</body>
</html>
