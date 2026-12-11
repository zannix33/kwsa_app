<?php

namespace App\Http\Controllers;

use App\Models\EmployeeMedicalExamination;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EmployeeMedicalExaminationController extends Controller
{
    private $types = [
        'physical' => 'Physical Examination',
        'neuro_psychological' => 'Neuro-Psychological Test',
        'drug' => 'Drug Testing',
    ];

    private function authorizeHr()
    {
        abort_unless(auth()->check() && auth()->user()->department_type === 'Admin', 403);
    }

    public function store(Request $request, User $employee)
    {
        $this->authorizeHr();
        abort_unless($employee->department_type === 'Operations', 404);

        $data = $request->validate([
            'test_type' => 'required|in:physical,neuro_psychological,drug',
            'status' => 'required|in:completed,pending',
            'completed_at' => 'nullable|required_if:status,completed|date',
            'provider' => 'nullable|string|max:255',
            'document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'remarks' => 'nullable|string|max:5000',
        ]);

        $data['user_id'] = $employee->id;
        $data['entered_by'] = auth()->id();
        $data['updated_by'] = auth()->id();
        if ($data['status'] === 'completed' && !empty($data['completed_at'])) {
            $data['next_due_at'] = Carbon::parse($data['completed_at'])->addYearNoOverflow()->toDateString();
        } else {
            $data['completed_at'] = null;
            $data['next_due_at'] = null;
        }
        if ($request->hasFile('document')) {
            $data['document_path'] = $request->file('document')->store('medical-examinations/'.$employee->id, 'local');
        }
        unset($data['document']);
        EmployeeMedicalExamination::create($data);

        return back()->with('success', $this->types[$data['test_type']].' record added.');
    }

    public function download(EmployeeMedicalExamination $examination)
    {
        $this->authorizeHr();
        abort_unless($examination->employee && $examination->employee->department_type === 'Operations', 404);
        abort_unless($examination->document_path && Storage::disk('local')->exists($examination->document_path), 404);
        return Storage::disk('local')->download($examination->document_path);
    }
}
