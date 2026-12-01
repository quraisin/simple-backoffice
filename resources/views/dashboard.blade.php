@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <style>
        .dashboard-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-bottom: 22px; }
        .stat-card { padding: 20px; border: 1px solid #2A2E3D; border-radius: 13px; background: #1D202C; }
        .stat-card p { margin: 0 0 12px; color: #8A8DA6; font-size: 13px; }
        .stat-card strong { font-size: 30px; font-weight: 650; letter-spacing: -.04em; }
        .dashboard-section { margin-top: 22px; }
        .dashboard-section > h2 { margin: 0 0 14px; }
        .analytics-filter { display: flex; align-items: end; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
        .analytics-filter .field { flex: 1 1 145px; margin: 0; }
        .analytics-filter .field.dates { flex-basis: 165px; }
        .analytics-filter .contents { display: contents; }
        .analytics-filter .contents[hidden] { display: none; }
        .analytics-filter .button { min-height: 40px; }
        .chart-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .chart-card { min-width: 0; padding: 20px; border: 1px solid #2A2E3D; border-radius: 13px; background: #1D202C; }
        .chart-card h2 { margin-bottom: 4px; }
        .chart-card .muted { margin: 0; font-size: 12px; }
        .chart-card svg { display: block; width: 100%; height: 230px; margin-top: 16px; overflow: visible; }
        .chart-card .chart-empty { display: grid; height: 230px; place-items: center; color: #8A8DA6; font-size: 13px; }
        .list-panel { padding: 0; overflow: hidden; }
        .chart-grid > .list-panel + .list-panel { margin-top: 0; }
        .list-panel .section-head { margin: 0; padding: 18px 20px 12px; }
        .list-panel .table-wrap { padding: 0 8px 8px; }
        .list-panel td { padding-block: 11px; }
        .chart-axis { stroke: #2A2E3D; stroke-width: 1; }
        .chart-line { fill: none; stroke: #8B7FFF; stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; }
        .chart-dot { fill: #4ADE80; pointer-events: none; }
        .chart-point { cursor: crosshair; outline: none; }
        .chart-hit-area { fill: transparent; pointer-events: all; }
        .chart-point:focus-visible .chart-hit-area { stroke: #8B7FFF; stroke-opacity: .55; stroke-width: 2; }
        .chart-tooltip rect { fill: #14161F; stroke: #8B7FFF; stroke-width: 1; }
        .chart-tooltip text { fill: #EDEDF5; font-size: 14px; font-weight: 650; }
        .chart-tooltip .tooltip-label { fill: #8A8DA6; font-size: 13px; font-weight: 450; }
        .chart-label { fill: #8A8DA6; font-size: 10px; }
        @media (max-width: 760px) { .dashboard-grid { grid-template-columns: 1fr; } .chart-grid { grid-template-columns: 1fr; } }
    </style>

    <div class="page-head">
        <div><p class="eyebrow">Overview</p><h1>Dashboard</h1><p class="muted">Ringkasan aktivitas dan performa bisnis.</p></div>
    </div>

    <section class="dashboard-grid" aria-label="Ringkasan">
        <article class="stat-card"><p>Customer Aktif</p><strong>{{ number_format($activeCustomers, 0, ',', '.') }}</strong></article>
        <article class="stat-card"><p>Order Selesai</p><strong>{{ number_format($completedOrders, 0, ',', '.') }}</strong></article>
        <article class="stat-card"><p>Cart Berhasil Checkout</p><strong>{{ number_format($checkedOutCarts, 0, ',', '.') }}</strong></article>
    </section>

    <section class="panel dashboard-section">
        <div class="section-head"><div><h2>Filter Analitik</h2><p class="muted">Rentang tanggal: {{ $rangeLabel }}</p></div></div>
        <form class="analytics-filter" method="GET" action="{{ route('dashboard') }}">
            <div class="field"><label for="period">Rentang waktu</label><select id="period" name="period" onchange="document.getElementById('custom-dates').hidden = this.value !== 'custom'">
                @foreach(['today' => 'Today', '7_days' => '7 Days', '1_month' => '1 Month', '6_months' => '6 Months', 'last_year' => 'Last Year', 'custom' => 'Custom Date'] as $key => $label)
                    <option value="{{ $key }}" @selected($filters['period'] === $key)>{{ $label }}</option>
                @endforeach
            </select></div>
            <div id="custom-dates" class="contents" @if($filters['period'] !== 'custom') hidden @endif>
                <div class="field dates"><label for="date_from">Dari tanggal</label><input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}"></div>
                <div class="field dates"><label for="date_to">Sampai tanggal</label><input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}"></div>
            </div>
            <div class="field"><label for="customer_status">Status customer</label><select id="customer_status" name="customer_status"><option value="all" @selected($filters['customer_status'] === 'all')>Semua</option><option value="active" @selected($filters['customer_status'] === 'active')>Aktif</option><option value="inactive" @selected($filters['customer_status'] === 'inactive')>Nonaktif</option></select></div>
            <div class="field"><label for="revenue_status">Status pendapatan</label><select id="revenue_status" name="revenue_status"><option value="all" @selected($filters['revenue_status'] === 'all')>Semua</option><option value="processing" @selected($filters['revenue_status'] === 'processing')>Processing</option><option value="paid" @selected($filters['revenue_status'] === 'paid')>Paid</option><option value="cancelled" @selected($filters['revenue_status'] === 'cancelled')>Cancelled</option></select></div>
            <div class="field"><label for="order_status">Status order</label><select id="order_status" name="order_status"><option value="all" @selected($filters['order_status'] === 'all')>Semua</option><option value="processing" @selected($filters['order_status'] === 'processing')>Processing</option><option value="paid" @selected($filters['order_status'] === 'paid')>Paid</option><option value="cancelled" @selected($filters['order_status'] === 'cancelled')>Cancelled</option></select></div>
            <button class="button primary" type="submit">Terapkan</button>
        </form>
    </section>

    <section class="chart-grid dashboard-section" aria-label="Grafik analitik">
        @include('dashboard.chart', ['title' => 'Demografi Customer', 'subtitle' => 'Customer dibuat per hari atau bulan', 'data' => $customerChart, 'format' => 'count'])
        @include('dashboard.chart', ['title' => 'Pendapatan Subtotal Order', 'subtitle' => 'Subtotal sebelum pajak · '.ucfirst($filters['revenue_status']), 'data' => $revenueChart, 'format' => 'currency'])
        @include('dashboard.chart', ['title' => 'Jumlah Order', 'subtitle' => 'Order dibuat per hari atau bulan · '.ucfirst($filters['order_status']), 'data' => $orderChart, 'format' => 'count'])
    </section>

    <script>
        document.querySelectorAll('.chart-svg').forEach((chart) => {
            const tooltip = chart.querySelector('.chart-tooltip');
            const label = tooltip?.querySelector('.tooltip-label');
            const value = tooltip?.querySelector('.tooltip-value');

            if (!tooltip || !label || !value) return;

            const showTooltip = (dot) => {
                const x = Number(dot.dataset.x);
                const y = Number(dot.dataset.y);
                const left = x > 428 ? x - 210 : x + 12;
                const top = y < 70 ? y + 12 : y - 63;

                label.textContent = dot.dataset.tooltipLabel;
                value.textContent = dot.dataset.tooltipValue;
                tooltip.setAttribute('transform', `translate(${left} ${top})`);
                tooltip.setAttribute('visibility', 'visible');
            };
            const hideTooltip = () => tooltip.setAttribute('visibility', 'hidden');

            chart.querySelectorAll('.chart-point').forEach((dot) => {
                dot.addEventListener('mouseenter', () => showTooltip(dot));
                dot.addEventListener('mouseleave', hideTooltip);
                dot.addEventListener('focus', () => showTooltip(dot));
                dot.addEventListener('blur', hideTooltip);
            });
        });
    </script>

    <section class="dashboard-section">
        <h2>Data Terbaru</h2>
        <div class="chart-grid">
            <article class="panel list-panel"><div class="section-head"><h2>Order Terbaru</h2><a class="button" href="{{ route('orders.index') }}">Semua order</a></div><div class="table-wrap"><table><thead><tr><th>Invoice / Customer</th><th>Status</th><th>Total</th></tr></thead><tbody>
                @forelse($recentOrders as $order)<tr><td><strong><a href="{{ route('orders.show', $order) }}">{{ $order->number }}</a></strong><br>{{ $order->customer_name }}<br><span class="muted">{{ $order->customer_email }}</span></td><td><span class="badge">{{ ucfirst($order->status) }}</span></td><td>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td></tr>@empty<tr><td colspan="3" class="muted">Belum ada order.</td></tr>@endforelse
            </tbody></table></div></article>
            <article class="panel list-panel"><div class="section-head"><h2>Customer Aktif Terbaru</h2>@can('customers.view')<a class="button" href="{{ route('customers.index') }}">Semua customer</a>@endcan</div><div class="table-wrap"><table><thead><tr><th>Customer</th><th>Terdaftar</th></tr></thead><tbody>
                @forelse($recentCustomers as $customer)<tr><td><strong>{{ $customer->name }}</strong><br><span class="muted">{{ $customer->email }}</span><br>{{ $customer->phone_number }}</td><td>{{ $customer->created_at->format('d M Y') }}</td></tr>@empty<tr><td colspan="2" class="muted">Belum ada customer aktif.</td></tr>@endforelse
            </tbody></table></div></article>
            <article class="panel list-panel"><div class="section-head"><h2>Cart Terbaru</h2><a class="button" href="{{ route('carts.index') }}">Semua cart</a></div><div class="table-wrap"><table><thead><tr><th>ID</th><th>Customer</th><th>Status</th><th>Item</th></tr></thead><tbody>
                @forelse($recentCarts as $cart)<tr><td><a href="{{ route('carts.show', $cart) }}">#{{ $cart->id }}</a></td><td>{{ $cart->customer?->name ?? 'Customer dihapus' }}</td><td><span class="badge">{{ ucfirst($cart->status) }}</span></td><td>{{ $cart->items_count }}</td></tr>@empty<tr><td colspan="4" class="muted">Belum ada cart.</td></tr>@endforelse
            </tbody></table></div></article>
        </div>
    </section>
@endsection
