<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductAudit;
use App\Models\ProductImage;
use App\Models\ProductStockMovement;
use App\Services\ProductAuditLogger;
use App\Services\ProductCategoryAuditLogger;
use App\Services\ProductStockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::query()->with('images');

        if ($request->query('deleted') === 'only') {
            $query->onlyTrashed();
        } elseif ($request->query('deleted') === 'all') {
            $query->withTrashed();
        }

        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn (Builder $builder) => $builder
                ->where('name', 'ilike', "%{$search}%")
                ->orWhere('status', 'ilike', "%{$search}%"));
        }

        if (in_array($request->query('status'), ['active', 'inactive'], true)) {
            $query->where('status', $request->query('status'));
        }

        $sort = $request->query('sort', 'created_at');
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';
        $query->orderBy(in_array($sort, ['name', 'stock', 'price', 'promo_price', 'status', 'created_at'], true) ? $sort : 'created_at', $direction);

        return view('products.index', [
            'products' => $query->paginate(10)->withQueryString(),
            'filters' => $request->only(['search', 'status', 'deleted', 'sort', 'direction']),
        ]);
    }

    public function create(): View
    {
        return view('products.create', ['categories' => $this->categoryOptions()]);
    }

    public function store(Request $request, ProductAuditLogger $audit, ProductCategoryAuditLogger $categoryAudit): RedirectResponse
    {
        $data = $this->validatedProduct($request, creating: true);
        $categoryIds = $this->validatedCategoryIds($request);
        $gallery = $request->file('gallery_images', []);

        $product = DB::transaction(function () use ($data, $categoryIds, $request, $gallery, $audit, $categoryAudit) {
            $product = $this->createProductRecord($data);
            $product->update(['sku' => $data['sku'] ?: $this->skuFor($product->id)]);
            $this->storeImages($product, $request->file('primary_image'), $gallery);
            if ($categoryIds !== null) {
                $product->categories()->sync($categoryIds);
                if ($categoryIds !== []) {
                    $audit->record($product, 'product.categories_updated', ['before' => [], 'after' => $categoryIds]);
                    foreach (ProductCategory::whereIn('id', $categoryIds)->get() as $category) {
                        $categoryAudit->record($category, 'product-category.products_updated', ['product_id' => $product->id, 'change' => 'attached']);
                    }
                }
            }
            $audit->record($product, 'product.created', $this->snapshot($product));

            return $product;
        });

        return redirect()->route('products.show', $product)->with('status', 'Produk berhasil dibuat.');
    }

    public function show(Product $product): View
    {
        $product->load(['images', 'categories.parent']);

        return view('products.show', [
            'product' => $product,
            'audits' => ProductAudit::query()->where('product_id', $product->id)->with('actor')->latest()->paginate(10),
            'stockMovements' => ProductStockMovement::query()->where('product_id', $product->id)->with('actor')->latest()->paginate(10, ['*'], 'stock_page'),
        ]);
    }

    public function edit(Product $product): View
    {
        $product->load(['images', 'categories']);

        return view('products.edit', ['product' => $product, 'categories' => $this->categoryOptions()]);
    }

    public function update(Request $request, Product $product, ProductAuditLogger $audit, ProductCategoryAuditLogger $categoryAudit): RedirectResponse
    {
        $data = $this->validatedProduct($request, $product);
        $categoryIds = $this->validatedCategoryIds($request);
        $galleryFiles = $request->file('gallery_images', []);
        $removeIds = $request->input('remove_gallery_ids', []);
        $galleryCount = $product->images()->where('role', 'gallery')->count();
        $ownedRemoveCount = $product->images()->where('role', 'gallery')->whereIn('id', $removeIds)->count();
        $remainingGalleryCount = $galleryCount - $ownedRemoveCount;

        if ($remainingGalleryCount + count($galleryFiles) > 3) {
            throw ValidationException::withMessages([
                'gallery_images' => 'Maksimal tiga gambar galeri. Hapus gambar lama sebelum menambahkan gambar baru.',
            ]);
        }

        $before = $this->snapshot($product->load('images'));

        DB::transaction(function () use ($data, $categoryIds, $product, $request, $galleryFiles, $removeIds, $audit, $categoryAudit, $before) {
            $beforeCategoryIds = $categoryIds !== null ? $product->categories()->pluck('product_categories.id')->all() : null;
            $product->update([
                'sku' => $data['sku'] ?: $product->sku,
                'name' => $data['name'],
                'slug' => $data['slug'],
                'description' => $data['description'] ?? null,
                'price' => $data['price'],
                'promo_price' => $data['promo_price'] ?? null,
                'status' => $data['status'],
            ]);

            if ($request->hasFile('primary_image')) {
                $this->storeImages($product, $request->file('primary_image'), []);
            }

            if ($removeIds !== []) {
                $product->images()->where('role', 'gallery')->whereIn('id', $removeIds)->delete();
            }

            if ($galleryFiles !== []) {
                $this->storeImages($product, null, $galleryFiles);
            }

            if ($categoryIds !== null) {
                $product->categories()->sync($categoryIds);
                sort($beforeCategoryIds);
                $afterCategoryIds = $categoryIds;
                sort($afterCategoryIds);
                if ($beforeCategoryIds !== $afterCategoryIds) {
                    $audit->record($product, 'product.categories_updated', ['before' => $beforeCategoryIds, 'after' => $afterCategoryIds]);

                    foreach (array_diff($beforeCategoryIds, $afterCategoryIds) as $categoryId) {
                        $category = ProductCategory::find($categoryId);
                        if ($category) {
                            $categoryAudit->record($category, 'product-category.products_updated', ['product_id' => $product->id, 'change' => 'detached']);
                        }
                    }

                    foreach (array_diff($afterCategoryIds, $beforeCategoryIds) as $categoryId) {
                        $category = ProductCategory::find($categoryId);
                        if ($category) {
                            $categoryAudit->record($category, 'product-category.products_updated', ['product_id' => $product->id, 'change' => 'attached']);
                        }
                    }
                }
            }

            $after = $this->snapshot($product->fresh('images'));
            if ($before !== $after) {
                $audit->record($product, 'product.updated', ['before' => $before, 'after' => $after]);
            }

            if ($before['price'] !== $after['price'] || $before['promo_price'] !== $after['promo_price']) {
                $audit->record($product, 'product.price_updated', [
                    'before' => ['price' => $before['price'], 'promo_price' => $before['promo_price']],
                    'after' => ['price' => $after['price'], 'promo_price' => $after['promo_price']],
                ]);
            }

            if ($before['status'] !== $after['status']) {
                $audit->record($product, 'product.status_updated', ['before' => $before['status'], 'after' => $after['status']]);
            }
        });

        return redirect()->route('products.show', $product)->with('status', 'Produk berhasil diperbarui.');
    }

    public function status(Request $request, Product $product, ProductAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'inactive'])]]);
        $before = $product->status;
        $product->update(['status' => $data['status']]);

        if ($before !== $product->status) {
            $audit->record($product, 'product.status_updated', ['before' => $before, 'after' => $product->status]);
        }

        return back()->with('status', 'Status produk diperbarui.');
    }

    public function adjustStock(Request $request, Product $product, ProductStockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'movement' => ['required', Rule::in(['in', 'out'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $delta = $data['movement'] === 'in' ? (int) $data['quantity'] : -((int) $data['quantity']);
        $stock->adjust($product, $delta, $request->user(), note: $data['note'] ?? null);

        return back()->with('status', 'Stok berhasil diperbarui.');
    }

    public function duplicate(Product $product, ProductAuditLogger $audit, ProductCategoryAuditLogger $categoryAudit): RedirectResponse
    {
        $copy = DB::transaction(function () use ($product, $audit, $categoryAudit) {
            $copyName = $this->uniqueCopyName($product->name);
            $copy = $this->createProductRecord([
                'name' => $copyName,
                'slug' => $this->uniqueSlug($copyName),
                'description' => $product->description,
                'price' => $product->price,
                'promo_price' => $product->promo_price,
                'status' => 'inactive',
                'sku' => null,
            ]);
            $copy->update(['sku' => $this->skuFor($copy->id)]);

            foreach ($product->images as $image) {
                $copy->images()->create([
                    'path' => $image->path,
                    'role' => $image->role,
                    'sort_order' => $image->sort_order,
                ]);
            }

            $categoryIds = $product->categories()->pluck('product_categories.id')->all();
            $copy->categories()->sync($categoryIds);
            foreach (ProductCategory::whereIn('id', $categoryIds)->get() as $category) {
                $categoryAudit->record($category, 'product-category.products_updated', ['product_id' => $copy->id, 'change' => 'attached', 'source' => 'product_duplicated']);
            }

            $audit->record($copy, 'product.duplicated', ['source_product_id' => $product->id]);

            return $copy;
        });

        return redirect()->route('products.edit', $copy)->with('status', 'Produk berhasil diduplikasi. Periksa stok, gambar, dan detail produk baru.');
    }

    public function destroy(Product $product, ProductAuditLogger $audit): RedirectResponse
    {
        $audit->record($product, 'product.deleted', $this->snapshot($product->load('images')));
        $product->delete();

        return redirect()->route('products.index')->with('status', 'Produk dipindahkan ke daftar terhapus.');
    }

    public function restore(int $product, ProductAuditLogger $audit): RedirectResponse
    {
        $record = Product::onlyTrashed()->findOrFail($product);
        $record->restore();
        $audit->record($record, 'product.restored', $this->snapshot($record->load('images')));

        return redirect()->route('products.show', $record)->with('status', 'Produk berhasil dipulihkan.');
    }

    public function audits(Request $request): View
    {
        $query = ProductAudit::query()->with(['actor', 'product'])->latest();
        if ($search = trim((string) $request->query('search'))) {
            $query->where('event', 'ilike', "%{$search}%")
                ->orWhereHas('product', fn (Builder $product) => $product->where('name', 'ilike', "%{$search}%"));
        }

        return view('products.audit', ['audits' => $query->paginate(20)->withQueryString(), 'search' => $request->query('search')]);
    }

    public function import(Request $request, ProductAuditLogger $audit, ProductStockService $stock): RedirectResponse
    {
        $data = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:20480']]);
        $handle = fopen($data['file']->getRealPath(), 'r');
        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'File CSV tidak dapat dibaca.']);
        }

        $header = fgetcsv($handle, null, ',', '"', '');
        if (! is_array($header)) {
            fclose($handle);
            throw ValidationException::withMessages(['file' => 'CSV harus memiliki header.']);
        }

        $header = array_map(fn ($value) => strtolower(trim(ltrim((string) $value, "\xEF\xBB\xBF"))), $header);
        if (! in_array('name', $header, true) || ! in_array('price', $header, true)) {
            fclose($handle);
            throw ValidationException::withMessages(['file' => 'Header CSV wajib menyertakan name dan price.']);
        }

        $imported = 0;
        $errors = [];
        $errorCount = 0;
        $recordError = function (string $message) use (&$errors, &$errorCount): void {
            $errorCount++;
            if (count($errors) < 50) {
                $errors[] = $message;
            }
        };
        $rowNumber = 1;

        while (($values = fgetcsv($handle, null, ',', '"', '')) !== false) {
            $rowNumber++;
            if (count(array_filter($values, fn ($value) => $value !== null && trim((string) $value) !== '')) === 0) {
                continue;
            }

            if (count($values) !== count($header)) {
                $recordError("Baris {$rowNumber}: jumlah kolom tidak sesuai header.");
                continue;
            }

            $row = array_combine($header, $values);
            foreach (['name', 'sku', 'slug', 'description', 'price', 'promo_price', 'stock', 'status'] as $field) {
                if (array_key_exists($field, $row)) {
                    $row[$field] = trim((string) $row[$field]);
                    if ($row[$field] === '') {
                        $row[$field] = null;
                    }
                }
            }
            $validator = Validator::make($row, [
                'name' => ['required', 'string', 'max:255', 'unique:products,name'],
                'sku' => ['nullable', 'string', 'max:64', 'unique:products,sku'],
                'slug' => ['nullable', 'string', 'max:255', 'unique:products,slug'],
                'description' => ['nullable', 'string'],
                'price' => ['required', 'integer', 'min:0', 'max:1000000000'],
                'promo_price' => ['nullable', 'integer', 'min:0', 'lt:price'],
                'stock' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
                'status' => ['nullable', Rule::in(['active', 'inactive'])],
            ]);

            if ($validator->fails()) {
                $recordError("Baris {$rowNumber}: ".implode(' ', $validator->errors()->all()));
                continue;
            }

            try {
                DB::transaction(function () use ($row, $audit, $stock) {
                    $product = $this->createProductRecord([
                        'name' => $row['name'],
                        'slug' => ($row['slug'] ?? null) ?: $this->uniqueSlug($row['name']),
                        'description' => $row['description'] ?? null,
                        'price' => (int) $row['price'],
                        'promo_price' => ($row['promo_price'] ?? '') !== '' ? (int) $row['promo_price'] : null,
                        'status' => ($row['status'] ?? null) ?: 'inactive',
                        'sku' => ($row['sku'] ?? '') !== '' ? $row['sku'] : null,
                    ]);
                    $product->update(['sku' => $product->sku ?: $this->skuFor($product->id)]);
                    $audit->record($product, 'product.created', $this->snapshot($product) + ['source' => 'csv_import']);

                    $initialStock = (int) ($row['stock'] ?? 0);
                    if ($initialStock > 0) {
                        $stock->adjust($product, $initialStock, request()->user(), 'csv_import', $product->id, 'Initial stock from CSV import');
                    }
                });
                $imported++;
            } catch (\Throwable $exception) {
                report($exception);
                $recordError("Baris {$rowNumber}: data tidak dapat disimpan.");
            }
        }

        fclose($handle);

        return redirect()->route('products.index')
            ->with('status', "Import selesai: {$imported} produk berhasil, {$errorCount} baris gagal.")
            ->with('import_errors', $errorCount > 50 ? [...$errors, 'Hanya 50 kesalahan pertama yang ditampilkan.'] : $errors);
    }

    public function export(): StreamedResponse
    {
        $filename = 'products-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['sku', 'name', 'slug', 'description', 'price', 'promo_price', 'stock', 'status'], ',', '"', '');
            Product::query()->orderBy('id')->chunk(500, function ($products) use ($output) {
                foreach ($products as $product) {
                    fputcsv($output, [$product->sku, $product->name, $product->slug, $product->description, $product->price, $product->promo_price, $product->stock, $product->status], ',', '"', '');
                }
            });
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validatedProduct(Request $request, ?Product $product = null, bool $creating = false): array
    {
        $data = $request->validate([
            'sku' => ['nullable', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($product?->id)],
            'name' => ['required', 'string', 'max:255', Rule::unique('products', 'name')->ignore($product?->id)],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($product?->id)],
            'description' => ['nullable', 'string', 'max:10000'],
            'price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'promo_price' => ['nullable', 'integer', 'min:0', 'lt:price'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'primary_image' => [$creating ? 'required' : 'nullable', 'image', 'mimes:webp,jpg,jpeg,png', 'max:500', 'dimensions:min_width=500,min_height=500,ratio=1'],
            'gallery_images' => ['sometimes', 'array', 'max:3'],
            'gallery_images.*' => ['image', 'mimes:webp,jpg,jpeg,png', 'max:500', 'dimensions:min_width=500,min_height=500,ratio=1'],
            'remove_gallery_ids' => ['sometimes', 'array'],
            'remove_gallery_ids.*' => ['integer'],
        ]);

        if (blank($data['slug'] ?? null)) {
            $data['slug'] = $this->uniqueSlug($data['name'], $product?->id);
        }

        return $data;
    }

    /** @return array<int, int>|null Null means the current user cannot manage category relations. */
    private function validatedCategoryIds(Request $request): ?array
    {
        if (! $request->user()?->can('product-categories.view')) {
            if ($request->exists('categories')) {
                abort(403);
            }

            return null;
        }

        $data = $request->validate([
            'categories' => ['sometimes', 'array'],
            'categories.*' => [
                'integer',
                Rule::exists('product_categories', 'id')->whereNull('deleted_at'),
            ],
        ]);

        return array_map('intval', $data['categories'] ?? []);
    }

    private function categoryOptions()
    {
        if (! auth()->user()?->can('product-categories.view')) {
            return collect();
        }

        return ProductCategory::query()->with('children')->whereNull('parent_id')->orderBy('name')->get();
    }

    private function createProductRecord(array $data): Product
    {
        $product = Product::create([
            'sku' => $data['sku'] ?: 'TMP-'.Str::ulid(),
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'promo_price' => $data['promo_price'] ?? null,
            'stock' => 0,
            'status' => $data['status'] ?? 'inactive',
        ]);

        return $product;
    }

    /** @param array<int, UploadedFile> $gallery */
    private function storeImages(Product $product, ?UploadedFile $primary, array $gallery): void
    {
        if ($primary) {
            $path = $primary->store('products', 'public');
            $product->images()->updateOrCreate(['role' => 'primary'], ['path' => $path, 'sort_order' => 0]);
        }

        $order = (int) $product->images()->where('role', 'gallery')->max('sort_order');
        foreach ($gallery as $image) {
            $product->images()->create([
                'path' => $image->store('products', 'public'),
                'role' => 'gallery',
                'sort_order' => ++$order,
            ]);
        }
    }

    private function skuFor(int $id): string
    {
        return 'PRD-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $suffix = 2;

        while (Product::withTrashed()->where('slug', $slug)->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function uniqueCopyName(string $name): string
    {
        $suffix = 1;
        do {
            $copyName = mb_substr($name, 0, 240).' (Copy '.$suffix++.')';
        } while (Product::withTrashed()->where('name', $copyName)->exists());

        return $copyName;
    }

    /** @return array<string, mixed> */
    private function snapshot(Product $product): array
    {
        return [
            'sku' => $product->sku,
            'name' => $product->name,
            'slug' => $product->slug,
            'description' => $product->description,
            'price' => $product->price,
            'promo_price' => $product->promo_price,
            'stock' => $product->stock,
            'status' => $product->status,
            'images' => $product->images->map(fn (ProductImage $image) => ['path' => $image->path, 'role' => $image->role, 'sort_order' => $image->sort_order])->values()->all(),
        ];
    }
}
