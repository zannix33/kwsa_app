<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'active', 'category', 'age_limit',
        'billing_style', 'agency_fee_percentage', 'include_retirement_contribution',
        'apply_overtime_rate', 'apply_night_diff_rate', 'apply_special_holiday_premium',
        'premium_combination_method', 'contract_cost_config_enabled',
        'ncr_sss_premium', 'ncr_ecc_contribution', 'ncr_philhealth_rate', 'ncr_philhealth_monthly', 'ncr_pagibig_fund', 'ncr_uniform_allowance', 'ncr_night_differential_monthly',
        'provincial_sss_premium', 'provincial_ecc_contribution', 'provincial_philhealth_rate', 'provincial_philhealth_monthly', 'provincial_pagibig_fund', 'provincial_uniform_allowance', 'provincial_night_differential_monthly',
    ];

    protected $casts = [
        'apply_overtime_rate' => 'boolean',
        'apply_night_diff_rate' => 'boolean',
        'apply_special_holiday_premium' => 'boolean',
        'agency_fee_percentage' => 'decimal:2',
        'include_retirement_contribution' => 'boolean',
        'contract_cost_config_enabled' => 'boolean',
    ];

    public function areas()
    {
        return $this->hasMany(Area::class);
    }

    public function companies()
    {
        return $this->hasMany(Company::class);
    }
}
