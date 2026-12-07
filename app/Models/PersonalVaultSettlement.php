<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PersonalVaultSettlement extends Model
{
    use HasFactory;

    protected $table = 'personal_vault_settlements';

    protected $fillable = [
        'entry_id',
        'user_id',
        'amount',
        'settlement_date',
        'payment_method',
        'receipt_photo',
        'notes',
    ];

    protected $casts = [
        'amount'          => 'decimal:2',
        'settlement_date' => 'date',
    ];

    public function entry()
    {
        return $this->belongsTo(PersonalVaultEntry::class, 'entry_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
