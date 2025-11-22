@extends('layouts.app')

@section('content')
<div class="mb-3 d-flex justify-content-between align-items-center">
    <h3>Upcoming Events</h3>
    <a href="{{ route('events.index') }}" class="btn btn-secondary">Back to Calendar</a>
</div>

<div id="upcomingEvents">
    <div class="text-center mt-3">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){

    const container = document.getElementById('upcomingEvents');

    function renderEvents(events) {
        if(events.length === 0){
            container.innerHTML = '<div class="alert alert-info">No upcoming events.</div>';
            return;
        }

        let html = '<div class="list-group">';
        events.forEach(event => {
            const isCancelled = event.is_cancelled ? 'text-muted bg-light' : '';
            const strikeTitle = event.is_cancelled ? 'text-decoration-line-through' : '';
            const canceledBadge = event.is_cancelled ? '<span class="badge bg-danger ms-2">CANCELED</span>' : '';

            let attendees = '';
            if(event.attendees.length > 0){
                attendees = event.attendees.map(a => a.name).join(', ');
            }

            let endTime = event.end ? ` - ${new Date(event.end).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}` : '';

            html += `
                <div class="list-group-item list-group-item-action flex-column align-items-start mb-2 ${isCancelled}">
                    <div class="d-flex w-100 justify-content-between">
                        <h5 class="mb-1 ${strikeTitle}">
                            ${event.title} ${canceledBadge}
                        </h5>
                        <small>
                            ${new Date(event.start).toLocaleDateString([], {month: 'short', day:'2-digit', year:'numeric'})} ${new Date(event.start).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}${endTime}
                        </small>
                    </div>
                    ${event.description ? `<p class="mb-1 ${event.is_cancelled ? 'text-muted' : ''}">${event.description}</p>` : ''}
                    ${event.location ? `<small class="${event.is_cancelled ? 'text-muted' : ''}">Location: ${event.location}</small><br>` : ''}
                    <small class="${event.is_cancelled ? 'text-muted' : ''}">Attendees: ${attendees}</small>
                    <div class="mt-2">
                        <a href="/events/${event.id}" class="btn btn-sm btn-primary">View</a>
                        ${(!event.is_cancelled && event.created_by == {{ auth()->id() }}) ? `<a href="/events/${event.id}/edit" class="btn btn-sm btn-warning">Edit</a>` : ''}
                    </div>
                </div>
            `;
        });
        html += '</div>';

        container.innerHTML = html;
    }

    // Fetch upcoming events
    fetch('{{ route("events.upcoming.json") }}')
        .then(res => res.json())
        .then(data => renderEvents(data))
        .catch(err => {
            container.innerHTML = '<div class="alert alert-danger">Failed to load events.</div>';
            console.error(err);
        });

});
</script>
@endsection
