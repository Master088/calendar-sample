<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\EventInvitationMail;
use App\Mail\EventCancelledMail;

class EventController extends Controller
{
    public function index() {
        $users = User::all();
        return view('events.index', compact('users'));
    }

    public function eventsJson() {
        $events = Event::with('attendees')->get();
        return $events->map(function($event){
            return [
                'id'=>$event->id,
                'title'=>$event->title,
                'start'=>$event->start,
                'end'=>$event->end,
                'allDay'=>$event->all_day,
                'description'=>$event->description,
                'location'=>$event->location,
                'attendees'=>$event->attendees,
                'is_cancelled'=>$event->is_cancelled
            ];
        });
    }

    public function store(Request $request) {
        $data = $request->validate([
            'title'=>'required|string',
            'description'=>'nullable|string',
            'start'=>'required|date',
            'end'=>'nullable|date',
            'all_day'=>'nullable|boolean',
            'location'=>'nullable|string',
            'attendees'=>'nullable|array'
        ]);

        $data['created_by']=auth()->id();
        $event=Event::create($data);

        if(!empty($data['attendees'])){
            $event->attendees()->sync($data['attendees']);
            foreach(User::whereIn('id',$data['attendees'])->get() as $user){
                Mail::to($user->email)->send(new EventInvitationMail($event,$user));
            }
        }

        return response()->json($event);
    }

    public function update(Request $request, Event $event){
        $data=$request->validate([
            'title'=>'required|string',
            'description'=>'nullable|string',
            'start'=>'required|date',
            'end'=>'nullable|date',
            'all_day'=>'nullable|boolean',
            'location'=>'nullable|string',
            'attendees'=>'nullable|array'
        ]);

        $event->update($data);
        $event->attendees()->sync($data['attendees'] ?? []);
        foreach($event->attendees as $user){
            Mail::to($user->email)->send(new EventInvitationMail($event,$user));
        }

        return response()->json($event);
    }

    public function destroy(Event $event){
        foreach($event->attendees as $user){
            Mail::to($user->email)->send(new EventCancelledMail($event,$user));
        }
        $event->delete();
        return response()->json(['success'=>true]);
    }

 public function upcoming(){
    return view('events.upcoming'); // no $events here anymore
}

public function upcomingJson(){
    $events = Event::where('start','>=',now())
        ->with('attendees')
        ->orderBy('start')
        ->get();

    return response()->json($events);
}


    public function cancel($id)
{
    $event = Event::findOrFail($id);

    if ($event->is_cancelled) {
        return response()->json(['message' => 'Event already cancelled'], 400);
    }

    $event->is_cancelled = true;
    $event->save();

    // Notify attendees
    foreach ($event->attendees as $user) {
        Mail::to($user->email)->send(new EventCancelledMail($event));
    }

    return response()->json(['message' => 'Event cancelled successfully']);
}

}
