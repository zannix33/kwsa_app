<div class="modal fade"
     id="assignAreaGuardModal"
     tabindex="-1"
     role="dialog"
     aria-labelledby="assignAreaGuardModalLabel"
     aria-hidden="true">

    <div class="modal-dialog" role="document">

        <form id="assignAreaGuardForm">

            @csrf

            <input type="hidden"
                   name="area_id"
                   id="assign_area_id">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title"
                        id="assignAreaGuardModalLabel">

                        Assign Guard to Area

                    </h5>

                    <button type="button"
                            class="close"
                            data-dismiss="modal">

                        <span>&times;</span>

                    </button>

                </div>

                <div class="modal-body">

                    <div class="alert alert-danger d-none"
                         id="assign-area-errors">
                    </div>

                    <div class="form-group">

                        <label>
                            Select Guard
                        </label>

                        <select name="user_id"
                                class="form-control"
                                required>

                            <option value="">
                                -- Select Guard --
                            </option>

                            @foreach($guards as $guard)

                                <option value="{{ $guard->id }}">

                                    {{ $guard->employee_no }}
                                    -
                                    {{ $guard->name }}
                                    ({{ optional($guard->position)->name }})

                                </option>

                            @endforeach

                        </select>

                    </div>

                    <div class="form-group">
                        <label for="assign_area_company_ids">Companies (select one or more)</label>
                        <select name="company_ids[]" id="assign_area_company_ids" class="form-control" multiple required size="5">
                            @foreach($client->companies()->where('active', 1)->orderBy('name')->get() as $companyOption)
                                <option value="{{ $companyOption->id }}">{{ $companyOption->name }}</option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">The employee remains assigned to this one area. Select every company they will serve within it.</small>
                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-dismiss="modal">

                        Cancel

                    </button>

                    <button type="submit"
                            class="btn btn-success">

                        <i class="fa fa-user-plus"></i>

                        Assign

                    </button>

                </div>

            </div>

        </form>

    </div>

</div>


<div class="modal fade" id="editAreaGuardCompaniesModal" tabindex="-1" role="dialog" aria-labelledby="editAreaGuardCompaniesLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="editAreaGuardCompaniesForm">
            @csrf
            <input type="hidden" name="area_id" id="edit_area_guard_area_id">
            <input type="hidden" name="user_id" id="edit_area_guard_user_id">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editAreaGuardCompaniesLabel">Edit Area Personnel Assignment</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none" id="edit-area-guard-errors"></div>
                    <p class="mb-2"><strong id="edit_area_guard_employee_name"></strong></p>
                    <div class="form-group mb-0">
                        <label for="edit_area_guard_company_ids">Assigned Companies</label>
                        <select name="company_ids[]" id="edit_area_guard_company_ids" class="form-control" multiple size="7">
                            @foreach($client->companies()->where('active', 1)->orderBy('name')->get() as $companyOption)
                                <option value="{{ $companyOption->id }}">{{ $companyOption->name }}</option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">Select one or more companies. Leave all unselected if this employee should remain assigned to the area without a company allocation.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>
