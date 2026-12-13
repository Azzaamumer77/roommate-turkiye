<?php

namespace App\Http\Controllers\Account;

use App\Domains\Property\Models\Bed;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\Room;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Rooms and beds of a property. */
class UnitController extends Controller
{
    public function storeRoom(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('update', $property);
        [$data, $amenities] = $this->room($request);

        $property->rooms()->create($data)->amenities()->sync($amenities);

        return back();
    }

    public function updateRoom(Request $request, Room $room): RedirectResponse
    {
        Gate::authorize('update', $room->property);
        [$data, $amenities] = $this->room($request);
        if ($data['capacity'] < $room->beds()->count()) {
            throw ValidationException::withMessages(['capacity' => __('ui')['rule.capacity']]);
        }

        $room->update($data);
        $room->amenities()->sync($amenities);

        return back();
    }

    public function destroyRoom(Room $room): RedirectResponse
    {
        Gate::authorize('update', $room->property);
        $this->assertUnused(DB::table('listings')->where('room_id', $room->id)->exists()
            || DB::table('occupancies')->where('room_id', $room->id)->exists());
        $room->delete();

        return back();
    }

    public function storeBed(Request $request, Room $room): RedirectResponse
    {
        Gate::authorize('update', $room->property);

        DB::transaction(function () use ($request, $room) {
            // Lock the room so two requests cannot both take the last place.
            $locked = Room::query()->lockForUpdate()->findOrFail($room->id);
            if ($locked->beds()->count() >= $locked->capacity) {
                throw ValidationException::withMessages(['label' => __('ui')['rule.capacity']]);
            }
            $locked->beds()->create($this->bed($request, $locked));
        });

        return back();
    }

    public function updateBed(Request $request, Bed $bed): RedirectResponse
    {
        Gate::authorize('update', $bed->room->property);
        $bed->update($this->bed($request, $bed->room, $bed));

        return back();
    }

    public function destroyBed(Bed $bed): RedirectResponse
    {
        Gate::authorize('update', $bed->room->property);
        $this->assertUnused(DB::table('listings')->where('bed_id', $bed->id)->exists()
            || DB::table('occupancies')->where('bed_id', $bed->id)->exists());
        $bed->delete();

        return back();
    }

    private function assertUnused(bool $used): void
    {
        if ($used) {
            throw ValidationException::withMessages(['rule' => __('ui')['rule.in_use']]);
        }
    }

    /** @return array{0: array<string, mixed>, 1: list<int>} */
    private function room(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'room_type' => ['required', Rule::in(['bedroom', 'living_room', 'studio', 'dormitory_room'])],
            'is_private' => ['required', 'boolean'],
            'gender_preference' => ['required', Rule::in(['any', 'female', 'male'])],
            'capacity' => ['required', 'integer', 'between:1,30'],
            'is_available' => ['required', 'boolean'],
            'furnished' => ['required', Rule::in(['none', 'partial', 'full'])],
            'amenities' => ['array'],
            'amenities.*' => ['integer', Rule::exists('amenities', 'id')->where('scope', 'room')],
        ]);

        return [collect($data)->except('amenities')->all(), array_values($data['amenities'] ?? [])];
    }

    /** @return array<string, mixed> */
    private function bed(Request $request, Room $room, ?Bed $bed = null): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:40', Rule::unique('beds', 'label')->where('room_id', $room->id)->ignore($bed)],
            'bed_type' => ['required', Rule::in(['single', 'double', 'bunk'])],
            'bunk_position' => ['nullable', 'required_if:bed_type,bunk', Rule::in(['upper', 'lower'])],
            'is_available' => ['required', 'boolean'],
            'occupancy_status' => ['required', Rule::in(['vacant', 'reserved', 'occupied'])],
        ]);
        $data['bunk_position'] = $data['bed_type'] === 'bunk' ? $data['bunk_position'] : null;

        return $data;
    }
}
