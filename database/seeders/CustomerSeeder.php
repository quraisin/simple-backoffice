<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        for ($index = 0; $index < 10; $index++) {
            $customer = Customer::withTrashed()->updateOrCreate(
                ['email' => 'customer'.($index + 1).'@example.test'],
                [
                    'name' => fake()->name(),
                    'phone_number' => '+628'.random_int(1000000000, 9999999999),
                ],
            );

            if ($customer->trashed()) {
                $customer->restore();
            }
        }
    }
}
