<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable;

class PersonnelLoan extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'personnel_loans';

    protected $fillable = [
        'loan_uid',
        'agent_id',
        'employe_administratif_id',
        'montant_principal',
        'taux_interet',
        'interet_total',
        'montant_total',
        'montant_mensuel',
        'nombre_tranches',
        'tranches_payees',
        'montant_restant',
        'date_demande',
        'statut',
        'motif',
        'approved_by',
        'approved_at',
        'created_by',
        'approval_status',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'disbursed_by',
        'disbursed_at',
    ];

    protected $casts = [
        'montant_principal' => 'decimal:2',
        'taux_interet' => 'decimal:4',
        'interet_total' => 'decimal:2',
        'montant_total' => 'decimal:2',
        'montant_mensuel' => 'decimal:2',
        'montant_restant' => 'decimal:2',
        'date_demande' => 'date',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'disbursed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $loan) {
            if (empty($loan->loan_uid)) {
                $loan->loan_uid = strtolower((string) Str::ulid());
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

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function rejecter()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function disburser()
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }

    public function repayments()
    {
        return $this->hasMany(PersonnelLoanRepayment::class);
    }
}
