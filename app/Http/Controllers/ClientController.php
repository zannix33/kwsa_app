<?php
namespace App\Http\Controllers;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\Request;
class ClientController extends Controller {
 public function index(){ $clients=Client::latest()->paginate(10); return view('pages.client.view',compact('clients')); }
 public function create(){ return view('pages.client.create'); }
 public function store(Request $request){ $data=$request->validate(['name'=>'required|string|max:255','active'=>'required|boolean','category'=>'required|in:company,property,individual','age_limit'=>'nullable|integer|min:0','billing_style'=>'required|in:contract_based,simple,cebuana','agency_fee_percentage'=>'required|numeric|min:0|max:100','include_retirement_contribution'=>'required|boolean','apply_overtime_rate'=>'required|boolean','apply_night_diff_rate'=>'required|boolean','apply_special_holiday_premium'=>'required|boolean','premium_combination_method'=>'required|in:billing_formula']); Client::create($data); return redirect()->route('clients.index')->with('success','Client created successfully.'); }
 public function show(Client $client){ $client->load(['companies' => function ($q) {
            $q->orderBy('name')->with(['branches.area', 'events.area', 'events.branch']);
        }]); $company=$client; $areas=$client->areas()->orderBy('name')->get(); $guards=User::with('position')->whereHas('position', function ($query) { $query->whereIn('name', ['Security Guard', 'Security Officer', 'Roving Guard', 'Area Supervisor']); })->orderBy('name')->get(); return view('pages.client.show',compact('client','company','guards','areas')); }
 public function edit(Client $client){ $company=$client; return view('pages.client.edit',compact('client','company')); }
 public function update(Request $request, Client $client){ $data=$request->validate(['name'=>'required|string|max:255','category'=>'required|in:company,property,individual','active'=>'required|boolean','age_limit'=>'nullable|integer|min:0','billing_style'=>'required|in:contract_based,simple,cebuana','agency_fee_percentage'=>'required|numeric|min:0|max:100','include_retirement_contribution'=>'required|boolean','apply_overtime_rate'=>'required|boolean','apply_night_diff_rate'=>'required|boolean','apply_special_holiday_premium'=>'required|boolean','premium_combination_method'=>'required|in:billing_formula']); $client->update($data); return redirect()->route('clients.index')->with('success','Client updated successfully.'); }

 public function saveContractCostSettings(Request $request, Client $client)
 {
     $data = $request->validate([
         'contract_cost_config_enabled' => 'required|boolean',
         'ncr_sss_premium' => 'required|numeric|min:0', 'ncr_ecc_contribution' => 'required|numeric|min:0',
         'ncr_philhealth_rate' => 'required|numeric|min:0|max:100', 'ncr_philhealth_monthly' => 'nullable|numeric|min:0', 'ncr_pagibig_fund' => 'required|numeric|min:0',
         'ncr_uniform_allowance' => 'required|numeric|min:0', 'ncr_night_differential_monthly' => 'nullable|numeric|min:0',
         'provincial_sss_premium' => 'required|numeric|min:0', 'provincial_ecc_contribution' => 'required|numeric|min:0',
         'provincial_philhealth_rate' => 'required|numeric|min:0|max:100', 'provincial_philhealth_monthly' => 'nullable|numeric|min:0', 'provincial_pagibig_fund' => 'required|numeric|min:0',
         'provincial_uniform_allowance' => 'required|numeric|min:0', 'provincial_night_differential_monthly' => 'nullable|numeric|min:0',
     ]);
     $client->update($data);
     return redirect()->route('clients.show', $client)->with('success', 'Contract cost configuration saved successfully.');
 }
 public function destroy(Client $client){ if($client->companies()->exists() || $client->areas()->exists()) return back()->with('error','Cannot delete a Client that has Companies or Areas.'); $client->delete(); return redirect()->route('clients.index')->with('success','Client deleted successfully.'); }
}
