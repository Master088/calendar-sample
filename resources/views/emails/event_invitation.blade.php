<h2>Hello {{ $user->name }},</h2>
<p>You have been invited to an event:</p>
<p><strong>{{ $event->title }}</strong></p>
<p>{{ $event->description }}</p>
<p>Start: {{ $event->start }}</p>
<p>End: {{ $event->end }}</p>
<p>Location: {{ $event->location }}</p>
