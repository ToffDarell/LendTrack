<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\SmsService;
use Illuminate\Console\Command;

/** @deprecated SMS is now sent inside SendOverdueReminders. This command is kept for reference. */
class SendOverdueSms extends Command
{
    protected $signature = 'loans:send-overdue-sms';

    protected $description = '[DEPRECATED] Use loans:send-overdue-reminders instead';

    public function handle(SmsService $smsService): int
    {
        $this->warn('This command is deprecated. Use loans:send-overdue-reminders which now includes SMS.');

        return self::SUCCESS;
    }
}
