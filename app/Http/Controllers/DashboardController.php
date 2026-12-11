<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{


    public function index()
    {

        $employees = User::all();

        $today = Carbon::today();
        $expiryCutoff = $today->copy()->addMonthsNoOverflow(2);

        // Include active LESP records expiring within the next two calendar months
        // plus already-expired records, so expired licenses remain visible until renewed.
        $lespExpiryQuery = User::whereNotNull('lesp_expiry')
            ->whereNotNull('lesp_num')
            ->whereDate('lesp_expiry', '<=', $expiryCutoff)
            ->orderBy('lesp_expiry');

        $lesp_expiry_count = (clone $lespExpiryQuery)->count();
        $lesp_final_month_count = (clone $lespExpiryQuery)
            ->whereDate('lesp_expiry', '<=', $today->copy()->addDays(30))
            ->count();
        $lesp_expiry = (clone $lespExpiryQuery)->limit(5)->get();

        $emp_age = User::nearAgeRestriction()
            ->orderBy('birthdate')
            ->get();

       return view('dashboard', compact('employees', 'lesp_expiry', 'lesp_expiry_count', 'lesp_final_month_count', 'emp_age'));
    }

    public function lespExpiry()
    {
        $today = Carbon::today();
        $expiryCutoff = $today->copy()->addMonthsNoOverflow(2);

        $lesp_expiry = User::whereNotNull('lesp_expiry')
            ->whereNotNull('lesp_num')
            ->whereDate('lesp_expiry', '<=', $expiryCutoff)
            ->orderBy('lesp_expiry')
            ->get();

        return view('pages.dashboard.lesp-expiry', compact('lesp_expiry'));

    }
}
