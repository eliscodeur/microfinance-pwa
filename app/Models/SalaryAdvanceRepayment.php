<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryAdvanceRepayment extends Model
{
    protected $table = 'salary_advance_repayments';

    protected $guarded = ['id'];

    protected $casts = [
        'montant' => 'decimal:2',
    ];

    public function salaryAdvance()
    {
        return $this->belongsTo(SalaryAdvance::class);
    }
}
