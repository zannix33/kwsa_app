<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Only employees who are still employed or temporary are monitored.
     * Resigned and terminated employees leave the monitoring widgets.
     */
    private function activeEmployeeQuery()
    {
        return User::whereIn('employment_status', ['Employed', 'Temporary'])
            ->whereNotNull('birthdate');
    }

    private function birthdayRecords()
    {
        $today = Carbon::today();
        $limit = $today->copy()->addDays(30);

        return $this->activeEmployeeQuery()
            ->with(['position', 'branches', 'areas', 'area'])
            ->get()
            ->map(function ($employee) use ($today) {
                $birthdate = Carbon::parse($employee->birthdate);
                $nextBirthday = $birthdate->copy()->year($today->year);

                if ($nextBirthday->lt($today)) {
                    $nextBirthday->addYear();
                }

                $employee->next_birthday = $nextBirthday;
                $employee->age_turning = $birthdate->age + 1;
                $employee->days_until_birthday = $today->diffInDays($nextBirthday, false);

                return $employee;
            })
            ->filter(function ($employee) use ($today, $limit) {
                return $employee->next_birthday->betweenIncluded($today, $limit);
            })
            ->sortBy('next_birthday')
            ->values();
    }

    private function retirementRecords()
    {
        $today = Carbon::today();

        return $this->activeEmployeeQuery()
            ->with(['position', 'branches', 'areas', 'area'])
            ->get()
            ->filter(function ($employee) use ($today) {
                return Carbon::parse($employee->birthdate)->age >= 59;
            })
            ->map(function ($employee) use ($today) {
                $birthdate = Carbon::parse($employee->birthdate);
                $employee->current_age = $birthdate->age;
                $employee->sixtieth_birthday = $birthdate->copy()->addYears(60);
                $employee->days_to_retirement_age = $today->diffInDays($employee->sixtieth_birthday, false);
                return $employee;
            })
            ->sortBy(function ($employee) {
                return sprintf('%03d-%s', 100 - $employee->current_age, $employee->sixtieth_birthday->format('Y-m-d'));
            })
            ->values();
    }

    public function index()
    {
        $today = Carbon::today();
        $expiryCutoff = $today->copy()->addMonthsNoOverflow(2);

        $lespExpiryQuery = User::whereNotNull('lesp_expiry')
            ->whereNotNull('lesp_num')
            ->whereDate('lesp_expiry', '<=', $expiryCutoff)
            ->orderBy('lesp_expiry');

        $lesp_expiry_count = (clone $lespExpiryQuery)->count();
        $lesp_final_month_count = (clone $lespExpiryQuery)
            ->whereDate('lesp_expiry', '<=', $today->copy()->addDays(30))
            ->count();
        $lesp_expiry = (clone $lespExpiryQuery)->limit(5)->get();

        $birthdays = $this->birthdayRecords();
        $birthday_count = $birthdays->count();
        $upcoming_birthdays = $birthdays->take(5);

        $retirementEmployees = $this->retirementRecords();
        $retirement_count = $retirementEmployees->count();
        $retirement_employees = $retirementEmployees->take(5);

        $employees = User::all();

        return view('dashboard', compact(
            'employees',
            'lesp_expiry',
            'lesp_expiry_count',
            'lesp_final_month_count',
            'upcoming_birthdays',
            'birthday_count',
            'retirement_employees',
            'retirement_count'
        ));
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

    public function birthdays()
    {
        $birthdays = $this->birthdayRecords();
        return view('pages.dashboard.birthdays', compact('birthdays'));
    }

    public function retirement()
    {
        $retirement_employees = $this->retirementRecords();
        return view('pages.dashboard.retirement', compact('retirement_employees'));
    }
}
