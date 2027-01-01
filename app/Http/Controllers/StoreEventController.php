<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Models\PredefinedEvent;
use App\Models\StoreEvent;
use App\Models\StorePredefinedEvent;
use Illuminate\Http\Request;

class StoreEventController extends Controller
{
    public function index(Request $request)
    {
        $store = $request->user();
        $events = $store->events()->latest()->get();
        $activeIds = $store->activePredefinedEvents()->pluck('predefined_events.id');

        // Tüm hazır etkinlikler ve bu mağazadaki durumları
        $predefinedEvents = PredefinedEvent::all()->each(fn ($event) => $event->enabled = $activeIds->contains($event->id));

        return view('pages.store.events', compact('events', 'predefinedEvents'));
    }

    public function store(StoreEventRequest $request)
    {
        $request->user()->events()->create($request->validated());

        return redirect()->route('store.events')->with('success', __('Event published.'));
    }

    public function toggle(StoreEvent $event)
    {
        $event->update(['status' => ! $event->status]);

        return back()->with('success', __('Saved.'));
    }

    public function destroy(StoreEvent $event)
    {
        $event->delete();

        return redirect()->route('store.events')->with('success', __('Event deleted.'));
    }

    public function togglePredefined(Request $request, PredefinedEvent $predefined)
    {
        $setting = StorePredefinedEvent::firstOrCreate(
            ['store_id' => $request->user()->id, 'predefined_event_id' => $predefined->id],
            ['enabled' => false],
        );
        $setting->update(['enabled' => ! $setting->enabled]);

        return back()->with('success', __('Saved.'));
    }
}
