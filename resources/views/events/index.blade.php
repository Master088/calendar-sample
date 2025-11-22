@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Calendar</h3>
    <div>
        <button class="btn btn-primary" id="createEventBtn">Create Event</button>
        <a href="{{ route('events.upcoming') }}" class="btn btn-secondary">Upcoming Events</a>
    </div>
</div>

<div id='calendar'></div>

<!-- Event Modal -->
<div class="modal fade" id="eventModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="eventForm">
        @csrf
        <input type="hidden" id="method" value="POST">
        <input type="hidden" name="event_id" id="event_id">

        <div class="modal-header">
          <h5 class="modal-title" id="modalTitle">Create Event</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">

          <div class="mb-2">
            <label>Title</label>
            <input type="text" name="title" id="title" class="form-control" required>
          </div>

          <div class="mb-2">
            <label>Description</label>
            <textarea name="description" id="description" class="form-control"></textarea>
          </div>

          <div class="mb-2">
            <label>Start</label>
            <input type="datetime-local" name="start" id="start" class="form-control" required>
          </div>

          <div class="mb-2">
            <label>End</label>
            <input type="datetime-local" name="end" id="end" class="form-control">
          </div>

          <div class="mb-2">
            <label>Location</label>
            <input type="text" name="location" id="location" class="form-control">
          </div>

          <div class="mb-2">
            <label>Attendees</label>
            <select name="attendees[]" id="attendees" class="form-select" multiple>
                @foreach($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                @endforeach
            </select>
          </div>

        </div>

        <div class="modal-footer">
          <button type="submit" class="btn btn-primary" id="saveBtn">Save</button>
          <button type="button" class="btn btn-warning" id="cancelBtn" style="display:none;">Cancel Event</button>
          <button type="button" class="btn btn-danger" id="deleteBtn" style="display:none;">Delete</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>

      </form>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {

    var calendarEl = document.getElementById('calendar');

    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        selectable: true,
        editable: true,
        events: '{{ route("events.json") }}',

        select: function(info){
            clearModal();
            document.getElementById('modalTitle').innerText = "Create Event";
            document.getElementById('start').value = info.startStr + "T00:00";
            if(info.endStr){
                document.getElementById('end').value = info.endStr + "T00:00";
            }
            new bootstrap.Modal(document.getElementById('eventModal')).show();
        },

        eventClick: function(info){
            clearModal();
            fillModal(info);
            new bootstrap.Modal(document.getElementById('eventModal')).show();
        },

        eventContent: function(arg) {
            let container = document.createElement('div');
            let titleText = arg.event.title;

            if(arg.event.extendedProps.is_cancelled){
                // Add strikethrough for canceled events
                container.style.textDecoration = 'line-through';
            }

            container.innerText = titleText;
            return { domNodes: [container] };
        }
    });

    calendar.render();

    // CREATE BUTTON CLICK
    document.getElementById('createEventBtn').addEventListener('click', function(){
        clearModal();
        document.getElementById('modalTitle').innerText = "Create Event";
        new bootstrap.Modal(document.getElementById('eventModal')).show();
    });

    // ------ CLEAR MODAL ------
    function clearModal(){
        document.getElementById('eventForm').reset();
        document.getElementById('event_id').value = '';
        document.getElementById('method').value = 'POST';
        document.getElementById('cancelBtn').style.display = 'none';
        document.getElementById('deleteBtn').style.display = 'none';

        let attendeeSelect = document.getElementById('attendees');
        Array.from(attendeeSelect.options).forEach(opt => opt.selected = false);
    }

    // ------ FILL MODAL WITH EVENT DETAILS ------
    function fillModal(info){
        let e = info.event.extendedProps;

        document.getElementById('modalTitle').innerText = e.is_cancelled ? "Edit Event (CANCELED)" : "Edit Event";
        document.getElementById('title').value = info.event.title;
        document.getElementById('description').value = e.description;
        document.getElementById('location').value = e.location;
        document.getElementById('event_id').value = info.event.id;
        document.getElementById('method').value = 'PUT';

        document.getElementById('start').value = info.event.startStr.slice(0,16);
        if(info.event.endStr){
            document.getElementById('end').value = info.event.endStr.slice(0,16);
        }

        // Preselect attendees
        let attendeeSelect = document.getElementById('attendees');
        Array.from(attendeeSelect.options).forEach(opt => opt.selected = false);

        if(e.attendees){
            e.attendees.forEach(u => {
                let option = attendeeSelect.querySelector('option[value="'+u.id+'"]');
                if(option) option.selected = true;
            });
        }

        // Show Cancel + Delete buttons
        document.getElementById('cancelBtn').style.display = 'inline-block';
        document.getElementById('deleteBtn').style.display = 'inline-block';
    }

    // ------ SAVE EVENT (CREATE/UPDATE) ------
    document.getElementById('eventForm').addEventListener('submit', function(e){
        e.preventDefault();

        let id = document.getElementById('event_id').value;
        let method = document.getElementById('method').value;

        let url = method === 'POST'
            ? '{{ route("events.store") }}'
            : '/events/' + id;

        let formData = new FormData(this);

        if(method === 'PUT'){
            formData.append('_method', 'PUT');
        }

        fetch(url, {
            method: 'POST',
            headers: {'X-CSRF-TOKEN':'{{ csrf_token() }}'},
            body: formData
        })
        .then(res => res.json())
        .then(() => location.reload())
        .catch(err => console.error(err));
    });

    // ------ DELETE EVENT ------
    document.getElementById('deleteBtn').addEventListener('click', function(){
        let id = document.getElementById('event_id').value;
        if(!id) return;

        if(confirm("Delete this event?")){
            fetch('/events/'+id, {
                method:'POST',
                headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}'},
                body: new URLSearchParams({'_method':'DELETE'})
            })
            .then(res => res.json())
            .then(() => location.reload())
            .catch(err => console.error(err));
        }
    });

    // ------ CANCEL EVENT ------
    document.getElementById('cancelBtn').addEventListener('click', function(){
        let id = document.getElementById('event_id').value;
        if(!id) return;

        if(confirm("Cancel this event?")){
            fetch('/events/' + id + '/cancel', {
                method:'POST',
                headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}'},
                body: new URLSearchParams({'_method':'PUT'})
            })
            .then(res => res.json())
            .then(() => location.reload())
            .catch(err => console.error(err));
        }
    });

});
</script>
@endsection
