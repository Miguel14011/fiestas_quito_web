<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PreferenceType;
use App\Models\Category;
use App\Models\Preference;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Catálogo de preferencias (las de tipo CATEGORIA/ZONA se enlazan a su categoría/zona). */
class PreferenceController extends CatalogController
{
    protected function model(): string { return Preference::class; }
    protected function title(): string { return 'Catálogo de preferencias'; }
    protected function baseUrl(): string { return '/admin/preferencias'; }

    protected function columns(): array
    {
        return ['code' => 'Código', 'name' => 'Nombre', 'type' => 'Tipo', 'link' => 'Enlazada a', 'users' => 'Usuarios', 'events' => 'Eventos'];
    }

    protected function fields(): array
    {
        return [
            self::f('code', 'Código'), self::f('name', 'Nombre'),
            self::f('type', 'Tipo', 'select', true, collect(PreferenceType::cases())->map(fn ($t) => ['value' => $t->value, 'label' => $t->label()])->all()),
            self::f('category_id', 'Categoría (si el tipo es Categoría)', 'select', false, self::options(Category::orderBy('name')->get())),
            self::f('zone_id', 'Zona (si el tipo es Zona)', 'select', false, self::options(Zone::orderBy('name')->get())),
        ];
    }

    protected function query(Request $request): Builder
    {
        return Preference::with(['category', 'zone'])->withCount(['userPreferences', 'events'])->orderBy('type')->orderBy('name');
    }

    protected function row(Model $p): array
    {
        return [
            'code' => $p->code, 'name' => $p->name, 'type' => $p->type->label(),
            'link' => $p->category?->name ?? $p->zone?->name ?? '—',
            'users' => $p->user_preferences_count, 'events' => $p->events_count,
        ];
    }

    protected function formValues(Model $p): array
    {
        return ['code' => $p->code, 'name' => $p->name, 'type' => $p->type->value, 'category_id' => $p->category_id, 'zone_id' => $p->zone_id];
    }

    protected function rules(Request $request, ?Model $item): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('preferences')->ignore($item)],
            'name' => ['required', 'string', 'max:50'],
            'type' => ['required', Rule::enum(PreferenceType::class)],
            'category_id' => ['nullable', Rule::requiredIf($request->input('type') === 'CATEGORIA'), 'exists:categories,id'],
            'zone_id' => ['nullable', Rule::requiredIf($request->input('type') === 'ZONA'), 'exists:zones,id'],
        ];
    }

    protected function save(Request $request, Model $item, array $data): void
    {
        // Solo se conserva el enlace que corresponde al tipo.
        $data['category_id'] = $data['type'] === 'CATEGORIA' ? $data['category_id'] : null;
        $data['zone_id'] = $data['type'] === 'ZONA' ? $data['zone_id'] : null;
        $item->fill($data)->save();
    }
}
