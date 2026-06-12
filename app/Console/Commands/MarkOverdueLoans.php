<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Mail\OverdueReminderMail;
use App\Models\Loan;
use App\Services\AuditService;
use App\Services\SmsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MarkOverdueLoans extends Command
{
    protected $signature = 'loans:mark-overdue';

    protected $description = 'Automatically mark loans as overdue when due date has passed';

    public function handle(AuditService $auditService, SmsService $smsService): int
    {
        $totalMarked = 0;

        Loan::query()
            ->with('member')
            ->where('status', 'active')
            ->whereDate('due_date', '<', today())
            ->get()
            ->each(function (Loan $loan) use (&$totalMarked, $auditService, $smsService): void {
                $oldValues = $loan->toArray();

                $loan->forceFill([
                    'status' => 'overdue',
                ])->save();

                $member = $loan->member;

                try {
                    if (filled($member?->email)) {
                        Mail::to($member->email)->send(new OverdueReminderMail($loan, $member));
                    }
                } catch (\Throwable $e) {
                    Log::warning('Overdue email failed', [
                        'loan_id' => $loan->id,
                        'member_id' => $member?->id,
                        'error' => $e->getMessage(),
                    ]);
                }

                try {
                    if (filled($member?->phone)) {
                        $smsService->sendToMember($member, $smsService->overdueReminder($loan, $member));
                    }
                } catch (\Throwable $e) {
                    Log::warning('Overdue SMS failed', [
                        'loan_id' => $loan->id,
                        'member_id' => $member?->id,
                        'error' => $e->getMessage(),
                    ]);
                }

                $auditService->log('marked_overdue', $loan, $oldValues, $loan->fresh()->toArray());

                $totalMarked++;
            });

        $this->info("Marked {$totalMarked} loan(s) as overdue.");

        return self::SUCCESS;
    }
}
