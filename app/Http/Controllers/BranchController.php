<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BranchController extends Controller
{
    /**
     * Store a newly created Branch.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([

            'area_id' => 'required|exists:areas,id',
            'company_id' => 'nullable|exists:companies,id',

            'name' => 'required|string|max:255',

            'assigned_guard_count' => 'sometimes|required|integer|min:1|max:500',

            'address' => 'nullable|string',

            'province' => 'nullable|string|max:255',

            'baranggay' => 'nullable|string|max:255',

            'operation_start' => 'nullable|date_format:H:i',

            'operation_end' => 'nullable|date_format:H:i|after:operation_start',

            'operation_saturday_start' => 'nullable|date_format:H:i',

            'operation_saturday_end' => 'nullable|date_format:H:i|after:operation_saturday_start',

            'operation_sunday_start' => 'nullable|date_format:H:i',

            'operation_sunday_end' => 'nullable|date_format:H:i|after:operation_sunday_start',

            'is_closed_saturday' => 'nullable|boolean',

            'is_closed_sunday' => 'nullable|boolean',

        ]);

        if (!empty($validated['company_id'])) {
            $area = \App\Models\Area::findOrFail($validated['area_id']);
            abort_unless(\App\Models\Company::where('id', $validated['company_id'])->where('client_id', $area->client_id)->exists(), 422, 'Selected Company does not belong to this Client.');
        }

        $validated['assigned_guard_count'] = (int) ($validated['assigned_guard_count'] ?? 1);
        $validated['sort_order'] = ((int) Branch::where('area_id', $validated['area_id'])->where('company_id', $validated['company_id'] ?? null)->max('sort_order')) + 1;
        $validated['is_closed_saturday'] = $request->boolean('is_closed_saturday');
        $validated['is_closed_sunday'] = $request->boolean('is_closed_sunday');

        $branch = Branch::create($validated);

        return response()->json([

            'success' => true,

            'id' => $branch->id,

            'message' => 'Branch created successfully.'

        ]);
    }

    /**
     * Update Branch.
     */
    public function update(Request $request, Branch $branch)
    {
        $validated = $request->validate([

            'company_id' => 'nullable|exists:companies,id',

            'name' => 'required|string|max:255',

            'assigned_guard_count' => 'sometimes|required|integer|min:1|max:500',

            'address' => 'nullable|string',

            'province' => 'nullable|string|max:255',

            'baranggay' => 'nullable|string|max:255',

            'operation_start' => 'nullable|date_format:H:i',

            'operation_end' => 'nullable|date_format:H:i|after:operation_start',

            'operation_saturday_start' => 'nullable|date_format:H:i',

            'operation_saturday_end' => 'nullable|date_format:H:i|after:operation_saturday_start',

            'operation_sunday_start' => 'nullable|date_format:H:i',

            'operation_sunday_end' => 'nullable|date_format:H:i|after:operation_sunday_start',

            'is_closed_saturday' => 'nullable|boolean',

            'is_closed_sunday' => 'nullable|boolean',

        ]);

        if (!empty($validated['company_id'])) {
            $area = $branch->area;
            abort_unless(\App\Models\Company::where('id', $validated['company_id'])->where('client_id', $area->client_id)->exists(), 422, 'Selected Company does not belong to this Client.');
        }

        $validated['is_closed_saturday'] = $request->boolean('is_closed_saturday');
        $validated['is_closed_sunday'] = $request->boolean('is_closed_sunday');

        $newCompanyId = $validated['company_id'] ?? null;
        if ((string) $newCompanyId !== (string) $branch->company_id) {
            $validated['sort_order'] = ((int) Branch::where('area_id', $branch->area_id)->where('company_id', $newCompanyId)->where('id', '!=', $branch->id)->max('sort_order')) + 1;
        }

        $branch->update($validated);

        return response()->json([

            'success' => true,

            'message' => 'Branch updated successfully.'

        ]);
    }

    /**
     * Soft-delete a branch. Its guards and historical records remain stored.
     */
    public function destroy(Branch $branch)
    {
        $branch->delete();

        return response()->json([
            'success' => true,
            'message' => 'Branch moved to the deleted branches list. Its records have been retained.',
        ]);
    }

    /**
     * Move a branch to another area belonging to the same client.
     * Guard assignments and branch-linked history remain attached to the branch.
     */
    public function moveToArea(Request $request, Branch $branch)
    {
        $validated = $request->validate([
            'area_id' => 'required|integer|exists:areas,id',
        ]);

        $destinationArea = \App\Models\Area::findOrFail($validated['area_id']);
        $sourceArea = $branch->area;

        abort_unless($sourceArea && $destinationArea->client_id === $sourceArea->client_id, 422,
            'The destination Area must belong to the same Client.');

        if ($branch->company_id && !\App\Models\Company::where('id', $branch->company_id)
            ->where('client_id', $destinationArea->client_id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'The branch company does not belong to the destination Area client.',
            ], 422);
        }

        $branch->area_id = $destinationArea->id;
        $branch->sort_order = ((int) Branch::where('area_id', $destinationArea->id)->where('company_id', $branch->company_id)->max('sort_order')) + 1;
        $branch->save();

        return response()->json([
            'success' => true,
            'message' => 'Branch moved successfully. Assigned guards and branch-linked records were retained.',
        ]);
    }


    /** Persist drag-and-drop order within one area and company. */
    public function reorderInArea(Request $request, \App\Models\Area $area)
    {
        $validated = $request->validate([
            'company_id' => 'nullable|integer',
            'branch_ids' => 'required|array|min:1',
            'branch_ids.*' => 'required|integer|distinct|exists:branches,id',
        ]);

        $companyId = $validated['company_id'] ?? null;
        $branches = Branch::where('area_id', $area->id)->where('company_id', $companyId)
            ->whereIn('id', $validated['branch_ids'])->get()->keyBy('id');

        abort_unless($branches->count() === count($validated['branch_ids']), 422, 'The selected branches must belong to the same area and company.');

        DB::transaction(function () use ($validated, $branches) {
            foreach ($validated['branch_ids'] as $index => $id) {
                $branches[$id]->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Branch order saved.']);
    }

    /**
     * Load Guards assigned to Branch.
     */
    public function guards(Branch $branch)
    {
        return response()->json(

            $branch->users()
                ->with('position')
                ->orderBy('name')
                ->get()

        );
    }

    /**
     * Assign Guard to Branch.
     */
    public function assignGuard(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'user_id' => 'required|exists:users,id',
        ]);

        $guard = User::with('position')->findOrFail($validated['user_id']);
        if (!$guard->position || !in_array($guard->position->name, ['Security Guard', 'Security Officer', 'Roving Guard', 'Area Supervisor'], true)) {
            return response()->json([
                'message' => 'Only Security Guard, Security Officer, Roving Guard, and Area Supervisor employees can be assigned.',
                'errors' => ['user_id' => ['Select an employee with an eligible security position.']],
            ], 422);
        }

        $branch = Branch::findOrFail($validated['branch_id']);

        $branch->users()->syncWithoutDetaching([

            $validated['user_id']

        ]);

        return response()->json([

            'success' => true,

            'message' => 'Guard assigned successfully.'

        ]);
    }

    /**
     * Remove Guard from Branch.
     */
    public function removeGuard(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'user_id' => 'required|exists:users,id',
        ]);

        $branch = Branch::findOrFail($validated['branch_id']);

        $branch->users()->detach($validated['user_id']);

        return response()->json([

            'success' => true,

            'message' => 'Guard removed successfully.'

        ]);
    }

    /**
     * Return guards not yet assigned to this Branch.
     */
    public function availableGuards(Branch $branch)
    {
        $assigned = $branch->users()->pluck('users.id');

        return response()->json(

            User::with('position')
                ->whereNotIn('id', $assigned)
                ->whereHas('position', function ($query) {
                    $query->whereIn('name', ['Security Guard', 'Security Officer', 'Roving Guard', 'Area Supervisor']);
                })
                ->orderBy('name')
                ->get([
                    'id',
                    'employee_no',
                    'name',
                    'position_id'
                ])

        );
    }
}
