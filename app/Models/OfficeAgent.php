<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OfficeAgent extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'office_agents';

    protected $fillable = [
        'name',
        'phone',
        'notes',
        'receivable_dues',
        'payable_dues',
        'net_balance',
        'is_active',
    ];

    protected $casts = [
        'receivable_dues' => 'decimal:2',
        'payable_dues'    => 'decimal:2',
        'net_balance'     => 'decimal:2',
        'is_active'       => 'boolean',
    ];

    public function cases()
    {
        return $this->hasMany(OfficeCase::class, 'agent_id');
    }

    /**
     * Adjust stored dues (auto-netting positive additions against opposing balance) and return auto-settled amount.
     */
    public function applyDuesDelta(float $amount, string $duesType = 'receivable'): float
    {
        if ($amount == 0.0) {
            return 0.0;
        }

        $autoSettled = 0.0;

        if ($amount > 0) {
            if ($duesType === 'payable') {
                $offset = min((float) $this->receivable_dues, $amount);
                if ($offset > 0) {
                    $this->receivable_dues = round((float) $this->receivable_dues - $offset, 2);
                    $this->settlePendingCases('receivable', $offset);
                    $autoSettled = $offset;
                }
                $this->payable_dues = round((float) $this->payable_dues + ($amount - $offset), 2);
            } else {
                $offset = min((float) $this->payable_dues, $amount);
                if ($offset > 0) {
                    $this->payable_dues = round((float) $this->payable_dues - $offset, 2);
                    $this->settlePendingCases('payable', $offset);
                    $autoSettled = $offset;
                }
                $this->receivable_dues = round((float) $this->receivable_dues + ($amount - $offset), 2);
            }
        } else {
            if ($duesType === 'payable') {
                $this->payable_dues = max(0, round((float) $this->payable_dues + $amount, 2));
            } else {
                $this->receivable_dues = max(0, round((float) $this->receivable_dues + $amount, 2));
            }
        }

        $this->net_balance = round((float) $this->receivable_dues - (float) $this->payable_dues, 2);
        $this->save();

        return $autoSettled;
    }

    /**
     * Settle pending cases (oldest first) for a given dues_type up to $amount.
     */
    public function settlePendingCases(string $duesType, float $amount): float
    {
        $remaining = $amount;
        if ($remaining <= 0) {
            return 0.0;
        }

        $pendingCases = $this->cases()
            ->where('dues_type', $duesType)
            ->whereRaw('assigned_to_dues > settled_dues')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($pendingCases as $case) {
            if ($remaining <= 0) {
                break;
            }

            $pending = $case->pending_dues;
            if ($pending <= 0) {
                continue;
            }

            $applied = min($pending, $remaining);
            $case->settled_dues = min((float) $case->assigned_to_dues, round((float) $case->settled_dues + $applied, 2));
            $case->save();

            $remaining -= $applied;
        }

        return round($amount - $remaining, 2);
    }
}
