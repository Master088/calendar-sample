@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between mb-3">
    <h3>Calendar</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#eventModal" onclick="openCreateModal()">Create Event</button>
</div>

<div id='calendar'></div>

<!-- Event Modal -->
<div class="modal fade" id="eventModal" tabindex="-1" aria-labelledby="eventModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form id="eventForm" method="POST">
        @csrf
        <input type="hidden" name="_method" id="method" value="POST">
        <input type="hidden" name="event_id" id="event_id">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="eventModalLabel">Create Event</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
                <div class="mb-3">
                    <label>Title</label>
                    <input type="text" name="title" id="title" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>Description</label>
                    <textarea name="description" id="description" class="form-control"></textarea>
                </div>
                <div class="mb-3">
                    <label>Start</label>
                    <input type="datetime-local" name="start" id="start" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>End</label>
                    <input type="datetime-local" name="end" id="end" class="form-control">
                </div>
                <div class="mb-3 form-check">
                    <input type="checkbox" name="all_day" id="all_day" class="form-check-input">
                    <label class="form-check-label">All Day</label>
                </div>
                <div class="mb-3">
                    <label>Location</label>
                    <input type="text" name="location" id="location" class="form-control">
                </div>
                <div class="mb-3">
                    <label>Attendees</label>
                    <select name="attendees[]" id="attendees" class="form-select" multiple>
                        @foreach($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                        @endforeach
                    </select>
                </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-danger" id="deleteBtn" style="display:none;">Delete</button>
            <button type="submit" class="btn btn-primary">Save Event</button>
          </div>
        </div>
    </form>
  </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');

    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: '{{ route("events.json") }}',
        selectable: true,
        select: function(info) {
            openCreateModal();
            document.getElementById('start').value = info.startStr.substring(0,16);
            document.getElementById('end').value = info.endStr ? info.endStr.substring(0,16) : '';
        },
        eventClick: function(info) {
            openEditModal(info.event);
        }
    });

    calendar.render();

    // Create modal
    window.openCreateModal = function() {
        document.getElementById('eventForm').reset();
        document.getElementById('eventForm').action = '{{ route("events.store") }}';
        document.getElementById('method').value = 'POST';
        document.getElementById('eventModalLabel').innerText = 'Create Event';
        document.getElementById('deleteBtn').style.display = 'none';
        var modal = new bootstrap.Modal(document.getElementById('eventModal'));
        modal.show();
    }

    // Edit modal
    window.openEditModal = function(event) {
        document.getElementById('eventModalLabel').innerText = 'Edit Event';
        document.getElementById('eventForm').action = '/events/' + event.id;
        document.getElementById('method').value = 'PUT';
        document.getElementById('event_id').value = event.id;
        document.getElementById('title').value = event.title;
        document.getElementById('description').value = event.extendedProps.description;
        document.getElementById('start').value = event.startStr.substring(0,16);
        document.getElementById('end').value = event.endStr ? event.endStr.substring(0,16) : '';
        document.getElementById('all_day').checked = event.allDay;
        document.getElementById('location').value = event.extendedProps.location;

        // attendees
        var attendeesSelect = document.getElementById('attendees');
        for (let i = 0; i < attendeesSelect.options.length; i++) {
            attendeesSelect.options[i].selected = event.extendedProps.attendees.some(a => a.id == attendeesSelect.options[i].value);
        }

        document.getElementById('deleteBtn').style.display = 'inline-block';
        var modal = new bootstrap.Modal(document.getElementById('eventModal'));
        modal.show();

        document.getElementById('deleteBtn').onclick = function() {
            if(confirm('Are you sure you want to delete this event?')) {
                fetch('/events/' + event.id, {
                    method: 'DELETE',
                    headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}'}
                }).then(res => location.reload());
            }
        }
    }

    // Form submit
    document.getElementById('eventForm').addEventListener('submit', function(e) {
        e.preventDefault();
        let form = e.target;
        let formData = new FormData(form);
        let url = form.action;
        let method = document.getElementById('method').value;

        fetch(url, {
            method: method,
            body: formData,
            headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}'}
        }).then(res => location.reload());
    });
});
</script>
@endsection
