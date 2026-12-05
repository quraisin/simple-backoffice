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
        $codes = [];
        while (count($codes) < 10) {
            $code = (string) random_int(10000, 99999);
            $email = "dashstat-customer-{$code}@email.com";

            if (! in_array($code, $codes, true) && ! Customer::withTrashed()->where('email', $email)->exists()) {
                $codes[] = $code;
            }
        }

        DB::transaction(function () use ($from, $to, $codes): void {
            for ($index = 1; $index <= 10; $index++) {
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

        $this->info('Generated 10 customers.');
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
