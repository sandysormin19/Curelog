<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Kirim pengingat minum obat, dosis terlewat, dan stok hampir habis';

    public function handle(ReminderService $reminders): int
    {
        $this->info($reminders->run().' notifikasi terkirim.');

        return self::SUCCESS;
    }
}
