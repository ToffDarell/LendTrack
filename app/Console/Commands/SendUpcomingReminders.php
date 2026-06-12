<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Loan;
use App\Services\SmsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendUpcomingReminders extends Command
{
    protected $signature = 'loans:send-upcoming-reminders';

    protected $description = 'Send SMS reminders for loans due in 3 days';

    public function handle(SmsService $smsService): int
    {
        $totalSent = 0;

        Loan::query()
            ->with('member')
            ->where('status', 'active')
            ->whereDate('due_date', '=', today()->addDays(3))
            ->chunk(100, function ($loans) use (&$totalSent, $smsService): void {
                foreach ($loans as $loan) {
                    $member = $loan->member;

                    if (blank($member?->phone)) {
                        continue;
                    }

                    try {
                        $smsService->sendToMember($member, $smsService->upcomingDue($loan, $member));
                        $totalSent++;
                    } catch (\Throwable $e) {
                        Log::warning('Upcoming reminder SMS failed', [
                            'loan_id' => $loan->id,
                            'member_id' => $member->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });

        $this->info("Sent {$totalSent} upcoming reminder(s).");

        return self::SUCCESS;
    }
}
