<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderAudit;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\OrderAuditLogger;
use App\Services\ProductStockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class OrderController extends Controller
{
    private const TAX_RATE = 11;

    public function index(Request $request): View
    {
        $query = Order::query()->latest();
        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn (Builder $q) => $q->where('number', 'ilike', "%{$search}%")
                ->orWhere('customer_name', 'ilike', "%{$search}%")
                ->orWhere('customer_email', 'ilike', "%{$search}%")
                ->orWhere('customer_phone', 'ilike', "%{$search}%"));
        }
        if (in_array($request->query('status'), ['processing', 'paid', 'cancelled'], true)) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->query('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->query('date_to'));
        }

        return view('orders.index', ['orders' => $query->paginate(15)->withQueryString(), 'filters' => $request->only(['search', 'status', 'date_from', 'date_to'])]);
    }

    public function checkout(Cart $cart, ProductStockService $stock, OrderAuditLogger $audit): RedirectResponse
    {
        try {
            $order = DB::transaction(function () use ($cart, $stock, $audit) {
                $lockedCart = Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();
                if (! $lockedCart->isActive()) {
                    throw ValidationException::withMessages(['cart' => 'Cart sudah tidak aktif atau sudah pernah checkout.']);
                }

                $cartItems = CartItem::query()->where('cart_id', $lockedCart->id)->orderBy('product_id')->lockForUpdate()->get();
                if ($cartItems->isEmpty()) {
                    throw ValidationException::withMessages(['cart' => 'Cart kosong dan tidak dapat di-checkout.']);
                }
                $products = Product::withTrashed()->whereIn('id', $cartItems->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                foreach ($cartItems as $item) {
                    $product = $products->get($item->product_id);
                    if (! $product || $product->trashed() || $product->status !== 'active') {
                        throw ValidationException::withMessages(['product' => 'Produk '.($product?->name ?? '#'.$item->product_id).' tidak tersedia. Hapus atau ganti item lalu coba lagi.']);
                    }
                    if ($product->stock < $item->quantity) {
                        throw ValidationException::withMessages(['stock' => "Stok {$product->name} tidak mencukupi. Tersedia {$product->stock}, diminta {$item->quantity}."]);
                    }
                }

                $customer = $lockedCart->customer;
                $snapshot = $cartItems->map(function (CartItem $item) use ($products) {
                    $product = $products->get($item->product_id);
                    return ['cart_item' => $item, 'product' => $product, 'quantity' => (int) $item->quantity, 'unit_price' => $product->effectivePrice()];
                });
                $subtotal = $snapshot->sum(fn (array $row) => $row['unit_price'] * $row['quantity']);
                $taxAmount = intdiv(($subtotal * self::TAX_RATE) + 50, 100);

                $order = Order::create([
                    'number' => 'TEMP-'.Str::uuid(),
                    'cart_id' => $lockedCart->id,
                    'customer_id' => $customer->id,
                    'customer_name' => $customer->name,
                    'customer_email' => $customer->email,
                    'customer_phone' => $customer->phone_number,
                    'status' => 'processing',
                    'subtotal' => $subtotal,
                    'tax_rate' => self::TAX_RATE,
                    'tax_amount' => $taxAmount,
                    'grand_total' => $subtotal + $taxAmount,
                    'currency' => 'IDR',
                    'payment_method' => 'transfer',
                ]);
                $order->update(['number' => 'ORD-'.$order->created_at->format('Ym').'-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT)]);

                foreach ($snapshot as $row) {
                    /** @var OrderItem $orderItem */
                    $orderItem = $order->items()->create([
                        'product_id' => $row['product']->id,
                        'product_name' => $row['product']->name,
                        'product_sku' => $row['product']->sku,
                        'quantity' => $row['quantity'],
                        'unit_price' => $row['unit_price'],
                        'subtotal' => $row['unit_price'] * $row['quantity'],
                    ]);
                    $stock->decreaseForOrderItem($row['product'], $row['quantity'], $orderItem->id, auth()->user());
                }
                $audit->record($order, 'order.created', [
                    'cart_reference' => $lockedCart->id,
                    'status' => 'processing',
                    'customer' => ['name' => $customer->name, 'email' => $customer->email, 'phone' => $customer->phone_number],
                    'subtotal' => $subtotal,
                    'tax_rate' => self::TAX_RATE,
                    'tax_amount' => $taxAmount,
                    'grand_total' => $subtotal + $taxAmount,
                    'items' => $order->items()->get(['product_id', 'product_name', 'product_sku', 'quantity', 'unit_price', 'subtotal'])->toArray(),
                ]);
                $lockedCart->update(['status' => 'inactive']);

                return $order;
            }, 2);
        } catch (Throwable $exception) {
            if (! $exception instanceof ValidationException) {
                report($exception);
            }
            $message = $exception instanceof ValidationException
                ? collect($exception->errors())->flatten()->first()
                : 'Checkout gagal diproses. Tidak ada stok atau order yang berubah. Silakan coba lagi.';
            return redirect()->route('carts.show', $cart)->with('error', $message);
        }

        return redirect()->route('orders.show', $order)->with('status', 'Checkout berhasil. Order '.$order->number.' dibuat dan stok diperbarui.');
    }

    public function show(Order $order): View
    {
        $order->load(['items', 'audits.actor']);
        return view('orders.show', ['order' => $order, 'audits' => $order->audits()->with('actor')->paginate(10, ['*'], 'audit_page')]);
    }

    public function auditIndex(Request $request): View
    {
        $query = OrderAudit::query()->with(['actor', 'order'])->latest();
        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn (Builder $q) => $q->where('event', 'ilike', "%{$search}%")
                ->orWhere('order_reference', 'ilike', "%{$search}%")
                ->orWhereRaw("metadata::text ILIKE ?", ["%{$search}%"]));
        }
        return view('orders.audit', ['audits' => $query->paginate(20)->withQueryString(), 'search' => $request->query('search')]);
    }

    public function invoice(Order $order): View
    {
        $order->load('items');
        return view('orders.invoice', ['order' => $order]);
    }

    public function markPaid(Request $request, Order $order, OrderAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['payment_reference' => ['required', 'string', 'max:255']]);
        DB::transaction(function () use ($order, $data, $audit) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'processing') {
                throw ValidationException::withMessages(['status' => 'Hanya order processing yang dapat ditandai paid.']);
            }
            $locked->update(['status' => 'paid', 'payment_reference' => trim($data['payment_reference']), 'paid_at' => now()]);
            $audit->record($locked, 'order.paid', ['status_before' => 'processing', 'status_after' => 'paid', 'payment_method' => 'transfer', 'payment_reference' => $locked->payment_reference, 'paid_at' => $locked->paid_at?->toIso8601String()]);
        });
        return redirect()->route('orders.show', $order)->with('status', 'Order ditandai paid.');
    }

    public function cancel(Request $request, Order $order, ProductStockService $stock, OrderAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:2000']]);
        $reason = trim((string) ($data['reason'] ?? '')) ?: null;

        DB::transaction(function () use ($order, $stock, $audit, $reason) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'processing') {
                throw ValidationException::withMessages(['status' => 'Hanya order processing yang dapat dibatalkan.']);
            }
            $items = $locked->items()->orderBy('product_id')->lockForUpdate()->get();
            $productIds = $items->pluck('product_id')->filter();
            $products = Product::withTrashed()->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($items as $item) {
                if ($item->product_id && ($product = $products->get($item->product_id))) {
                    $stock->restoreForCancelledOrderItem($product, $item->quantity, $item->id, auth()->user());
                }
            }
            $locked->update(['status' => 'cancelled']);
            $audit->record($locked, 'order.cancelled', ['status_before' => 'processing', 'status_after' => 'cancelled', 'reason' => $reason, 'items' => $items->map(fn (OrderItem $item) => ['product_id' => $item->product_id, 'product_name' => $item->product_name, 'quantity' => $item->quantity])->all()]);
        });
        return redirect()->route('orders.show', $order)->with('status', 'Order dibatalkan dan stok dipulihkan. Buat cart baru bila order perlu dibuat ulang.');
    }
}
