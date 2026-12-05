<?php

namespace App\Console\Commands;

use App\Models\Customer;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateDashboardSampleData extends Command
{
    protected $signature = 'dashboard:generate-sample-data
        {--customers=10 : Number of sample customers to create (1-1000)}';

    protected $description = 'Generate synthetic customers for dashboard statistics';

    public function handle(): int
    {
        $customerCount = filter_var($this->option('customers'), FILTER_VALIDATE_INT);
        if ($customerCount === false || $customerCount < 1 || $customerCount > 1000) {
            $this->error('Option --customers must be an integer between 1 and 1000.');

            return self::FAILURE;
        }

        $today = CarbonImmutable::today(config('app.timezone'));
        $from = $today->subMonthsNoOverflow(3)->startOfDay();
        $to = $today->endOfDay();
        $codes = [];
        while (count($codes) < $customerCount) {
            $code = (string) random_int(10000, 99999);
            $email = "dashstat-customer-{$code}@email.com";

            if (! in_array($code, $codes, true) && ! Customer::withTrashed()->where('email', $email)->exists()) {
                $codes[] = $code;
            }
        }

        DB::transaction(function () use ($from, $to, $codes, $customerCount): void {
            for ($index = 1; $index <= $customerCount; $index++) {
                $createdAt = $this->randomDateTime($from, $to);
                $customer = Customer::create([
                    'name' => $this->randomName(),
                    'email' => "dashstat-customer-{$codes[$index - 1]}@email.com",
                    'phone_number' => '+628'.random_int(1000000000, 9999999999),
                ]);

                DB::table('customers')->where('id', $customer->id)->update([
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }
        });

        $this->info("Generated {$customerCount} customers.");
        $this->line("created_at range: {$from->toDateString()} through {$to->toDateString()} (Asia/Jakarta)");

        return self::SUCCESS;
    }

    private function randomDateTime(CarbonImmutable $from, CarbonImmutable $to): CarbonImmutable
    {
        return CarbonImmutable::createFromTimestamp(random_int($from->timestamp, $to->timestamp), config('app.timezone'));
    }

    private function randomName(): string
    {
        $firstNames = ['Adi', 'Ayu', 'Budi', 'Dewi', 'Dimas', 'Intan', 'Rizky', 'Siti', 'Rina', 'Yoga'];
        $lastNames = ['Pratama', 'Saputra', 'Wijaya', 'Putri', 'Santoso', 'Permata', 'Hidayat', 'Nugraha', 'Lestari', 'Kusuma'];

        return $firstNames[array_rand($firstNames)].' '.$lastNames[array_rand($lastNames)];
    }
}
