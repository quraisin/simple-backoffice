<?php

namespace App\Console\Commands;

use App\Models\Cart;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class GenerateDashboardSampleData extends Command
{
    protected $signature = 'dashboard:generate-sample-data
        {--customers=50 : Number of sample customers to create}
        {--from=2026-10-20 : First inclusive created_at date}
        {--to=2026-10-30 : Last inclusive created_at date}';

    protected $description = 'Generate synthetic customers, carts, and orders for dashboard statistics';

    public function handle(): int
    {
        $customerCount = filter_var($this->option('customers'), FILTER_VALIDATE_INT);
        if ($customerCount === false || $customerCount < 1 || $customerCount > 1000) {
            $this->error('Option --customers must be an integer between 1 and 1000.');
            return self::FAILURE;
        }

        try {
            $from = CarbonImmutable::parse($this->option('from'), config('app.timezone'))->startOfDay();
            $to = CarbonImmutable::parse($this->option('to'), config('app.timezone'))->endOfDay();
        } catch (\Throwable) {
            $this->error('Options --from and --to must be valid dates in YYYY-MM-DD format.');
            return self::FAILURE;
        }

        if ($from->toDateString() !== $this->option('from') || $to->toDateString() !== $this->option('to') || $from->greaterThan($to)) {
            $this->error('Use valid YYYY-MM-DD dates and ensure --from is on or before --to.');
            return self::FAILURE;
        }

        $emailPrefix = 'dashstat-'.$from->format('Ym').'-';
        if (Customer::withTrashed()->where('email', 'like', $emailPrefix.'%'.'@example.test')->exists()) {
            $this->error('Dashboard sample data for this month already exists. No records were changed.');
            $this->line('Use a different --from month only if you need a separate dataset.');
            return self::FAILURE;
        }

        $products = Product::query()->where('status', 'active')->orderBy('id')->get();
        if ($products->isEmpty()) {
            $this->error('No active products are available. Create or activate products before generating sample carts and orders.');
            return self::FAILURE;
        }

        $cartCount = 0;
        $orderCount = 0;
        $deletedCustomerCount = 0;

        try {
            DB::transaction(function () use ($customerCount, $from, $to, $emailPrefix, $products, &$cartCount, &$orderCount, &$deletedCustomerCount) {
                for ($index = 1; $index <= $customerCount; $index++) {
                    $customerCreatedAt = $this->randomDateTime($from, $to);
                    $customer = Customer::create([
                        'name' => fake()->name(),
                        'email' => $emailPrefix.str_pad((string) $index, 5, '0', STR_PAD_LEFT).'@example.test',
                        'phone_number' => '+628'.random_int(1000000000, 9999999999),
                    ]);
                    $this->setTimestamps('customers', $customer->id, $customerCreatedAt);
                    $latestRelatedAt = $customerCreatedAt;

                    $customerCartCount = random_int(1, 3);
                    for ($cartIndex = 0; $cartIndex < $customerCartCount; $cartIndex++) {
                        $cartCreatedAt = $this->randomDateTime($customerCreatedAt, $to);
                        $cart = Cart::create(['customer_id' => $customer->id, 'status' => 'active']);
                        $this->setTimestamps('carts', $cart->id, $cartCreatedAt);

                        $maxItems = min(4, $products->count());
                        $itemCount = random_int(1, $maxItems);
                        $selectedProducts = $products->random($itemCount);
                        $subtotal = 0;
                        $orderItems = [];

                        foreach ($selectedProducts as $product) {
                            $quantity = random_int(1, 3);
                            $unitPrice = $product->effectivePrice();
                            $itemSubtotal = $unitPrice * $quantity;
                            $subtotal += $itemSubtotal;

                            DB::table('cart_items')->insert([
                                'cart_id' => $cart->id,
                                'product_id' => $product->id,
                                'quantity' => $quantity,
                                'created_at' => $cartCreatedAt,
                                'updated_at' => $cartCreatedAt,
                            ]);

                            $orderItems[] = [
                                'product_id' => $product->id,
                                'product_name' => $product->name,
                                'product_sku' => $product->sku,
                                'quantity' => $quantity,
                                'unit_price' => $unitPrice,
                                'subtotal' => $itemSubtotal,
                            ];
                        }

                        $cartCount++;
                        $shouldCheckout = $cartIndex === 0 || random_int(1, 100) <= 65;
                        if (! $shouldCheckout) {
                            $latestRelatedAt = $cartCreatedAt->greaterThan($latestRelatedAt) ? $cartCreatedAt : $latestRelatedAt;
                            continue;
                        }

                        $orderCreatedAt = $this->randomDateTime($cartCreatedAt, $to);
                        $statusRoll = random_int(1, 100);
                        $status = $statusRoll <= 65 ? 'paid' : ($statusRoll <= 85 ? 'processing' : 'cancelled');
                        $taxAmount = intdiv(($subtotal * 11) + 50, 100);
                        $order = Order::create([
                            'number' => 'TEMP-'.Str::uuid(),
                            'cart_id' => $cart->id,
                            'customer_id' => $customer->id,
                            'customer_name' => $customer->name,
                            'customer_email' => $customer->email,
                            'customer_phone' => $customer->phone_number,
                            'status' => $status,
                            'subtotal' => $subtotal,
                            'tax_rate' => 11,
                            'tax_amount' => $taxAmount,
                            'grand_total' => $subtotal + $taxAmount,
                            'currency' => 'IDR',
                            'payment_method' => 'transfer',
                            'payment_reference' => $status === 'paid' ? 'SAMPLE-TRF-'.Str::upper(Str::random(10)) : null,
                            'paid_at' => $status === 'paid' ? $orderCreatedAt->addMinutes(random_int(5, 720)) : null,
                        ]);

                        DB::table('orders')->where('id', $order->id)->update([
                            'number' => 'ORD-'.$orderCreatedAt->format('Ym').'-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT),
                            'created_at' => $orderCreatedAt,
                            'updated_at' => $orderCreatedAt,
                        ]);

                        foreach ($orderItems as $item) {
                            DB::table('order_items')->insert($item + [
                                'order_id' => $order->id,
                                'created_at' => $orderCreatedAt,
                                'updated_at' => $orderCreatedAt,
                            ]);
                        }

                        DB::table('carts')->where('id', $cart->id)->update([
                            'status' => 'inactive',
                            'updated_at' => $orderCreatedAt,
                        ]);

                        $orderCount++;
                        $latestRelatedAt = $orderCreatedAt->greaterThan($latestRelatedAt) ? $orderCreatedAt : $latestRelatedAt;
                    }

                    if (random_int(1, 100) <= 15) {
                        $deletedAt = $this->randomDateTime($latestRelatedAt, $to);
                        DB::table('customers')->where('id', $customer->id)->update(['deleted_at' => $deletedAt]);
                        $deletedCustomerCount++;
                    }
                }
            });
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }

        $this->info("Generated {$customerCount} customers, {$cartCount} carts, and {$orderCount} orders.");
        $this->line("created_at range: {$from->toDateString()} through {$to->toDateString()} (Asia/Jakarta)");
        $this->line("Soft-deleted sample customers: {$deletedCustomerCount}. Customer email prefix: {$emailPrefix}");
        $this->comment('Product stock was left unchanged. Dashboard sample data is tagged by customer email and will not be duplicated on rerun.');

        return self::SUCCESS;
    }

    private function randomDateTime(CarbonImmutable $from, CarbonImmutable $to): CarbonImmutable
    {
        if ($from->greaterThanOrEqualTo($to)) {
            return $from;
        }

        return CarbonImmutable::createFromTimestamp(random_int($from->timestamp, $to->timestamp), config('app.timezone'));
    }

    private function setTimestamps(string $table, int $id, CarbonImmutable $timestamp): void
    {
        DB::table($table)->where('id', $id)->update([
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
    }
}
