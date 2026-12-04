<script>

    /*
    |--------------------------------------------------------------------------
    | Open Assign Area Guard Modal
    |--------------------------------------------------------------------------
    */

    $('#btnAssignAreaGuard').click(function () {

        if (!selectedAreaId) {

            alert('Please select an Area first.');

            return;

        }

        clearErrors('#assign-area-errors');

        $('#assignAreaGuardForm')[0].reset();

        $('#assign_area_id').val(selectedAreaId);

        $('#assignAreaGuardModal').modal('show');

    });


    /*
    |--------------------------------------------------------------------------
    | Assign Guard to Area
    |--------------------------------------------------------------------------
    */

    $('#assignAreaGuardForm').submit(function (e) {

        e.preventDefault();

        clearErrors('#assign-area-errors');

        let form = $(this);

        $.ajax({

            url: "{{ route('areas.assign.guard') }}",

            type: "POST",

            data: form.serialize(),

            beforeSend:function(){

                form.find('button[type=submit]')
                    .prop('disabled', true)
                    .html('<i class="fa fa-spinner fa-spin"></i> Assigning...');

            },

            success:function(response){

                $('#assignAreaGuardModal').modal('hide');

                form[0].reset();

                loadAreaGuards(selectedAreaId);

            },

            error:function(xhr){

                if(xhr.status === 422){

                    showErrors(
                        '#assign-area-errors',
                        xhr.responseJSON.errors
                    );

                }else{

                    alert('Unable to assign guard.');

                }

            },

            complete:function(){

                form.find('button[type=submit]')
                    .prop('disabled', false)
                    .html('<i class="fa fa-user-plus"></i> Assign');

            }

        });

    });



    // Open editor for an employee already assigned to the selected Area.
    $(document).on('click', '.btn-edit-area-guard', function () {
        const guard = $(this).data('guard');
        if (!selectedAreaId || !guard) return;
        clearErrors('#edit-area-guard-errors');
        $('#edit_area_guard_area_id').val(selectedAreaId);
        $('#edit_area_guard_user_id').val(guard.id);
        $('#edit_area_guard_employee_name').text((guard.employee_no ? guard.employee_no + ' - ' : '') + (guard.name || ''));
        $('#edit_area_guard_company_ids').val((guard.assigned_company_ids || []).map(String));
        $('#editAreaGuardCompaniesModal').modal('show');
    });

    $('#editAreaGuardCompaniesForm').submit(function (e) {
        e.preventDefault();
        clearErrors('#edit-area-guard-errors');
        const form = $(this);
        $.ajax({
            url: "{{ route('areas.update.guard.companies') }}",
            type: 'POST',
            data: form.serialize(),
            success: function () {
                $('#editAreaGuardCompaniesModal').modal('hide');
                loadAreaGuards(selectedAreaId);
            },
            error: function (xhr) {
                if (xhr.status === 422) showErrors('#edit-area-guard-errors', xhr.responseJSON.errors || {});
                else alert('Unable to update the area personnel assignment.');
            }
        });
    });

</script>
