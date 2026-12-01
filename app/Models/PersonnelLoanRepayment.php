<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PersonnelLoanRepayment extends Model
{
    use HasFactory;

    protected $table = 'personnel_loan_repayments';

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::creating(function (self $repayment) {
            if (empty($repayment->ulid)) {
                $repayment->ulid = (string) Str::ulid();
            }
        });
    }

    public function personnelLoan()
    {
        return $this->belongsTo(PersonnelLoan::class, 'personnel_loan_id');
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function employeAdministratif()
    {
        return $this->belongsTo(EmployeAdministratif::class, 'employe_administratif_id');
    }
}
