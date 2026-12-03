<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CompanyEvent extends Model
{
    protected $fillable = ['company_id','area_id','branch_id','name','start_date','end_date','payment_handling','description','active'];
    protected $casts = ['start_date'=>'date','end_date'=>'date','active'=>'boolean'];
    public function company(){ return $this->belongsTo(Company::class); }
    public function area(){ return $this->belongsTo(Area::class); }
    public function branch(){ return $this->belongsTo(Branch::class); }
}
