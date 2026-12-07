<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PersonalVaultEntry extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'personal_vault_entries';

    public const ENTRY_TYPES = [
        'expense'    => 'Expense',
        'income'     => 'Income / Cash In',
        'receivable' => 'Due (Receivable)',
        'payable'    => 'Due (Payable)',
    ];

    public const DUE_TYPES = ['receivable', 'payable'];

    public const PAYMENT_METHODS = [
        'Cash',
        'Bank Transfer',
        'JazzCash / Easypaisa',
        'Card',
        'Other',
    ];

    public const DEFAULT_CATEGORIES = [
        'expense' => [
            'Bills & Utilities',
            'Rent & Home',
            'Food & Dining',
            'Fuel & Transport',
            'Personal Shopping',
            'Medical & Health',
            'Family & Kids',
            'Travel',
            'Miscellaneous',
        ],
        'income' => [
            'Salary / Drawings',
            'Business Profit',
            'Bonus / Gift',
            'Refund / Cashback',
            'Opening Balance',
            'Other Income',
        ],
        'receivable' => [
            'Personal Loan Given',
            'Shared Expense',
            'Advance Given',
            'Other Receivable',
        ],
        'payable' => [
            'Personal Loan Taken',
            'Udhaar / Credit',
            'Pending Bill / EMI',
            'Other Payable',
        ],
    ];

    protected $fillable = [
        'user_id',
        'entry_type',
        'title',
        'category',
        'person_name',
        'person_phone',
        'amount',
        'settled_amount',
        'entry_date',
        'due_date',
        'payment_method',
        'receipt_photo',
        'notes',
    ];

    protected $casts = [
        'amount'         => 'decimal:2',
        'settled_amount' => 'decimal:2',
        'entry_date'     => 'date',
        'due_date'       => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function settlements()
    {
        return $this->hasMany(PersonalVaultSettlement::class, 'entry_id')->orderByDesc('settlement_date')->orderByDesc('id');
    }

    public function isDue(): bool
    {
        return in_array($this->entry_type, self::DUE_TYPES, true);
    }

    public function getPendingAmountAttribute(): float
    {
        if (!$this->isDue()) {
            return 0.0;
        }

        return max(0.0, round((float) $this->amount - (float) $this->settled_amount, 2));
    }

    public function getDueStatusAttribute(): string
    {
        if (!$this->isDue()) {
            return 'recorded';
        }

        $settled = (float) $this->settled_amount;
        $total = (float) $this->amount;

        if ($settled >= $total && $total > 0) {
            return 'settled';
        }

        if ($settled > 0) {
            return 'partial';
        }

        return 'open';
    }

    public function getEntryTypeLabelAttribute(): string
    {
        return self::ENTRY_TYPES[$this->entry_type] ?? ucfirst($this->entry_type);
    }

    public function recalculateSettledAmount(): void
    {
        $totalSettled = (float) $this->settlements()->sum('amount');
        $this->settled_amount = min((float) $this->amount, round($totalSettled, 2));
        $this->save();
    }
}
