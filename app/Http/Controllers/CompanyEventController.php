<?php
namespace App\Http\Controllers;
use App\Models\Client; use App\Models\Company; use App\Models\CompanyEvent; use App\Models\Area; use App\Models\Branch;
use Illuminate\Http\Request;
class CompanyEventController extends Controller
{
 private function validateEvent(Request $request, Client $client, Company $company, ?CompanyEvent $event=null){
  $data=$request->validate(['area_id'=>'required|integer','branch_id'=>'nullable|integer','name'=>'required|string|max:255','start_date'=>'required|date','end_date'=>'required|date|after_or_equal:start_date','payment_handling'=>'required|in:regular_payroll,paid_on_day','description'=>'nullable|string','active'=>'required|boolean']);
  $area=Area::where('client_id',$client->id)->findOrFail($data['area_id']);
  if(isset($data['branch_id'])) Branch::where('company_id',$company->id)->where('area_id',$area->id)->findOrFail($data['branch_id']);
  $data['company_id']=$company->id; return $data;
 }
 public function store(Request $request, Client $client, Company $company){ abort_unless($company->client_id===$client->id,404); $data=$this->validateEvent($request,$client,$company); CompanyEvent::create($data); return back()->with('success','Event created successfully.'); }
 public function update(Request $request, Client $client, Company $company, CompanyEvent $event){ abort_unless($company->client_id===$client->id && $event->company_id===$company->id,404); $data=$this->validateEvent($request,$client,$company,$event); $event->update($data); return back()->with('success','Event updated successfully.'); }
 public function destroy(Client $client, Company $company, CompanyEvent $event){ abort_unless($company->client_id===$client->id && $event->company_id===$company->id,404); $event->delete(); return back()->with('success','Event deleted.'); }
}
