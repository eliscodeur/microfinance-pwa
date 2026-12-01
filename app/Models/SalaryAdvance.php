<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable;

class SalaryAdvance extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'advance_uid',
        'agent_id',
        'employe_administratif_id',
        'montant',
        'mois_recuperation',
        'annee_recuperation',
        'statut',
        'motif',
        'created_by',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'disbursed_by',
        'disbursed_at',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'disbursed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $advance) {
            if (empty($advance->advance_uid)) {
                $advance->advance_uid = strtolower((string) Str::ulid());
            }
        });
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function employe()
    {
        return $this->belongsTo(EmployeAdministratif::class, 'employe_administratif_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejecter()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function disburser()
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }
}
