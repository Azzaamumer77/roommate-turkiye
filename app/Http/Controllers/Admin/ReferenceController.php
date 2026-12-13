<?php

namespace App\Http\Controllers\Admin;

use App\Domains\Reference\Models;
use App\Domains\Reference\Models\ReferenceModel;
use App\Domains\Reference\Terms;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * One screen for every reference table. Rows can be renamed, translated and
 * deactivated; they are never deleted, because listings refer to them.
 */
class ReferenceController extends Controller
{
    private const MODELS = [
        'provinces' => Models\Province::class,
        'districts' => Models\District::class,
        'neighborhoods' => Models\Neighborhood::class,
        'universities' => Models\University::class,
        'nationalities' => Models\Nationality::class,
        'languages' => Models\Language::class,
        'property_types' => Models\PropertyType::class,
        'listing_types' => Models\ListingType::class,
        'amenities' => Models\Amenity::class,
        'house_rules' => Models\HouseRule::class,
    ];

    /** Kinds where staff may add rows. The other codes are fixed by data or code. */
    private const CREATABLE = ['neighborhoods', 'universities', 'amenities', 'house_rules'];

    public function locations(Request $request): Response
    {
        $district = Models\District::find($request->integer('district'));
        $province = $district->province ?? Models\Province::find($request->integer('province'));

        return match (true) {
            $district !== null => $this->render($request, 'neighborhoods', ['district' => $district->id], $district->label(), $province),
            $province !== null => $this->render($request, 'districts', ['province' => $province->id], $province->label()),
            default => $this->render($request, 'provinces'),
        };
    }

    public function universities(Request $request): Response
    {
        return $this->render($request, 'universities');
    }

    public function nationalities(Request $request): Response
    {
        return $this->render($request, 'nationalities');
    }

    public function show(Request $request, string $kind): Response
    {
        return $this->render($request, $kind);
    }

    public function store(Request $request, string $kind): RedirectResponse
    {
        abort_unless(in_array($kind, self::CREATABLE, true), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'district' => [Rule::requiredIf($kind === 'neighborhoods'), 'nullable', 'integer', 'exists:districts,id'],
        ]);

        $attributes = match ($kind) {
            'neighborhoods' => ['name' => $data['name'], 'district_id' => $data['district']],
            'universities' => ['name' => $data['name'], 'code' => 'local-'.Str::ulid()],
            default => ['code' => Str::slug($data['name'], '_') ?: Str::lower((string) Str::ulid()), 'names' => ['tr' => $data['name'], 'en' => $data['name']]],
        };

        // Neighbourhoods are unique within a district, terms by code.
        $duplicate = match ($kind) {
            'universities' => ['name' => $data['name']],
            'neighborhoods' => $attributes,
            default => array_intersect_key($attributes, ['code' => true]),
        };
        if (self::MODELS[$kind]::query()->where($duplicate)->exists()) {
            return back()->withErrors(['name' => __('validation.unique', ['attribute' => __('ui.admin.col_name')])]);
        }

        self::MODELS[$kind]::create($attributes);

        return back();
    }

    public function update(Request $request, string $kind, int $id): RedirectResponse
    {
        abort_unless(isset(self::MODELS[$kind]), 404);

        $row = self::MODELS[$kind]::findOrFail($id);
        $data = $request->validate([
            'is_active' => ['sometimes', 'boolean'],
            'names' => ['sometimes', 'array:'.implode(',', Terms::LOCALES)],
            'names.*' => ['nullable', 'string', 'max:150'],
        ]);

        if (isset($data['names'])) {
            $data['names'] = array_filter($data['names']) ?: null;
        }

        $row->update($data);

        return back();
    }

    /** @param  array<string, int>  $parent */
    private function render(Request $request, string $kind, array $parent = [], ?string $parentName = null, ?Models\Province $grandparent = null): Response
    {
        abort_unless(isset(self::MODELS[$kind]), 404);

        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $named = in_array($kind, ['provinces', 'districts', 'neighborhoods', 'universities'], true);
        $like = '%'.addcslashes($search, '%_\\').'%';

        $rows = self::MODELS[$kind]::query()
            ->when($kind === 'districts', fn (Builder $q) => $q->where('province_id', $parent['province']))
            ->when($kind === 'neighborhoods', fn (Builder $q) => $q->where('district_id', $parent['district']))
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $inner) => $inner
                ->whereRaw('cast(names as char) collate utf8mb4_0900_ai_ci like ?', [$like])
                ->when($named, fn (Builder $n) => $n->orWhere('name', 'like', $like))))
            ->when(in_array($status, ['active', 'inactive'], true), fn (Builder $q) => $q->where('is_active', $status === 'active'))
            ->orderBy($named ? 'name' : 'code')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (ReferenceModel $row) => [
                'id' => $row->id,
                'code' => $row->code ?? (string) $row->id,
                'name' => $row->label(),
                'names' => $row->names ?? (object) [],
                'is_active' => $row->is_active,
            ]);

        return Inertia::render('admin/reference', [
            'kind' => $kind,
            'rows' => $rows,
            'parent' => $parent === [] ? null : [...$parent, 'name' => $parentName, 'up' => $grandparent?->id],
            'filters' => ['q' => $search, 'status' => $status],
            'creatable' => in_array($kind, self::CREATABLE, true),
            'imports' => DB::table('reference_imports')
                ->join('data_sources', 'data_sources.id', '=', 'data_source_id')
                ->where('dataset', $kind)
                ->orderByDesc('reference_imports.id')
                ->limit(5)
                ->get(['reference_imports.id', 'data_sources.name as source', 'licence', 'rows_total', 'rows_created', 'reference_imports.created_at']),
        ]);
    }
}
