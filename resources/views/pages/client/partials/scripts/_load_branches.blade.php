<script>
    // Search is delegated so it continues working when AJAX replaces the branch rows.
    function applyBranchSearch() {
        var query = String($('#branchSearch').val() || '').trim().toLocaleLowerCase();
        var $rows = $('#branches-table tr.branch-item');
        var visible = 0;
        $('#branch-search-no-results').remove();
        $rows.each(function () {
            var haystack = String($(this).attr('data-search') || $(this).text()).toLocaleLowerCase();
            var match = !query || haystack.indexOf(query) !== -1;
            $(this).toggle(match);
            if (match) visible++;
        });
        if (query && $rows.length && visible === 0) {
            $('#branches-table').append('<tr id="branch-search-no-results"><td colspan="3" class="text-center text-muted py-3">No branches match your search.</td></tr>');
        }
        return visible;
    }

    $(document).off('input.branchSearch', '#branchSearch')
        .on('input.branchSearch', '#branchSearch', applyBranchSearch);
    $(document).off('click.branchSearch', '#clearBranchSearch')
        .on('click.branchSearch', '#clearBranchSearch', function () {
            $('#branchSearch').val('');
            applyBranchSearch();
            $('#branchSearch').trigger('focus');
        });

    function setBranchSearchState(enabled, hint) {
        $('#branchSearch, #clearBranchSearch').prop('disabled', !enabled);
        if (hint !== undefined) $('#branchSearchHint').text(hint);
    }

    // Reliable native drag-and-drop, scoped to the current Area + Company.
    // Save on drop (not dragend) so cancelled drags never submit an order.
    var draggedBranchRow = null;
    var branchDropOccurred = false;

    $(document).off('dragstart.branchOrder', '#branches-table tr.branch-item')
        .on('dragstart.branchOrder', '#branches-table tr.branch-item', function (event) {
            var original = event.originalEvent;
            var target = original && original.target ? original.target : event.target;
            if (!$(target).closest('.branch-drag-handle').length) {
                event.preventDefault();
                return;
            }
            draggedBranchRow = this;
            branchDropOccurred = false;
            $(this).addClass('branch-dragging');
            if (original && original.dataTransfer) {
                original.dataTransfer.effectAllowed = 'move';
                original.dataTransfer.setData('text/plain', String($(this).data('id')));
            }
        });

    $(document).off('dragend.branchOrder', '#branches-table tr.branch-item')
        .on('dragend.branchOrder', '#branches-table tr.branch-item', function () {
            $(this).removeClass('branch-dragging');
            $('#branches-table tr.branch-item').removeClass('branch-drop-target');
            draggedBranchRow = null;
            branchDropOccurred = false;
        });

    $(document).off('dragover.branchOrder', '#branches-table tr.branch-item')
        .on('dragover.branchOrder', '#branches-table tr.branch-item', function (event) {
            if (!draggedBranchRow || this === draggedBranchRow) return;
            if (String($(this).attr('data-company-id') || '') !== String($(draggedBranchRow).attr('data-company-id') || '')) return;
            event.preventDefault();
            if (event.originalEvent && event.originalEvent.dataTransfer) event.originalEvent.dataTransfer.dropEffect = 'move';
            var bounds = this.getBoundingClientRect();
            if (event.originalEvent.clientY > bounds.top + bounds.height / 2) $(this).after(draggedBranchRow);
            else $(this).before(draggedBranchRow);
            branchDropOccurred = true;
        });

    // Handle drops on the whole branch table body, including the space after the last row.
    $(document).off('dragover.branchOrderBody', '#branches-table')
        .on('dragover.branchOrderBody', '#branches-table', function (event) {
            if (!draggedBranchRow) return;
            event.preventDefault();
            if (event.originalEvent && event.originalEvent.dataTransfer) event.originalEvent.dataTransfer.dropEffect = 'move';
        });

    $(document).off('drop.branchOrder', '#branches-table')
        .on('drop.branchOrder', '#branches-table', function (event) {
            if (!draggedBranchRow) return;
            event.preventDefault();
            var areaId = window.currentBranchAreaId;
            var companyId = $(draggedBranchRow).attr('data-company-id') || '';
            var branchIds = $('#branches-table tr.branch-item').filter(function () {
                return String($(this).attr('data-company-id') || '') === String(companyId);
            }).map(function () { return Number($(this).data('id')); }).get();
            if (!areaId || !branchIds.length) return;

            $('#branchSearchHint').text('Saving branch order...');
            var csrfToken = $('meta[name="_token"]').attr('content');
            $.ajax({
                url: '/areas/' + encodeURIComponent(areaId) + '/branches/reorder',
                type: 'POST',
                dataType: 'json',
                headers: {
                    'X-CSRF-TOKEN': csrfToken || '',
                    'Accept': 'application/json'
                },
                data: {
                    company_id: companyId === '' ? '' : companyId,
                    branch_ids: branchIds
                },
                success: function () {
                    $('#branchSearchHint').text('Branch order saved.');
                },
                error: function (xhr) {
                    var message = xhr.status === 419
                        ? 'Your session or security token expired. Please refresh the page, sign in again if needed, and retry.'
                        : (xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Unable to save branch order.');
                    alert(message);
                    loadBranches(areaId, selectedBranchId);
                }
            });
        });
</script>

<script>

    /*
    |--------------------------------------------------------------------------
    | Load Branches
    |--------------------------------------------------------------------------
    |
    | Loads all branches belonging to the selected Area.
    |
    */

    function loadBranches(areaId, selectedId = null)
    {
        window.currentBranchAreaId = areaId || null;

        if (!areaId) {

            $('#branchSearch').val('');
            setBranchSearchState(false, 'Select an Area first.');
            $('#branches-table').html(
                emptyRow(3, 'Select an Area first.')
            );

            $('#guards-table').html(
                emptyRow(4, 'Select a Branch.')
            );

            selectedBranchId = null;

            return;

        }

        $('#branchSearch').val('');
        setBranchSearchState(false, 'Loading branches...');
        $('#branches-table').html(
            loadingRow(3, 'Loading branches...')
        );

        $.ajax({

            url: '/areas/' + areaId + '/branches',

            type: 'GET',

            dataType: 'json',

            success: function (branches) {

                let html = '';

                selectedBranchId = null;

                if (branches.length === 0) {

                    setBranchSearchState(false, 'No branches available in this Area.');
                    $('#branches-table').html(
                        emptyRow(3, 'No branches found.')
                    );

                    $('#guards-table').html(
                        emptyRow(4, 'No branches available.')
                    );

                    return;

                }

                let previousCompanyGroup = null;
                $.each(branches, function (index, branch) {

                    let active = '';
                    let companyGroup = branch.company_id == null ? '' : String(branch.company_id);
                    if (companyGroup !== previousCompanyGroup) {
                        let groupLabel = branch.company_name || 'Unassigned Company';
                        html += `<tr class="branch-company-heading" data-company-heading="${escapeHtml(companyGroup)}"><td colspan="3" class="bg-light font-weight-bold text-muted">${escapeHtml(groupLabel)}</td></tr>`;
                        previousCompanyGroup = companyGroup;
                    }

                    if (selectedId && selectedId == branch.id) {

                        active = 'table-primary';

                        selectedBranchId = branch.id;

                    }

                    html += `

                    <tr class="branch-item ${active}" draggable="true"
                        data-id="${branch.id}" data-company-id="${branch.company_id ?? ''}" data-sort-order="${branch.sort_order ?? 0}"
                        data-search="${escapeHtml([branch.name, branch.address, branch.baranggay, branch.province, branch.company_name].filter(Boolean).join(' '))}"
                        style="cursor:pointer;">

                        <td>
                            <span class="branch-drag-handle text-muted mr-2" draggable="true" title="Drag to reorder within this company" style="cursor:grab; user-select:none;"><i class="fa fa-grip-vertical"></i></span>
                            <strong>${escapeHtml(branch.name ?? '')} ${branch.company_name ? '<span class=\"badge badge-info ml-1\">' + escapeHtml(branch.company_name) + '</span>' : '<span class=\"badge badge-light ml-1\">Unassigned</span>'}</strong>

                            <br>

                            <small class="text-muted branch-address" style="display:block; max-width:100%; white-space:normal; overflow-wrap:anywhere; word-break:break-word;">

                                ${escapeHtml(branch.address ?? '')}

                            </small>

                            <small class="text-muted branch-location" style="display:block; max-width:100%; white-space:normal; overflow-wrap:anywhere; word-break:break-word;">

                                ${escapeHtml(branch.baranggay ?? '')}

                                ${branch.baranggay && branch.province ? ', ' : ''}

                                ${escapeHtml(branch.province ?? '')}

                            </small>

                        </td>

                        <td class="text-center">

                            <small class="d-block">Weekdays: ${formatTime(branch.operation_start)} - ${formatTime(branch.operation_end)}</small>
                            <small class="d-block">Sat: ${branch.is_closed_saturday ? 'Closed' : formatTime(branch.operation_saturday_start) + ' - ' + formatTime(branch.operation_saturday_end)}</small>
                            <small class="d-block">Sun: ${branch.is_closed_sunday ? 'Closed' : formatTime(branch.operation_sunday_start) + ' - ' + formatTime(branch.operation_sunday_end)}</small>

                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-primary btn-edit-branch"
                                data-id="${branch.id}"
                                data-company-id="${branch.company_id ?? ''}"
                                data-assigned-guard-count="${branch.assigned_guard_count ?? 1}"
                                data-name="${escapeHtml(branch.name ?? '')}"
                                data-address="${escapeHtml(branch.address ?? '')}"
                                data-baranggay="${escapeHtml(branch.baranggay ?? '')}"
                                data-province="${escapeHtml(branch.province ?? '')}"
                                data-operation-start="${branch.operation_start ?? ''}"
                                data-operation-end="${branch.operation_end ?? ''}"
                                data-operation-saturday-start="${branch.operation_saturday_start ?? ''}"
                                data-operation-saturday-end="${branch.operation_saturday_end ?? ''}"
                                data-operation-sunday-start="${branch.operation_sunday_start ?? ''}"
                                data-operation-sunday-end="${branch.operation_sunday_end ?? ''}"
                                data-is-closed-saturday="${branch.is_closed_saturday ? 1 : 0}"
                                data-is-closed-sunday="${branch.is_closed_sunday ? 1 : 0}">
                                <i class="fa fa-edit"></i> Edit
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-info btn-move-branch mt-1"
                                data-id="${branch.id}" data-name="${escapeHtml(branch.name ?? '')}" data-area-id="${areaId}">
                                <i class="fa fa-exchange-alt"></i> Move
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger btn-delete-branch mt-1"
                                data-id="${branch.id}" data-name="${escapeHtml(branch.name ?? '')}">
                                <i class="fa fa-trash"></i> Delete
                            </button>
                        </td>
                    </tr>

                `;

                });

                $('#branches-table').html(html);
                setBranchSearchState(true, branches.length + ' branch(es). Drag the handle to reorder within each company.');
                applyBranchSearch();

                /*
                |--------------------------------------------------------------------------
                | Auto-load selected Branch Guards
                |--------------------------------------------------------------------------
                */

                if (selectedBranchId) {

                    loadBranchGuards(selectedBranchId);

                } else {

                    $('#guards-table').html(
                        emptyRow(4, 'Select a Branch.')
                    );

                }

            },

            error: function () {

                setBranchSearchState(false, 'Unable to search branches until they load.');
                $('#branches-table').html(
                    errorRow(3, 'Unable to load branches.')
                );

                $('#guards-table').html(
                    errorRow(4, 'Unable to load guards.')
                );

            }

        });

    }

</script>
