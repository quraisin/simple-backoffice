<?php

namespace App\Console\Commands;

use App\Models\Cart;
use App\Models\CartAudit;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderAudit;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GenerateOrdersSample extends Command
{
    private const GENERATOR_TAG = 'dashboard-existing-customer-transactions-v1';

    protected $signature = 'dashboard:generate-orders-sample
        {--orders= : Number of sample orders to create (1-1000; requires --customers)}
        {--customers= : Number of existing customers to involve (1-1000)}
        {--from= : First inclusive created_at date; defaults to two months ago}
        {--to= : Last inclusive created_at date; defaults to today}';

    protected $description = 'Generate sample orders for randomly selected existing customers';

    public function handle(): int
    {
        $ordersOption = $this->option('orders');
        $customersOption = $this->option('customers');

        if ($ordersOption !== null && $customersOption === null) {
            $this->error('Option --orders must be used together with --customers. Example: --orders=20 --customers=8.');

            return self::FAILURE;
        }

        $orderCount = $ordersOption === null ? 10 : filter_var($ordersOption, FILTER_VALIDATE_INT);
        $customerCount = $customersOption === null ? 5 : filter_var($customersOption, FILTER_VALIDATE_INT);

        if ($orderCount === false || $orderCount < 1 || $orderCount > 1000) {
            $this->error('Option --orders must be an integer between 1 and 1000.');

            return self::FAILURE;
        }

        if ($customerCount === false || $customerCount < 1 || $customerCount > 1000) {
            $this->error('Option --customers must be an integer between 1 and 1000.');

            return self::FAILURE;
        }

        if ($customerCount > $orderCount) {
            $this->error("The customer count ({$customerCount}) cannot exceed the order count ({$orderCount}); every selected customer must receive at least one order.");

            return self::FAILURE;
        }

        $today = CarbonImmutable::today(config('app.timezone'));
        $fromOption = $this->option('from') ?? $today->subMonthsNoOverflow(2)->toDateString();
        $toOption = $this->option('to') ?? $today->toDateString();

        try {
            $from = CarbonImmutable::parse($fromOption, config('app.timezone'))->startOfDay();
            $to = CarbonImmutable::parse($toOption, config('app.timezone'))->endOfDay();
        } catch (\Throwable) {
            $this->error('Options --from and --to must be valid dates in YYYY-MM-DD format.');
            return self::FAILURE;
        }

        if ($from->toDateString() !== $fromOption || $to->toDateString() !== $toOption || $from->greaterThan($to)) {
            $this->error('Use valid YYYY-MM-DD dates and ensure --from is on or before --to.');
            return self::FAILURE;
        }

        if (OrderAudit::query()->where('event', 'order.created')->whereJsonContains('metadata->generator_tag', self::GENERATOR_TAG)->exists()) {
            $this->error('This order sample has already been generated. No records were changed.');
            return self::FAILURE;
        }

        $eligibleCustomers = Customer::query()->where('created_at', '<=', $to)->inRandomOrder()->limit($customerCount)->get();
        if ($eligibleCustomers->count() < $customerCount) {
            $this->error("At least {$customerCount} non-deleted customers created on or before the end date are required.");
            return self::FAILURE;
        }

        $products = Product::query()->where('status', 'active')->orderBy('id')->get();
        if ($products->isEmpty()) {
            $this->error('No active products are available. Create or activate products before generating sample transactions.');
            return self::FAILURE;
        }

        $statusCounts = ['paid' => 0, 'processing' => 0, 'cancelled' => 0];
        $selectedCustomerIds = $eligibleCustomers->modelKeys();
        $ordersPerCustomer = array_fill(0, $customerCount, intdiv($orderCount, $customerCount));
        $extraOrders = $orderCount % $customerCount;
        $customerIndexes = range(0, $customerCount - 1);
        shuffle($customerIndexes);
        for ($index = 0; $index < $extraOrders; $index++) {
            $ordersPerCustomer[$customerIndexes[$index]]++;
        }

        DB::transaction(function () use ($eligibleCustomers, $products, $from, $to, $ordersPerCustomer, &$statusCounts) {
            foreach ($eligibleCustomers as $customerIndex => $customer) {
                $customerCreatedAt = CarbonImmutable::parse($customer->created_at)->max($from);

                for ($cartIndex = 0; $cartIndex < $ordersPerCustomer[$customerIndex]; $cartIndex++) {
                    $cartCreatedAt = $this->randomDateTime($customerCreatedAt, $to);
                    $cart = Cart::create(['customer_id' => $customer->id, 'status' => 'active']);
                    DB::table('carts')->where('id', $cart->id)->update([
                        'created_at' => $cartCreatedAt,
                        'updated_at' => $cartCreatedAt,
                    ]);

                    $itemCount = random_int(1, min(4, $products->count()));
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

                    $orderCreatedAt = $this->randomDateTime($cartCreatedAt, $to);
                    $status = collect(array_keys($statusCounts))->random();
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
                    $number = 'ORD-'.$orderCreatedAt->format('Ym').'-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);
                    DB::table('orders')->where('id', $order->id)->update([
                        'number' => $number,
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

                    CartAudit::create([
                        'cart_id' => $cart->id,
                        'cart_reference' => $cart->id,
                        'actor_user_id' => null,
                        'event' => 'cart.created',
                        'metadata' => ['customer_id' => $customer->id, 'customer_name' => $customer->name, 'generated_sample' => true],
                    ]);
                    DB::table('cart_audits')->where('cart_id', $cart->id)->update([
                        'created_at' => $cartCreatedAt,
                        'updated_at' => $cartCreatedAt,
                    ]);

                    $order->refresh();
                    OrderAudit::create([
                        'order_id' => $order->id,
                        'order_reference' => $number,
                        'actor_user_id' => null,
                        'event' => 'order.created',
                        'metadata' => [
                            'generator_tag' => self::GENERATOR_TAG,
                            'status' => $status,
                            'customer' => ['name' => $customer->name, 'email' => $customer->email, 'phone' => $customer->phone_number],
                            'subtotal' => $subtotal,
                            'tax_rate' => 11,
                            'tax_amount' => $taxAmount,
                            'grand_total' => $subtotal + $taxAmount,
                            'items' => $orderItems,
                        ],
                    ]);
                    DB::table('order_audits')->where('order_id', $order->id)->update([
                        'created_at' => $orderCreatedAt,
                        'updated_at' => $orderCreatedAt,
                    ]);

                    $statusCounts[$status]++;
                }
            }
        });

        $this->info("Generated {$orderCount} carts and {$orderCount} orders for {$customerCount} randomly selected existing customers.");
        $this->line("Customer IDs: ".implode(', ', $selectedCustomerIds));
        $this->line("Order statuses: paid {$statusCounts['paid']}, processing {$statusCounts['processing']}, cancelled {$statusCounts['cancelled']}.");
        $this->line("created_at range: {$from->toDateString()} through {$to->toDateString()} (Asia/Jakarta)");
        $this->comment('All generated carts are inactive because each has a corresponding order. Product stock and stock movements were left unchanged.');

        return self::SUCCESS;
    }

    private function randomDateTime(CarbonImmutable $from, CarbonImmutable $to): CarbonImmutable
    {
        if ($from->greaterThanOrEqualTo($to)) {
            return $from;
        }

        return CarbonImmutable::createFromTimestamp(random_int($from->timestamp, $to->timestamp), config('app.timezone'));
    }
}
