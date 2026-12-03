@foreach($client->companies as $eventCompany)
<div class="modal fade" id="companyEvents{{ $eventCompany->id }}" tabindex="-1" role="dialog" aria-hidden="true">
 <div class="modal-dialog modal-lg modal-dialog-centered" role="document"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title">{{ $eventCompany->name }} — Events</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
  <div class="modal-body">
   <div class="d-flex justify-content-between align-items-center mb-3"><span class="text-muted">Manage additional-post events for this company.</span><button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addEvent{{ $eventCompany->id }}" data-dismiss="modal"><i class="fa fa-plus"></i> Add Event</button></div>
   <div class="table-responsive"><table class="table table-sm table-bordered"><thead class="thead-light"><tr><th>Event</th><th>Dates</th><th>Area / Branch</th><th>Payroll</th><th>Status</th><th>Actions</th></tr></thead><tbody>
   @forelse($eventCompany->events as $event)
    <tr><td>{{ $event->name }}</td><td>{{ $event->start_date->format('M d, Y') }}@if($event->end_date->format('Y-m-d') !== $event->start_date->format('Y-m-d') )<br>{{ $event->end_date->format('M d, Y') }}@endif</td><td>{{ $event->area->name ?? '-' }}<br><small>{{ $event->branch->name ?? 'Company/Area event' }}</small></td><td>@if($event->payment_handling==='paid_on_day')<span class="badge badge-warning">Paid on day</span>@else<span class="badge badge-info">Regular payroll</span>@endif</td><td>@if($event->active)<span class="badge badge-success">Active</span>@else<span class="badge badge-secondary">Inactive</span>@endif</td><td class="text-nowrap"><button class="btn btn-sm btn-warning" data-toggle="modal" data-target="#editEvent{{ $event->id }}" data-dismiss="modal">Edit</button><form class="d-inline" method="POST" action="{{ route('clients.company-events.destroy',[$client,$eventCompany,$event]) }}" onsubmit="return confirm('Delete this event?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Delete</button></form></td></tr>
   @empty<tr><td colspan="6" class="text-center text-muted">No events created for this company.</td></tr>@endforelse
   </tbody></table></div>
  </div><div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Close</button></div>
 </div></div>
</div>

<div class="modal fade" id="addEvent{{ $eventCompany->id }}" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
 <form method="POST" action="{{ route('clients.company-events.store',[$client,$eventCompany]) }}">@csrf
 <div class="modal-header"><h5 class="modal-title">Add Event — {{ $eventCompany->name }}</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div><div class="modal-body">
 @include('pages.client.partials.modals._company_event_fields',['event'=>null,'company'=>$eventCompany,'areas'=>$areas])
 </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button class="btn btn-primary">Save Event</button></div></form>
 </div></div></div>
 @foreach($eventCompany->events as $event)
 <div class="modal fade" id="editEvent{{ $event->id }}" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
 <form method="POST" action="{{ route('clients.company-events.update',[$client,$eventCompany,$event]) }}">@csrf @method('PUT')
 <div class="modal-header"><h5 class="modal-title">Edit Event — {{ $eventCompany->name }}</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div><div class="modal-body">
 @include('pages.client.partials.modals._company_event_fields',['event'=>$event,'company'=>$eventCompany,'areas'=>$areas])
 </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button class="btn btn-primary">Save Changes</button></div></form>
 </div></div></div>
 @endforeach
@endforeach
