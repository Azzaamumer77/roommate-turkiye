<?php

namespace App\Http\Controllers\Account;

use App\Domains\Media\InvalidPhoto;
use App\Domains\Media\Models\PropertyPhoto;
use App\Domains\Media\PhotoLibrary;
use App\Domains\Property\Models\Property;
use App\Http\Controllers\Controller;
use App\Http\Requests\PhotoRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PhotoController extends Controller
{
    public function __construct(private readonly PhotoLibrary $photos) {}

    public function store(PhotoRequest $request, Property $property): RedirectResponse
    {
        Gate::authorize('update', $property);

        try {
            $this->photos->add($property, $request->file('photo')->getRealPath(), $request->user()->id);
        } catch (InvalidPhoto $e) {
            throw ValidationException::withMessages(['photo' => __('ui')['media.'.$e->getMessage()]]);
        }

        return back();
    }

    public function order(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('update', $property);
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['integer', 'distinct'],
        ]);

        // Ids of other homes are simply not found among this home's photos.
        $this->photos->reorder($property, array_map(intval(...), array_values($data['ids'])));

        return back();
    }

    public function destroy(PropertyPhoto $photo): RedirectResponse
    {
        Gate::authorize('update', $photo->property);
        $this->photos->delete($photo);

        return back();
    }
}
