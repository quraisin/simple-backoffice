<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Product;
use App\Models\CartAudit;
use App\Services\CartAuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    private const TAX_RATE_PERCENT = 11;

    public function index(Request $request): View
    {
        $query = Cart::query()->with('customer')->withCount('items')->latest();

        if ($search = trim((string) $request->query('search'))) {
            $query->whereHas('customer', fn (Builder $customer) => $customer
                ->where('name', 'ilike', "%{$search}%")
                ->orWhere('email', 'ilike', "%{$search}%")
                ->orWhere('phone_number', 'ilike', "%{$search}%"));
        }

        if (in_array($request->query('status'), ['active', 'inactive'], true)) {
            $query->where('status', $request->query('status'));
        }

        return view('carts.index', [
            'carts' => $query->paginate(10)->withQueryString(),
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function auditIndex(Request $request): View
    {
        $query = CartAudit::query()->with('actor')->latest();
        if ($search = trim((string) $request->query('search'))) {
            $query->where(function (Builder $builder) use ($search) {
                $builder->where('event', 'ilike', "%{$search}%")
                    ->orWhereRaw('cart_reference::text ILIKE ?', ["%{$search}%"])
                    ->orWhereRaw("metadata->>'customer_name' ILIKE ?", ["%{$search}%"])
                    ->orWhereRaw("metadata->>'product_name' ILIKE ?", ["%{$search}%"]);
            });
        }

        return view('carts.audit', [
            'audits' => $query->paginate(20)->withQueryString(),
            'search' => $request->query('search'),
        ]);
    }

    public function create(): View
    {
        return view('carts.add-items', [
            'cart' => null,
            'customers' => Customer::query()->orderBy('name')->get(),
            'products' => $this->availableProducts(),
        ]);
    }

    public function show(Cart $cart): View
    {
        $cart->load(['customer', 'items.product']);
        $subtotal = $cart->items->sum(fn (CartItem $item) => $item->currentSubtotal());
        $tax = intdiv(($subtotal * self::TAX_RATE_PERCENT) + 50, 100);

        return view('carts.show', [
            'cart' => $cart,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'grandTotal' => $subtotal + $tax,
            'audits' => $cart->audits()->with('actor')->paginate(10, ['*'], 'audit_page'),
        ]);
    }

    public function createItem(Cart $cart): View|RedirectResponse
    {
        if (! $cart->isActive()) {
            return redirect()->route('carts.show', $cart)->with('status', 'Cart tidak aktif dan tidak dapat digunakan.');
        }

        return view('carts.add-items', [
            'cart' => $cart->load('customer'),
            'customers' => collect(),
            'products' => $this->availableProducts(),
        ]);
    }

    public function store(Request $request, CartAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id,deleted_at,NULL'],
            'product_id' => ['required', 'integer', 'exists:products,id,deleted_at,NULL'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $cart = DB::transaction(function () use ($data, $audit) {
            $customer = Customer::query()->findOrFail($data['customer_id']);
            $cart = Cart::create(['customer_id' => $customer->id, 'status' => 'active']);
            $audit->record($cart, 'cart.created', [
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
            ]);
            $this->addProduct($cart, (int) $data['product_id'], (int) $data['quantity'], $audit);

            return $cart;
        });

        return redirect()->route('carts.show', $cart)->with('status', 'Cart berhasil dibuat dan produk ditambahkan.');
    }

    public function storeItem(Request $request, Cart $cart, CartAuditLogger $audit): RedirectResponse
    {
        if (! $cart->isActive()) {
            throw ValidationException::withMessages(['cart' => 'Cart tidak aktif dan tidak dapat diubah.']);
        }

        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id,deleted_at,NULL'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(fn () => $this->addProduct($cart, (int) $data['product_id'], (int) $data['quantity'], $audit));

        return redirect()->route('carts.show', $cart)->with('status', 'Produk berhasil ditambahkan ke cart.');
    }

    public function destroyItem(Cart $cart, CartItem $item, CartAuditLogger $audit): RedirectResponse
    {
        abort_unless($item->cart_id === $cart->id, 404);
        abort_unless($cart->isActive(), 403);
        DB::transaction(function () use ($item, $cart, $audit) {
            $audit->record($cart, 'cart.item_removed', [
                'product_id' => $item->product_id,
                'product_name' => $item->product->name,
                'quantity' => $item->quantity,
            ]);
            $item->delete();
            $cart->touch();
        });

        return redirect()->route('carts.show', $cart)->with('status', 'Item berhasil dihapus dari cart.');
    }

    public function updateItem(Request $request, Cart $cart, CartItem $item, CartAuditLogger $audit)
    {
        abort_unless($item->cart_id === $cart->id, 404);
        if (! $cart->isActive()) {
            return response()->json(['message' => 'Cart tidak aktif dan tidak dapat diubah.'], 422);
        }

        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1']]);
        $product = $item->product;
        $quantity = (int) $data['quantity'];

        if ($product->trashed() || $product->status !== 'active') {
            return response()->json(['message' => 'Produk tidak aktif. Hapus item ini dari cart.'], 422);
        }

        if ($quantity > $item->quantity && $quantity > $product->stock) {
            return response()->json(['message' => "Quantity melebihi stok tersedia ({$product->stock})."], 422);
        }

        $before = $item->quantity;
        DB::transaction(function () use ($item, $quantity, $cart, $audit, $product, $before) {
            $item->update(['quantity' => $quantity]);
            $cart->touch();
            $audit->record($cart, 'cart.item_quantity_updated', [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity_before' => $before,
                'quantity_after' => $quantity,
            ]);
        });

        return response()->json(['quantity' => $item->quantity, 'unit_price' => $product->effectivePrice()]);
    }

    public function destroy(Cart $cart, CartAuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($cart, $audit) {
            $cart->load(['customer', 'items.product']);
            $audit->record($cart, 'cart.deleted', [
                'customer_id' => $cart->customer_id,
                'customer_name' => $cart->customer->name,
                'customer_email' => $cart->customer->email,
                'items' => $cart->items->map(fn (CartItem $item) => [
                    'product_id' => $item->product_id,
                    'product_name' => $item->product->name,
                    'quantity' => $item->quantity,
                ])->all(),
            ]);
            $cart->delete();
        });

        return redirect()->route('carts.index')->with('status', 'Cart dan seluruh itemnya dihapus permanen.');
    }

    private function addProduct(Cart $cart, int $productId, int $quantity, CartAuditLogger $audit): void
    {
        $product = Product::query()->whereKey($productId)->lockForUpdate()->first();
        if (! $product || $product->status !== 'active') {
            throw ValidationException::withMessages(['product_id' => 'Produk harus tersedia dan berstatus aktif untuk ditambahkan.']);
        }

        $item = CartItem::query()->where('cart_id', $cart->id)->where('product_id', $product->id)->lockForUpdate()->first();
        $previousQuantity = $item?->quantity ?? 0;
        $newQuantity = ($item?->quantity ?? 0) + $quantity;
        if ($newQuantity > $product->stock) {
            throw ValidationException::withMessages(['quantity' => "Quantity total melebihi stok tersedia ({$product->stock})."]);
        }

        if ($item) {
            $item->update(['quantity' => $newQuantity]);
        } else {
            CartItem::create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => $quantity]);
        }
        $cart->touch();
        $audit->record($cart, 'cart.item_added', [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity_before' => $previousQuantity,
            'quantity_added' => $quantity,
            'quantity_after' => $newQuantity,
        ]);
    }

    private function availableProducts()
    {
        return Product::query()->where('status', 'active')->where('stock', '>', 0)->orderBy('name')->get();
    }
}
