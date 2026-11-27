<?php

namespace App\Http\Controllers\Admin;

use App\Models\Season;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SeasonController extends CatalogController
{
    protected function model(): string { return Season::class; }
    protected function title(): string { return 'Temporadas'; }
    protected function baseUrl(): string { return '/admin/temporadas'; }

    protected function columns(): array
    {
        return ['code' => 'Código', 'name' => 'Nombre', 'range' => 'Rango', 'status' => 'Estado', 'events' => 'Eventos'];
    }

    protected function fields(): array
    {
        return [
            self::f('code', 'Código'), self::f('name', 'Nombre'),
            self::f('description', 'Descripción', 'textarea', false),
            self::f('start_date', 'Fecha de inicio', 'date'), self::f('end_date', 'Fecha de fin', 'date'),
        ];
    }

    protected function query(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return Season::withCount('events')->orderBy('start_date');
    }

    protected function row(Model $s): array
    {
        return [
            'code' => $s->code, 'name' => $s->name,
            'range' => $s->start_date->format('d/m/Y').' – '.$s->end_date->format('d/m/Y'),
            'status' => $s->isActive() ? 'Activa' : ($s->hasEnded() ? 'Finalizada' : 'Próxima'),
            'events' => $s->events_count,
        ];
    }

    protected function formValues(Model $s): array
    {
        return ['code' => $s->code, 'name' => $s->name, 'description' => $s->description,
            'start_date' => $s->start_date->toDateString(), 'end_date' => $s->end_date->toDateString()];
    }

    protected function rules(Request $request, ?Model $item): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('seasons')->ignore($item)],
            'name' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:200'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ];
    }
}
