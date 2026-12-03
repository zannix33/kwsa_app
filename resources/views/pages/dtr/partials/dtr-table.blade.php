<div class="card">

    <div class="card-body">

        <div class="mb-3">

            <button type="button"
                    id="markSundays"
                    class="btn btn-warning btn-sm">

                Sundays Rest Day

            </button>

        </div>

        <div class="mb-3">

            <button type="button"
                    id="addRow"
                    class="btn btn-success">

                <i class="fa fa-plus"></i>

                Add Extended Hours

            </button>

        </div>

        <input
            type="hidden"
            id="employee_id"
            value="{{ $user->id }}">

        <div class="table-responsive">



            <table
                class="table table-bordered table-sm"
                id="dtrTableBody"
            >

                <thead>

                <tr>

                    <th width="36" class="text-center">&nbsp;</th>
                    <th>Date</th>
                    <th>Day</th>

                    <th width="220">Area</th>

                    <th width="220">Branch</th>
                    <th width="220">Company (No Branch)</th>
                    <th width="220">Event</th>

                    <th>Operation Start</th>
                    <th>Operation End</th>

                    <th>Break</th>

                    <th>Scheduled</th>

                    <th>Time In</th>
                    <th>Time Out</th>

                    <th>Regular</th>
                    <th>OT</th>
                    <th>EH</th>
                    <th>ND</th>
                    <th>Late</th>
                    <th>UT</th>

                    <th>Rest</th>
                    <th>Reg Holiday</th>
                    <th>Sp Holiday</th>
                    <th>Extended</th>

                    <th>Remarks</th>

                </tr>

                </thead>

                <tbody id="dtrRows">

                @foreach($period as $date)

                    <tr>

                        <td class="text-center align-middle">
                            <button type="button"
                                    class="btn btn-link text-danger p-0 removeRow"
                                    title="Remove this date"
                                    aria-label="Remove this date"
                                    style="font-size: 22px; line-height: 1; text-decoration: none;">
                                &times;
                            </button>
                        </td>

                        <td>

                            {{ $date->format('M d, Y') }}

                            <input type="hidden"
                                   name="records[{{ $loop->index }}][work_date]"
                                   value="{{ $date->format('Y-m-d') }}">

                        </td>

                        <td>{{ $date->format('l') }}</td>

                        <td style="min-width: 150px;">

                            <select
                                name="records[{{ $loop->index }}][area_id]"
                                class="form-control area-select">

                                <option value="">Select Area</option>

                                @foreach($areas as $area)

                                    <option value="{{ $area->id }}">

                                        {{ $area->name }}

                                    </option>

                                @endforeach

                            </select>

                        </td>

                        <td style="min-width: 150px;">

                            <select
                                name="records[{{ $loop->index }}][branch_id]"
                                class="form-control branch-select">

                                <option value="">No Branch</option>

                            </select>

                        </td>

                        <td style="min-width: 180px;">
                            <select name="records[{{ $loop->index }}][company_id]" class="form-control company-select">
                                <option value="">Select Company</option>
                            </select>
                        </td>



                        <td style="min-width: 180px;">
                            <select name="records[{{ $loop->index }}][company_event_id]" class="form-control event-select" disabled><option value="">No Event</option></select>
                        </td>

                        <td>
                            <input type="time"
                                   class="form-control military-time operation_start"
                                   name="records[{{ $loop->index }}][operation_start]">
                        </td>

                        <td>
                            <input type="time"
                                   class="form-control military-time operation_end"
                                   name="records[{{ $loop->index }}][operation_end]">
                        </td>

                        <td>
                            <input type="number"
                                   class="form-control break_minutes"
                                   value="60"
                                   name="records[{{ $loop->index }}][break_minutes]">
                        </td>

                        <td>
                            <input type="text"
                                   readonly
                                   class="form-control scheduled_hours">

                            <input type="hidden"
                                   class="scheduled_hours_hidden"
                                   name="records[{{ $loop->index }}][scheduled_hours]">
                        </td>

                        <td>
                            <input type="time"
                                   class="form-control military-time time_in"
                                   name="records[{{ $loop->index }}][time_in]">
                        </td>

                        <td>
                            <input type="time"
                                   class="form-control military-time time_out"
                                   name="records[{{ $loop->index }}][time_out]">
                        </td>

                        <td>
                            <input type="text"
                                   readonly
                                   class="form-control regular_hours">

                            <input type="hidden"
                                   class="regular_hours_hidden"
                                   name="records[{{ $loop->index }}][regular_hours]">
                        </td>

                        <td>
                            <input type="text"
                                   readonly
                                   class="form-control overtime_hours">

                            <input type="hidden"
                                   class="overtime_hours_hidden"
                                   name="records[{{ $loop->index }}][overtime_hours]">
                        </td>

                        <td>
                            <input type="text"
                                   readonly
                                   class="form-control extended_hours">

                            <input type="hidden"
                                   class="extended_hours_hidden"
                                   name="records[{{ $loop->index }}][extended_hours]">

                        </td>

                        <td>
                            <input type="text"
                                   readonly
                                   class="form-control nd_hours">

                            <input type="hidden"
                                   class="nd_hours_hidden"
                                   name="records[{{ $loop->index }}][night_differential_hours]">
                        </td>

                        <td>
                            <input type="text"
                                   readonly
                                   class="form-control late_hours">

                            <input type="hidden"
                                   class="late_hours_hidden"
                                   name="records[{{ $loop->index }}][late_hours]">
                        </td>

                        <td>
                            <input type="text"
                                   readonly
                                   class="form-control undertime_hours">

                            <input type="hidden"
                                   class="undertime_hours_hidden"
                                   name="records[{{ $loop->index }}][undertime_hours]">
                        </td>

                        <td>
                            <input type="checkbox"
                                   class="rest_day"
                                   name="records[{{ $loop->index }}][is_rest_day]">
                        </td>

                        <td>
                            <input type="checkbox"
                                   name="records[{{ $loop->index }}][is_holiday]">
                        </td>

                        <td class="text-center">

                            <input
                                type="checkbox"
                                class="special_holiday"
                                name="records[{{ $loop->index }}][special_holiday]"
                                value="1">

                        </td>

                        <td class="text-center">

                            <input
                                type="checkbox"
                                class="extended_hours"
                                name="records[{{ $loop->index }}][is_extended_hours]"
                                value="1">

                        </td>

                        <td>
                            <input type="text"
                                   class="form-control"
                                   name="records[{{ $loop->index }}][remarks]">
                        </td>

                    </tr>

                @endforeach

                </tbody>

            </table>
            <input
                type="hidden"
                id="rowIndex"
                value="{{ count($period) }}">

        </div>

    </div>

</div>


