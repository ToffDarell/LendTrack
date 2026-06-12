<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Mail\OverdueReminderMail;
use App\Models\Loan;
use App\Services\SmsService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendOverdueReminders extends Command
{
    protected $signature = 'loans:send-overdue-reminders';

    protected $description = 'Send overdue reminder emails to members with overdue loans';

    public function handle(SmsService $smsService): int
    {
        $totalSent = 0;

        $cutoff = Carbon::now()->subDays(7);

        Loan::query()
            ->with('member')
            ->where('status', 'overdue')
            ->where(function ($query) use ($cutoff): void {
                $query->whereNull('last_reminder_sent_at')
                    ->orWhere('last_reminder_sent_at', '<', $cutoff);
            })
            ->chunk(100, function ($loans) use (&$totalSent, $smsService): void {
                foreach ($loans as $loan) {
                    $member = $loan->member;

                    if ($member?->email === null) {
                        continue;
                    }

                    Mail::to($member->email)->send(new OverdueReminderMail($loan, $member));

                    try {
                        if (filled($member->phone)) {
                            $daysOverdue = $loan->due_date?->diffInDays(today()) ?? 0;
                            $message = $daysOverdue > 30
                                ? $smsService->escalatedOverdue($loan, $member)
                                : $smsService->overdueReminder($loan, $member);

                            $smsService->sendToMember($member, $message);
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Overdue reminder SMS failed', [
                            'loan_id' => $loan->id,
                            'member_id' => $member->id,
                            'error' => $e->getMessage(),
                        ]);
                    }

                    $loan->forceFill([
                        'last_reminder_sent_at' => now(),
                    ])->save();

                    $totalSent++;
                }
            });

        $this->info("Sent {$totalSent} overdue reminder(s).");

        return self::SUCCESS;
    }
}
