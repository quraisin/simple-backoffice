<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductStockMovement;
use App\Services\ProductStockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class SampleProductSeeder extends Seeder
{
    /**
     * Seed ten sample products and download their images from Unsplash.
     */
    public function run(ProductStockService $stockService): void
    {
        $products = [
            ['Wireless Headphones', 'Audio', 1299000, 'Headphone nirkabel dengan suara jernih dan bantalan nyaman.', 'photo-1505740420928-5e560c06d30e', 'photo-1546435770-a3e426bf472b'],
            ['Everyday Sneakers', 'Footwear', 749000, 'Sneakers ringan untuk aktivitas sehari-hari.', 'photo-1542291026-7eec264c27ff', 'photo-1495555961986-6d4c1ecb7be3'],
            ['Classic Wristwatch', 'Accessories', 1899000, 'Jam tangan minimalis dengan desain klasik.', 'photo-1523275335684-37898b6baf30', 'photo-1524805444758-089113d48a6d'],
            ['Compact Digital Camera', 'Electronics', 4599000, 'Kamera ringkas untuk mengabadikan momen perjalanan.', 'photo-1516035069371-29a1b244cc32', 'photo-1502920917128-1aa500764cbd'],
            ['Daily Face Serum', 'Beauty', 189000, 'Serum wajah untuk melengkapi rutinitas perawatan harian.', 'photo-1608248543803-ba4f8c70ae0b', 'photo-1556228578-0d85b1a4d571'],
            ['Eau de Parfum', 'Beauty', 599000, 'Aroma segar dengan karakter hangat untuk digunakan sepanjang hari.', 'photo-1541643600914-78b084683601', 'photo-1594035910387-fea47794261f'],
            ['Urban Sunglasses', 'Accessories', 329000, 'Kacamata bergaya urban dengan lensa pelindung UV.', 'photo-1511499767150-a48a237f0083', 'photo-1572635196237-14b3f281503f'],
            ['Essential Cotton Tee', 'Apparel', 199000, 'Kaos katun lembut dengan potongan regular fit.', 'photo-1521572163474-6864f9cf17ab', 'photo-1503341504253-dff4815485f1'],
            ['Canvas Daypack', 'Bags', 459000, 'Tas harian ringan dengan ruang penyimpanan praktis.', 'photo-1553062407-98eeb64c6a62', 'photo-1622560480654-d96214fdc887'],
            ['Insulated Travel Tumbler', 'Home', 279000, 'Tumbler tahan panas dan dingin untuk menemani perjalanan.', 'photo-1602143407151-7111542de6e8', 'photo-1577937927133-66ef06acdf18'],
        ];

        foreach ($products as $index => [$name, $collection, $price, $description, $primaryPhoto, $galleryPhoto]) {
            $number = $index + 1;
            $sku = sprintf('SAMPLE-PRD-%03d', $number);
            $slug = Str::slug($name);
            $product = Product::withTrashed()->updateOrCreate(
                ['sku' => $sku],
                [
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $description,
                    'price' => $price,
                    'promo_price' => $number % 3 === 0 ? (int) ($price * 0.9) : null,
                    'status' => random_int(0, 1) === 1 ? 'active' : 'inactive',
                ],
            );

            if ($product->trashed()) {
                $product->restore();
            }

            $primaryPath = $this->downloadPhoto($primaryPhoto, "products/samples/{$sku}-primary.jpg");
            $galleryPath = $this->downloadPhoto($galleryPhoto, "products/samples/{$sku}-gallery-1.jpg");

            ProductImage::updateOrCreate(
                ['product_id' => $product->id, 'role' => 'primary'],
                ['path' => $primaryPath, 'sort_order' => 0],
            );
            ProductImage::updateOrCreate(
                ['product_id' => $product->id, 'role' => 'gallery', 'sort_order' => 1],
                ['path' => $galleryPath, 'sort_order' => 1],
            );

            $hasSeededStock = ProductStockMovement::query()
                ->where('product_id', $product->id)
                ->where('source_type', 'sample_seed')
                ->exists();

            if (! $hasSeededStock) {
                $stockService->adjust($product, random_int(8, 60), sourceType: 'sample_seed', sourceId: $product->id, note: "Initial stock for {$collection} sample");
            }
        }
    }

    private function downloadPhoto(string $photoId, string $path): string
    {
        if (Storage::disk('public')->exists($path)) {
            return $path;
        }

        $url = "https://images.unsplash.com/{$photoId}?auto=format&fit=crop&w=900&h=900&q=72&fm=jpg";
        $response = Http::timeout(30)->retry(2, 500)->get($url);

        if (! $response->successful() || ! str_starts_with((string) $response->header('Content-Type'), 'image/')) {
            throw new RuntimeException("Unable to download sample product image: {$photoId}");
        }

        $image = imagecreatefromstring($response->body());
        if ($image === false) {
            throw new RuntimeException("Downloaded sample product image is invalid: {$photoId}");
        }

        $width = imagesx($image);
        $height = imagesy($image);
        imagedestroy($image);

        if ($width < 500 || $height < 500 || strlen($response->body()) > 500 * 1024) {
            throw new RuntimeException("Downloaded sample product image does not meet the configured image limits: {$photoId}");
        }

        Storage::disk('public')->put($path, $response->body());

        return $path;
    }
}
