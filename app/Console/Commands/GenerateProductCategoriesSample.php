<?php

namespace App\Console\Commands;

use Database\Seeders\ProductCategorySeeder;
use Illuminate\Console\Command;

class GenerateProductCategoriesSample extends Command
{
    protected $signature = 'dashboard:generate-product-categories-sample';

    protected $description = 'Generate sample product categories';

    public function handle(): int
    {
        $exitCode = $this->call('db:seed', [
            '--class' => ProductCategorySeeder::class,
            '--force' => true,
        ]);

        if ($exitCode !== self::SUCCESS) {
            return $exitCode;
        }

        $this->info('Generated or restored 12 sample product categories. Existing products were linked to categories using the category seeder rules.');

        return self::SUCCESS;
    }
}
