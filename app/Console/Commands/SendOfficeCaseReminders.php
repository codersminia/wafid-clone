<?php

namespace App\Console\Commands;

use App\Mail\OfficeCaseReminderMail;
use App\Models\OfficeCase;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class SendOfficeCaseReminders extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'office-cases:send-reminders {--force : Ignore configured time and send all unsent today/tomorrow reminders immediately}';

    /**
     * The console command description.
     */
    protected $description = 'Queue email reminders for missed today dates and tomorrow dates (Wafid Repeat, NAVTTC Test, Tasheer Appointment)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $timezone = config('app.timezone', 'Asia/Karachi');
        $now = Carbon::now($timezone);

        $enabled = Setting::get('office_reminder_enabled', '1');
        if (!$force && $enabled === '0') {
            $this->info('Office case reminders are disabled in Settings.');
            return self::SUCCESS;
        }

        if (!$force && !$this->hasReachedDailyTime($now, $timezone)) {
            $this->info('Before configured reminder time. Skipping.');
            return self::SUCCESS;
        }

        $emails = $this->resolveRecipientEmails();
        if (empty($emails)) {
            Log::info('Office case reminders skipped: no valid reminder or notification emails configured.');
            $this->warn('No valid reminder or notification emails configured in Settings.');
            return self::SUCCESS;
        }

        $today = Carbon::today($timezone)->toDateString();
        $tomorrow = Carbon::tomorrow($timezone)->toDateString();

        // Send today's unsent (missed) reminders first, then tomorrow's reminders
        $todayCount = $this->sendRemindersForDate($today, 'Today', $emails);
        $tomorrowCount = $this->sendRemindersForDate($tomorrow, 'Tomorrow', $emails);

        $this->info("Queued {$todayCount} today and {$tomorrowCount} tomorrow office case reminder(s).");
        return self::SUCCESS;
    }

    /**
     * Queue unsent reminders across Wafid, NAVTTC, and Tasheer for a given target date.
     */
    protected function sendRemindersForDate(string $targetDate, string $timingWord, array $emails): int
    {
        $queued = 0;

        // 1. Wafid Repeat Date
        $queued += $this->processReminderGroup(
            OfficeCase::where('service_type', 'wafid')
                ->whereDate('repeat_date', $targetDate)
                ->whereNull('repeat_reminder_sent_at')
                ->get(),
            'repeat_reminder_sent_at',
            'Wafid Repeat Medical Date',
            $timingWord,
            $emails,
            fn(OfficeCase $c) => $c->repeat_date->format('d M Y'),
            fn(OfficeCase $c) => $c->lab_name ?: $c->case_details
        );

        // 2. NAVTTC Test Date
        $queued += $this->processReminderGroup(
            OfficeCase::where('service_type', 'navtec')
                ->whereDate('test_date', $targetDate)
                ->whereNull('test_reminder_sent_at')
                ->get(),
            'test_reminder_sent_at',
            'NAVTTC Test Date',
            $timingWord,
            $emails,
            function (OfficeCase $c) {
                $time = $c->test_time ? ', ' . date('g:i A', strtotime($c->test_time)) : '';
                return $c->test_date->format('d M Y') . $time;
            },
            fn(OfficeCase $c) => trim(implode(' — ', array_filter([$c->trade, $c->center_name])))
        );

        // 3. Tasheer Appointment Date
        if (Schema::hasColumn('office_cases', 'appointment_reminder_sent_at')) {
            $queued += $this->processReminderGroup(
                OfficeCase::where('service_type', 'tasheer')
                    ->whereDate('appointment_date', $targetDate)
                    ->whereNull('appointment_reminder_sent_at')
                    ->get(),
                'appointment_reminder_sent_at',
                'Tasheer Appointment Date',
                $timingWord,
                $emails,
                function (OfficeCase $c) {
                    $time = $c->appointment_time ? ', ' . date('g:i A', strtotime($c->appointment_time)) : '';
                    return $c->appointment_date->format('d M Y') . $time;
                },
                fn(OfficeCase $c) => trim(implode(' — ', array_filter([$c->embassy, $c->center_name])))
            );
        }

        return $queued;
    }

    /**
     * Check if current time has reached the configured daily reminder time.
     */
    protected function hasReachedDailyTime(Carbon $now, string $timezone): bool
    {
        $configuredTime = trim((string) Setting::get('office_reminder_time', '09:00'));
        if (!preg_match('/^\d{2}:\d{2}$/', $configuredTime)) {
            $configuredTime = '09:00';
        }

        $scheduledToday = Carbon::createFromFormat('Y-m-d H:i', $now->format('Y-m-d') . ' ' . $configuredTime, $timezone);
        return $now->greaterThanOrEqualTo($scheduledToday);
    }

    /**
     * Resolve recipient emails from office_reminder_emails, falling back to notification_emails.
     */
    protected function resolveRecipientEmails(): array
    {
        $raw = Setting::get('office_reminder_emails');
        if (!$raw || trim($raw) === '') {
            $raw = Setting::get('notification_emails');
        }

        if (!$raw) {
            return [];
        }

        $candidates = array_map('trim', explode(',', $raw));
        return array_values(array_filter($candidates, fn($email) => filter_var($email, FILTER_VALIDATE_EMAIL)));
    }

    /**
     * Queue reminder emails for a collection of cases and stamp the sent timestamp.
     */
    protected function processReminderGroup(
        $cases,
        string $sentColumn,
        string $reminderLabel,
        string $timingWord,
        array $emails,
        callable $dateFormatter,
        callable $detailFormatter
    ): int {
        $count = 0;

        foreach ($cases as $officeCase) {
            try {
                Mail::to($emails)->send(new OfficeCaseReminderMail(
                    $officeCase,
                    $reminderLabel,
                    $dateFormatter($officeCase),
                    $detailFormatter($officeCase) ?: null,
                    $timingWord
                ));

                $officeCase->{$sentColumn} = now();
                $officeCase->save();
                $count++;
            } catch (\Throwable $e) {
                Log::error("Failed queueing reminder for Office Case #{$officeCase->id}: " . $e->getMessage());
            }
        }

        return $count;
    }
}
