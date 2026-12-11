<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeMedicalExamination extends Model
{
    protected $fillable = [
        'user_id', 'test_type', 'status', 'completed_at', 'next_due_at',
        'provider', 'document_path', 'remarks', 'entered_by', 'updated_by',
    ];

    protected $dates = ['completed_at', 'next_due_at'];

    public function employee()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function enteredBy()
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
