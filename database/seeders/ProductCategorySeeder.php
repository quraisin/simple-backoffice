<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

class ProductCategorySeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            'Electronics' => ['Audio', 'Photography', 'Computer Accessories'],
            'Fashion' => ['Clothing', 'Footwear', 'Bags'],
            'Home & Lifestyle' => ['Kitchen', 'Personal Care', 'Travel'],
        ];

        $categories = collect();
        foreach ($tree as $parentName => $children) {
            $parent = ProductCategory::withTrashed()->updateOrCreate(
                ['slug' => str($parentName)->slug()->toString()],
                ['name' => $parentName, 'parent_id' => null],
            );
            if ($parent->trashed()) {
                $parent->restore();
            }
            $categories->push($parent);

            foreach ($children as $childName) {
                $child = ProductCategory::withTrashed()->updateOrCreate(
                    ['slug' => str($childName)->slug()->toString()],
                    ['name' => $childName, 'parent_id' => $parent->id],
                );
                if ($child->trashed()) {
                    $child->restore();
                }
                $categories->push($child);
            }
        }

        $categories = $categories->values();
        Product::withTrashed()->orderBy('id')->get()->each(function (Product $product, int $index) use ($categories) {
            $first = $categories[$index % $categories->count()];
            $second = $categories[($index + 5) % $categories->count()];
            $product->categories()->syncWithoutDetaching([$first->id, $second->id]);
        });
    }
}
