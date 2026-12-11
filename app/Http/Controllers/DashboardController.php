<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\EmployeeMedicalExamination;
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

    private function medicalRecords($type)
    {
        $today = Carbon::today();
        $employees = User::where('department_type', 'Operations')
            ->whereIn('employment_status', ['Employed', 'Temporary'])
            ->with(['medicalExaminations' => function ($query) use ($type) {
                $query->where('test_type', $type)->orderByDesc('created_at');
            }])
            ->get();

        return $employees->map(function ($employee) use ($today) {
            $record = $employee->medicalExaminations->first();
            $employee->medical_record = $record;
            if (!$record || $record->status !== 'completed' || !$record->next_due_at) {
                $employee->medical_status = 'incomplete';
                $employee->medical_days_left = null;
            } else {
                $due = Carbon::parse($record->next_due_at)->startOfDay();
                $days = $today->diffInDays($due, false);
                $employee->medical_days_left = $days;
                $employee->medical_status = $days < 0 ? 'overdue' : ($days <= 30 ? 'red' : ($days <= 60 ? 'orange' : 'green'));
            }
            return $employee;
        })->sortBy(function ($employee) {
            if ($employee->medical_status === 'overdue') return -2;
            if ($employee->medical_status === 'red') return -1;
            if ($employee->medical_status === 'orange') return 0;
            if ($employee->medical_status === 'green') return $employee->medical_days_left;
            return 999999;
        })->values();
    }

    public function medical($type)
    {
        $labels = [
            'physical' => 'Physical Examination',
            'neuro_psychological' => 'Neuro-Psychological Test',
            'drug' => 'Drug Testing',
        ];
        abort_unless(isset($labels[$type]), 404);
        $medical_employees = $this->medicalRecords($type);
        return view('pages.dashboard.medical', [
            'medical_employees' => $medical_employees,
            'medical_title' => $labels[$type],
            'medical_type' => $type,
        ]);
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

        $medicalTypes = ['physical', 'neuro_psychological', 'drug'];
        $medicalWidgets = [];
        foreach ($medicalTypes as $medicalType) {
            $records = $this->medicalRecords($medicalType);
            $medicalWidgets[$medicalType] = [
                'count' => $records->filter(fn ($employee) => in_array($employee->medical_status, ['orange', 'red']))->count(),
                'overdue' => $records->where('medical_status', 'overdue')->count(),
                'incomplete' => $records->where('medical_status', 'incomplete')->count(),
                'employees' => $records->take(5),
            ];
        }

        $employees = User::all();

        return view('dashboard', compact(
            'employees',
            'lesp_expiry',
            'lesp_expiry_count',
            'lesp_final_month_count',
            'upcoming_birthdays',
            'birthday_count',
            'retirement_employees',
            'retirement_count',
            'medicalWidgets'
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
