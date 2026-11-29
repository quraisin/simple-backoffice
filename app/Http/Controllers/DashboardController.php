<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Customer;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'period' => ['nullable', 'in:today,7_days,1_month,6_months,last_year,custom'],
            'date_from' => ['nullable', 'date_format:Y-m-d', 'required_if:period,custom'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'required_if:period,custom', 'after_or_equal:date_from'],
            'customer_status' => ['nullable', 'in:all,active,inactive'],
            'revenue_status' => ['nullable', 'in:all,processing,paid,cancelled'],
            'order_status' => ['nullable', 'in:all,processing,paid,cancelled'],
        ]);

        $period = $filters['period'] ?? 'today';
        [$from, $to] = $this->dateRange($period, $filters);

        $customerStatus = $filters['customer_status'] ?? 'active';
        $revenueStatus = $filters['revenue_status'] ?? 'paid';
        $orderStatus = $filters['order_status'] ?? 'all';

        $customerQuery = Customer::withTrashed()->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()]);
        if ($customerStatus === 'active') {
            $customerQuery->whereNull('deleted_at');
        } elseif ($customerStatus === 'inactive') {
            $customerQuery->whereNotNull('deleted_at');
        }

        $revenueQuery = Order::query()->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()]);
        if ($revenueStatus !== 'all') {
            $revenueQuery->where('status', $revenueStatus);
        }

        $orderQuery = Order::query()->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()]);
        if ($orderStatus !== 'all') {
            $orderQuery->where('status', $orderStatus);
        }

        return view('dashboard', [
            'activeCustomers' => Customer::query()->count(),
            'completedOrders' => Order::query()->where('status', 'paid')->count(),
            'checkedOutCarts' => Cart::query()->where('status', 'inactive')->count(),
            'recentOrders' => Order::query()->latest()->limit(10)->get(),
            'recentCustomers' => Customer::query()->latest()->limit(10)->get(),
            'recentCarts' => Cart::query()->with('customer')->withCount('items')->latest()->limit(10)->get(),
            'customerChart' => $this->series($customerQuery->orderBy('created_at')->get(['created_at']), $from, $to, fn ($row) => 1),
            'revenueChart' => $this->series($revenueQuery->orderBy('created_at')->get(['created_at', 'subtotal']), $from, $to, fn ($row) => (int) $row->subtotal),
            'orderChart' => $this->series($orderQuery->orderBy('created_at')->get(['created_at']), $from, $to, fn ($row) => 1),
            'filters' => [
                'period' => $period,
                'date_from' => $from->toDateString(),
                'date_to' => $to->toDateString(),
                'customer_status' => $customerStatus,
                'revenue_status' => $revenueStatus,
                'order_status' => $orderStatus,
            ],
            'rangeLabel' => $from->isSameDay($to) ? $from->format('d M Y') : $from->format('d M Y').' – '.$to->format('d M Y'),
        ]);
    }

    private function dateRange(string $period, array $filters): array
    {
        $today = CarbonImmutable::today();

        return match ($period) {
            '7_days' => [$today->subDays(6), $today],
            '1_month' => [$today->subMonth()->addDay(), $today],
            '6_months' => [$today->subMonths(6)->addDay(), $today],
            'last_year' => [$today->subYear()->addDay(), $today],
            'custom' => [CarbonImmutable::parse($filters['date_from']), CarbonImmutable::parse($filters['date_to'])],
            default => [$today, $today],
        };
    }

    private function series(Collection $rows, CarbonImmutable $from, CarbonImmutable $to, callable $value): array
    {
        $monthly = $from->diffInDays($to) > 45;
        $buckets = [];
        $cursor = $monthly ? $from->startOfMonth() : $from;
        $last = $monthly ? $to->startOfMonth() : $to;

        while ($cursor <= $last) {
            $key = $monthly ? $cursor->format('Y-m') : $cursor->toDateString();
            $buckets[$key] = ['label' => $monthly ? $cursor->format('M Y') : $cursor->format('d M'), 'value' => 0];
            $cursor = $monthly ? $cursor->addMonth() : $cursor->addDay();
        }

        foreach ($rows as $row) {
            $date = CarbonImmutable::parse($row->created_at);
            $key = $monthly ? $date->format('Y-m') : $date->toDateString();
            if (isset($buckets[$key])) {
                $buckets[$key]['value'] += $value($row);
            }
        }

        return array_values($buckets);
    }
}
