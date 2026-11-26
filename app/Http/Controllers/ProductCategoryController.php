<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;
use App\Models\ProductCategoryAudit;
use App\Services\ProductCategoryAuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = ProductCategory::query()->with('parent')->withCount(['products', 'children']);

        if ($request->query('deleted') === 'only') {
            $query->onlyTrashed();
        } elseif ($request->query('deleted') === 'all') {
            $query->withTrashed();
        }

        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn (Builder $builder) => $builder
                ->where('name', 'ilike', "%{$search}%")
                ->orWhere('slug', 'ilike', "%{$search}%"));
        }

        $query->orderByRaw('parent_id NULLS FIRST')->orderBy('name');

        return view('product-categories.index', [
            'categories' => $query->paginate(10)->withQueryString(),
            'filters' => $request->only(['search', 'deleted']),
        ]);
    }

    public function create(): View
    {
        return view('product-categories.create', ['parents' => $this->availableParents()]);
    }

    public function store(Request $request, ProductCategoryAuditLogger $audit): RedirectResponse
    {
        $data = $this->validatedCategory($request);
        $category = DB::transaction(function () use ($data, $audit) {
            $category = ProductCategory::create($data);
            $audit->record($category, 'product-category.created', $this->snapshot($category));

            return $category;
        });

        return redirect()->route('product-categories.show', $category)->with('status', 'Kategori berhasil dibuat.');
    }

    public function show(ProductCategory $productCategory): View
    {
        $productCategory->load(['parent', 'children']);

        return view('product-categories.show', [
            'category' => $productCategory,
            'products' => $productCategory->products()->with('images')->paginate(10),
            'audits' => ProductCategoryAudit::query()->where('product_category_id', $productCategory->id)->with('actor')->latest()->paginate(10, ['*'], 'audit_page'),
        ]);
    }

    public function edit(ProductCategory $productCategory): View
    {
        return view('product-categories.edit', [
            'category' => $productCategory,
            'parents' => $this->availableParents($productCategory),
        ]);
    }

    public function update(Request $request, ProductCategory $productCategory, ProductCategoryAuditLogger $audit): RedirectResponse
    {
        $data = $this->validatedCategory($request, $productCategory);
        $before = $this->snapshot($productCategory->load('parent'));

        DB::transaction(function () use ($data, $productCategory, $audit, $before) {
            $productCategory->update($data);
            $after = $this->snapshot($productCategory->fresh('parent'));

            if ($before !== $after) {
                $audit->record($productCategory, 'product-category.updated', ['before' => $before, 'after' => $after]);
            }

            if ($before['parent_id'] !== $after['parent_id']) {
                $audit->record($productCategory, 'product-category.parent_updated', [
                    'before' => $before['parent_id'],
                    'after' => $after['parent_id'],
                ]);
            }
        });

        return redirect()->route('product-categories.show', $productCategory)->with('status', 'Kategori berhasil diperbarui.');
    }

    public function destroy(ProductCategory $productCategory, ProductCategoryAuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($productCategory, $audit) {
            $before = $this->snapshot($productCategory->load('parent'));
            $children = $productCategory->children()->withTrashed()->get();

            foreach ($children as $child) {
                $beforeParentId = $child->parent_id;
                $child->update(['parent_id' => null]);
                $audit->record($child, 'product-category.parent_updated', ['before' => $beforeParentId, 'after' => null, 'reason' => 'parent_deleted']);
            }

            if ($productCategory->parent_id !== null) {
                $parentId = $productCategory->parent_id;
                $productCategory->update(['parent_id' => null]);
                $audit->record($productCategory, 'product-category.parent_updated', ['before' => $parentId, 'after' => null, 'reason' => 'category_deleted']);
            }

            $productIds = DB::table('product_category')
                ->where('product_category_id', $productCategory->id)
                ->orderBy('product_id')
                ->pluck('product_id')
                ->all();
            $productCategory->products()->detach();
            $productCategory->delete();
            $audit->record($productCategory, 'product-category.deleted', [
                'before' => $before,
                'detached_product_ids' => $productIds,
                'promoted_child_ids' => $children->pluck('id')->all(),
            ]);
        });

        return redirect()->route('product-categories.index')->with('status', 'Kategori dihapus dan relasi produknya dilepas.');
    }

    public function restore(int $productCategory, ProductCategoryAuditLogger $audit): RedirectResponse
    {
        $category = ProductCategory::onlyTrashed()->findOrFail($productCategory);
        $category->restore();
        $audit->record($category, 'product-category.restored', $this->snapshot($category->load('parent')));

        return redirect()->route('product-categories.show', $category)->with('status', 'Kategori berhasil dipulihkan. Relasi produk yang sebelumnya dilepas tidak dipulihkan.');
    }

    public function audits(Request $request): View
    {
        $query = ProductCategoryAudit::query()->with(['actor', 'category'])->latest();

        if ($search = trim((string) $request->query('search'))) {
            $query->where('event', 'ilike', "%{$search}%")
                ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'ilike', "%{$search}%"));
        }

        return view('product-categories.audit', [
            'audits' => $query->paginate(20)->withQueryString(),
            'search' => $request->query('search'),
        ]);
    }

    private function validatedCategory(Request $request, ?ProductCategory $category = null): array
    {
        if (filled($request->input('slug'))) {
            $request->merge(['slug' => Str::slug((string) $request->input('slug'))]);
        }

        $parentRule = Rule::exists('product_categories', 'id')->whereNull('deleted_at')->whereNull('parent_id');
        if ($category) {
            $parentRule->whereNot('id', $category->id);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('product_categories', 'name')->ignore($category?->id)],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('product_categories', 'slug')->ignore($category?->id)],
            'parent_id' => ['nullable', 'integer', $parentRule],
        ]);

        if ($category?->children()->withTrashed()->exists() && filled($data['parent_id'] ?? null)) {
            throw ValidationException::withMessages(['parent_id' => 'Kategori yang sudah memiliki child tidak dapat dijadikan child kategori lain.']);
        }

        $data['slug'] = blank($data['slug'] ?? null)
            ? $this->uniqueSlug($data['name'], $category?->id)
            : Str::slug($data['slug']);

        return $data;
    }

    private function availableParents(?ProductCategory $category = null)
    {
        return ProductCategory::query()
            ->whereNull('parent_id')
            ->when($category, fn (Builder $query) => $query->whereKeyNot($category->id))
            ->orderBy('name')
            ->get();
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $suffix = 2;

        while (ProductCategory::withTrashed()->where('slug', $slug)->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /** @return array<string, mixed> */
    private function snapshot(ProductCategory $category): array
    {
        return [
            'name' => $category->name,
            'slug' => $category->slug,
            'parent_id' => $category->parent_id,
            'parent_name' => $category->parent?->name,
        ];
    }
}
