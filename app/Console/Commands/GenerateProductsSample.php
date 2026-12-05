<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\ProductStockService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GenerateProductsSample extends Command
{
    protected $signature = 'dashboard:generate-products-sample
        {--products=10 : Number of sample products to create (1-1000)}';

    protected $description = 'Generate sample products for dashboard and catalog data';

    public function handle(ProductStockService $stockService): int
    {
        $productCount = filter_var($this->option('products'), FILTER_VALIDATE_INT);
        if ($productCount === false || $productCount < 1 || $productCount > 1000) {
            $this->error('Option --products must be an integer between 1 and 1000.');

            return self::FAILURE;
        }

        $categories = ProductCategory::query()->orderBy('id')->get();
        if ($categories->isEmpty()) {
            $this->error('No active product categories found. Generate sample categories first with: php artisan dashboard:generate-product-categories-sample');

            return self::FAILURE;
        }

        $productCodes = [];
        while (count($productCodes) < $productCount) {
            $code = (string) random_int(10000, 99999);
            $sku = "SAMPLE-PRD-{$code}";

            if (! in_array($code, $productCodes, true) && ! Product::withTrashed()->where('sku', $sku)->exists()) {
                $productCodes[] = $code;
            }
        }

        $productTypes = [
            'Wireless Headphones',
            'Everyday Backpack',
            'Classic Wristwatch',
            'Travel Tumbler',
            'Cotton T-Shirt',
            'Desk Lamp',
            'Ceramic Mug',
            'Running Shoes',
            'Digital Camera',
            'Sunglasses',
        ];

        $productOffset = Product::withTrashed()->count();

        DB::transaction(function () use ($productCodes, $productTypes, $stockService, $categories, $productOffset): void {
            foreach ($productCodes as $index => $code) {
                $name = $productTypes[array_rand($productTypes)]." {$code}";
                $price = random_int(5_000, 5_000_000);
                $promoPrice = random_int(1, 4) === 1 ? random_int((int) ($price * 0.7), $price - 1) : null;
                $product = Product::create([
                    'sku' => "SAMPLE-PRD-{$code}",
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'description' => "Sample product generated for catalog testing: {$name}.",
                    'price' => $price,
                    'promo_price' => $promoPrice,
                    'stock' => 0,
                    'status' => 'active',
                ]);

                $categoryCount = $categories->count();
                $productCategoryIndex = $productOffset + $index;
                $categoryIds = [
                    $categories[$productCategoryIndex % $categoryCount]->id,
                    $categories[($productCategoryIndex + 5) % $categoryCount]->id,
                ];
                $product->categories()->syncWithoutDetaching($categoryIds);

                $stockService->adjust(
                    $product,
                    random_int(8, 60),
                    sourceType: 'sample_command',
                    sourceId: $product->id,
                    note: 'Initial stock for generated sample product',
                );
            }
        });

        $this->info("Generated {$productCount} active sample products with initial stock.");
        $this->comment('Products use unique SAMPLE-PRD SKUs and are linked to categories using the ProductCategorySeeder rules. Product images were not generated.');

        return self::SUCCESS;
    }
}
