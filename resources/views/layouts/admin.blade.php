<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="dark">
    <title>@yield('title', 'Admin') · {{ config('app.name', 'Backoffice') }}</title>
    <style>
        :root { color-scheme: dark; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; color: #e8eeeb; background: #0d1412; font-synthesis: none; }
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; }
        a { color: inherit; text-decoration: none; }
        .topbar { min-height: 68px; display: flex; align-items: center; justify-content: space-between; gap: 24px; padding: 0 max(24px, calc((100vw - 1180px) / 2)); border-bottom: 1px solid #283831; background: #141d19; }
        .brand { display: flex; align-items: center; gap: 11px; white-space: nowrap; font-size: 14px; font-weight: 680; }
        .mark { display: grid; place-items: center; width: 34px; height: 34px; border-radius: 10px; background: #34745a; color: white; }
        .nav, .account { display: flex; align-items: center; gap: 8px; }
        .nav a, .account a { padding: 9px 11px; border-radius: 8px; color: #a0ada6; font-size: 13px; }
        .nav a:hover, .account a:hover, .nav a.active { background: #203128; color: #e8eeeb; }
        .account { gap: 10px; }
        .account span { max-width: 200px; overflow: hidden; color: #91a098; font-size: 12px; text-overflow: ellipsis; white-space: nowrap; }
        .logout { padding: 8px 11px; border: 1px solid #34453c; border-radius: 8px; background: transparent; color: #d2ddd6; font: inherit; font-size: 12px; cursor: pointer; }
        main { width: min(calc(100% - 40px), 1180px); margin: 42px auto 72px; }
        h1 { margin: 0; font-size: 28px; font-weight: 630; letter-spacing: -.04em; }
        h2 { margin: 0; font-size: 17px; font-weight: 640; }
        .muted { color: #9aa8a0; }
        .eyebrow { margin: 0 0 8px; color: #8db9a0; font-size: 11px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; }
        .page-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; margin-bottom: 25px; }
        .panel { padding: 22px; border: 1px solid #283831; border-radius: 13px; background: #141d19; box-shadow: 0 8px 30px #0003; }
        .panel + .panel { margin-top: 18px; }
        .button, button.button { display: inline-flex; align-items: center; justify-content: center; min-height: 38px; padding: 9px 13px; border: 1px solid #34453c; border-radius: 8px; background: #1a2820; color: #dbe7e0; font: inherit; font-size: 13px; font-weight: 620; cursor: pointer; }
        .button:hover { background: #24392d; }
        .button.primary { border-color: #34745a; background: #34745a; color: #fff; }
        .button.primary:hover { background: #3d8667; }
        .button.danger { border-color: #693b38; background: #351f1d; color: #f2b4ae; }
        .button.danger:hover { background: #492725; }
        .flash { margin-bottom: 20px; padding: 12px 14px; border: 1px solid #315a47; border-radius: 9px; background: #172b20; color: #b6dcc5; font-size: 13px; }
        .errors { margin-bottom: 18px; padding: 12px 16px; border: 1px solid #683d3b; border-radius: 9px; background: #2b1b1a; color: #f1a9a2; font-size: 13px; }
        .errors ul { margin: 0; padding-left: 18px; }
        label { display: block; margin: 0 0 7px; color: #cbd7d0; font-size: 12px; font-weight: 630; }
        input, select, textarea { width: 100%; min-height: 40px; padding: 9px 11px; border: 1px solid #34453c; border-radius: 8px; outline: 0; background: #0f1713; color: #e8eeeb; font: inherit; font-size: 13px; }
        input:focus, select:focus, textarea:focus { border-color: #72a88c; box-shadow: 0 0 0 3px #72a88c24; }
        textarea { min-height: 88px; resize: vertical; }
        .field { margin-bottom: 17px; }
        .field small { display: block; margin-top: 6px; color: #819087; font-size: 11px; line-height: 1.5; }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .table-wrap { overflow: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { padding: 12px 14px; color: #829188; font-size: 10px; font-weight: 700; letter-spacing: .09em; text-transform: uppercase; }
        td { padding: 15px 14px; border-top: 1px solid #24332b; color: #d4ded8; font-size: 13px; }
        tbody tr:hover { background: #18241d; }
        .badge { display: inline-flex; align-items: center; padding: 4px 8px; border: 1px solid #34453c; border-radius: 999px; color: #aab8b0; font-size: 10px; font-weight: 700; }
        .badge.active { border-color: #315a47; background: #172b20; color: #a6d1b6; }
        .badge.inactive { border-color: #603b38; background: #2b1b1a; color: #e5aaa3; }
        .toolbar { display: flex; align-items: end; gap: 12px; flex-wrap: wrap; }
        .toolbar .field { flex: 1 1 210px; margin: 0; }
        .toolbar .field.compact { flex: 0 1 170px; }
        .inline { display: inline; }
        .actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .check-group { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 7px 12px; }
        .check { display: flex; align-items: center; gap: 8px; margin: 0; padding: 8px 9px; border: 1px solid #26362e; border-radius: 7px; color: #b9c6bf; font-size: 12px; font-weight: 450; }
        .check input { width: 15px; min-height: 15px; height: 15px; margin: 0; accent-color: #4c956f; }
        .permission-group { padding: 15px 0; border-top: 1px solid #26362e; }
        .permission-group:first-of-type { border-top: 0; }
        .permission-group h3 { margin: 0 0 10px; color: #dbe5df; font-size: 13px; }
        .detail-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
        .detail-label { margin-bottom: 5px; color: #839188; font-size: 11px; }
        .detail-value { color: #e1e9e4; font-size: 14px; overflow-wrap: anywhere; }
        .section-head { display: flex; align-items: center; justify-content: space-between; gap: 15px; margin-bottom: 17px; }
        .pagination { display: flex; justify-content: space-between; gap: 14px; align-items: center; margin-top: 17px; color: #92a097; font-size: 12px; }
        .site-footer { padding: 18px 20px; border-top: 1px solid #283831; color: #819087; text-align: center; font-size: 12px; }
        .modal-backdrop { position: fixed; z-index: 10; inset: 0; display: grid; place-items: center; padding: 18px; background: #000a; }
        .modal { width: min(100%, 480px); padding: 24px; border: 1px solid #394b41; border-radius: 14px; background: #151f1a; box-shadow: 0 25px 80px #0009; }
        .modal h2 { margin-bottom: 9px; }
        .modal p { color: #a1afa7; font-size: 13px; line-height: 1.6; }
        .modal-backdrop[hidden] { display: none; }
        @media (max-width: 840px) { .topbar { padding: 12px 18px; flex-wrap: wrap; } .nav { order: 3; width: 100%; overflow: auto; } .nav a { white-space: nowrap; } .detail-grid { grid-template-columns: 1fr 1fr; } }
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
                <a href="{{ route('admin-management.index') }}" @class(['active' => request()->routeIs('admin-management.*')])>Admin Management</a>
            @endhasrole
            @can('products.view')
                <a href="{{ route('products.index') }}" @class(['active' => request()->routeIs('products.*')])>Products</a>
            @endcan
            @can('product-categories.view')
                <a href="{{ route('product-categories.index') }}" @class(['active' => request()->routeIs('product-categories.*')])>Product Categories</a>
            @endcan
            @can('carts.view')
                <a href="{{ route('carts.index') }}" @class(['active' => request()->routeIs('carts.*')])>Carts</a>
            @endcan
            @can('customers.view')
                <a href="{{ route('customers.index') }}" @class(['active' => request()->routeIs('customers.*')])>Customers</a>
            @endcan
            @can('orders.view')
                <a href="{{ route('orders.index') }}" @class(['active' => request()->routeIs('orders.*')])>Orders</a>
            @endcan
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
</body>
</html>
