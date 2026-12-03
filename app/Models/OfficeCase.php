<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OfficeCase extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'office_cases';

    public const SERVICE_TYPES = [
        'wafid'   => 'Wafid Medical',
        'navtec'  => 'NAVTTC',
        'tasheer' => 'Tasheer',
        'other'   => 'Other',
    ];

    public const DUES_TYPES = [
        'receivable' => 'Receivable (To Receive)',
        'payable'    => 'Payable (To Pay)',
    ];

    protected $fillable = [
        'service_type',
        'client_name',
        'passport_no',
        'phone',
        'advance_amount',
        'remaining_amount',
        'passport_photo',
        'slip_photo',
        'agent_id',
        'assigned_to',
        'assigned_to_dues',
        'settled_dues',
        'dues_type',
        'lab_name',
        'case_details',
        'case_book_date',
        'repeat_date',
        'trade',
        'center_name',
        'test_date',
        'test_time',
        'embassy',
        'appointment_date',
        'appointment_time',
        'notes',
        'repeat_reminder_sent_at',
        'test_reminder_sent_at',
        'appointment_reminder_sent_at',
    ];

    protected $casts = [
        'advance_amount'               => 'decimal:2',
        'remaining_amount'             => 'decimal:2',
        'assigned_to_dues'             => 'decimal:2',
        'settled_dues'                 => 'decimal:2',
        'case_book_date'               => 'date',
        'repeat_date'                  => 'date',
        'test_date'                    => 'date',
        'appointment_date'             => 'date',
        'repeat_reminder_sent_at'      => 'datetime',
        'test_reminder_sent_at'        => 'datetime',
        'appointment_reminder_sent_at' => 'datetime',
    ];

    public function getServiceLabelAttribute(): string
    {
        return self::SERVICE_TYPES[$this->service_type] ?? ucfirst($this->service_type);
    }

    public function getPendingDuesAttribute(): float
    {
        return max(0, round((float) $this->assigned_to_dues - (float) $this->settled_dues, 2));
    }

    public function agent()
    {
        return $this->belongsTo(OfficeAgent::class, 'agent_id');
    }
}
