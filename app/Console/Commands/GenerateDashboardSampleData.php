<?php

namespace App\Console\Commands;

use App\Models\Customer;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateDashboardSampleData extends Command
{
    protected $signature = 'dashboard:generate-sample-data';

    protected $description = 'Generate 10 synthetic customers for dashboard statistics';

    public function handle(): int
    {
        $today = CarbonImmutable::today(config('app.timezone'));
        $from = $today->subMonthsNoOverflow(3)->startOfDay();
        $to = $today->endOfDay();
        $emailPrefix = 'dashstat-customer-'.$today->format('Ym').'-';

        if (Customer::withTrashed()->where('email', 'like', $emailPrefix.'%@example.test')->exists()) {
            $this->error('Dashboard sample customers for this month already exist. No records were changed.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($from, $to, $emailPrefix): void {
            for ($index = 1; $index <= 10; $index++) {
                $createdAt = $this->randomDateTime($from, $to);
                $customer = Customer::create([
                    'name' => fake()->name(),
                    'email' => $emailPrefix.str_pad((string) $index, 2, '0', STR_PAD_LEFT).'@example.test',
                    'phone_number' => '+628'.random_int(1000000000, 9999999999),
                ]);

                DB::table('customers')->where('id', $customer->id)->update([
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }
        });

        $this->info('Generated 10 customers.');
        $this->line("created_at range: {$from->toDateString()} through {$to->toDateString()} (Asia/Jakarta)");
        $this->comment("Customer email prefix: {$emailPrefix}");

        return self::SUCCESS;
    }

    private function randomDateTime(CarbonImmutable $from, CarbonImmutable $to): CarbonImmutable
    {
        return CarbonImmutable::createFromTimestamp(random_int($from->timestamp, $to->timestamp), config('app.timezone'));
    }
}
