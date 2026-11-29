<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerAudit;
use App\Services\CustomerAuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $query = Customer::query()->withCount('carts');
        if ($request->query('deleted') === 'only') $query->onlyTrashed();
        elseif ($request->query('deleted') === 'all') $query->withTrashed();

        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn (Builder $builder) => $builder
                ->where('name', 'ilike', "%{$search}%")
                ->orWhere('email', 'ilike', "%{$search}%")
                ->orWhere('phone_number', 'ilike', "%{$search}%"));
        }

        return view('customers.index', [
            'customers' => $query->latest('created_at')->latest('id')->paginate(10)->withQueryString(),
            'filters' => $request->only(['search', 'deleted']),
        ]);
    }

    public function create(): View
    {
        return view('customers.create', ['customer' => null]);
    }

    public function store(Request $request, CustomerAuditLogger $audit): RedirectResponse
    {
        $data = $this->validatedCustomer($request);
        $customer = DB::transaction(function () use ($data, $audit) {
            $customer = Customer::create($data);
            $audit->record($customer, $customer->id, 'customer.created', $this->snapshot($customer));
            return $customer;
        });

        return redirect()->route('customers.show', $customer)->with('status', 'Customer berhasil dibuat.');
    }

    public function show(Customer $customer): View
    {
        return view('customers.show', [
            'customer' => $customer,
            'carts' => $customer->carts()->withCount('items')->latest()->paginate(10)->withQueryString(),
            'orders' => $customer->orders()->latest()->paginate(10, ['*'], 'orders_page')->withQueryString(),
            'audits' => $customer->audits()->with('actor')->paginate(10, ['*'], 'audit_page')->withQueryString(),
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer, CustomerAuditLogger $audit): RedirectResponse
    {
        $data = $this->validatedCustomer($request, $customer);
        $before = $this->snapshot($customer);
        DB::transaction(function () use ($customer, $data, $before, $audit) {
            $customer->update($data);
            $after = $this->snapshot($customer->fresh());
            if ($before !== $after) $audit->record($customer, $customer->id, 'customer.updated', ['before' => $before, 'after' => $after]);
        });

        return redirect()->route('customers.show', $customer)->with('status', 'Customer berhasil diperbarui.');
    }

    public function destroy(Customer $customer, CustomerAuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($customer, $audit) {
            $snapshot = $this->snapshot($customer);
            $cartIds = $customer->carts()->pluck('id')->all();
            $customer->delete();
            $audit->record($customer, $customer->id, 'customer.deleted', ['before' => $snapshot, 'cart_ids' => $cartIds]);
        });

        return redirect()->route('customers.index')->with('status', 'Customer dihapus. Data cart dan order tetap dipertahankan.');
    }

    public function restore(int $customer, CustomerAuditLogger $audit): RedirectResponse
    {
        $record = Customer::onlyTrashed()->findOrFail($customer);
        $record->restore();
        $audit->record($record, $record->id, 'customer.restored', $this->snapshot($record));
        return redirect()->route('customers.show', $record)->with('status', 'Customer berhasil dipulihkan.');
    }

    public function audits(Request $request): View
    {
        $query = CustomerAudit::query()->with(['actor', 'customer'])->latest();
        if ($search = trim((string) $request->query('search'))) {
            $query->where('event', 'ilike', "%{$search}%")
                ->orWhereRaw('CAST(customer_reference AS TEXT) ILIKE ?', ["%{$search}%"])
                ->orWhereHas('customer', fn (Builder $customer) => $customer->where('name', 'ilike', "%{$search}%")->orWhere('email', 'ilike', "%{$search}%"));
        }
        return view('customers.audit', ['audits' => $query->paginate(20)->withQueryString(), 'search' => $request->query('search')]);
    }

    private function validatedCustomer(Request $request, ?Customer $customer = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('customers', 'email')->ignore($customer?->id)],
            'phone_number' => ['required', 'string', 'max:32'],
        ]);
    }

    private function snapshot(Customer $customer): array
    {
        return $customer->only(['name', 'email', 'phone_number']);
    }
}
