<?php

namespace App\Mail;

use App\Models\OfficeCase;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OfficeCaseReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public OfficeCase $officeCase;
    public string $reminderTypeLabel;
    public string $eventDateFormatted;
    public ?string $detailLine;
    public string $timingWord;
    public ?string $logo;
    public string $caseEditUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(
        OfficeCase $officeCase,
        string $reminderTypeLabel,
        string $eventDateFormatted,
        ?string $detailLine = null,
        string $timingWord = 'Tomorrow'
    ) {
        $this->officeCase = $officeCase;
        $this->reminderTypeLabel = $reminderTypeLabel;
        $this->eventDateFormatted = $eventDateFormatted;
        $this->detailLine = $detailLine;
        $this->timingWord = $timingWord;

        $logoPath = Setting::get('logo');
        $this->logo = $logoPath ? asset($logoPath) : null;
        $this->caseEditUrl = route('admin.office_cases.edit', $officeCase->id);
    }

    /**
     * Build the message.
     */
    public function build()
    {
        $subject = "Reminder {$this->timingWord}: {$this->reminderTypeLabel} - {$this->officeCase->client_name}";
        if ($this->officeCase->passport_no) {
            $subject .= " ({$this->officeCase->passport_no})";
        }

        return $this->subject($subject)
            ->view('emails.office-case-reminder');
    }
}
