<?php

namespace App\Http\Controllers\Admin;

use App\Models\Partner;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PartnerController extends CatalogController
{
    protected function model(): string { return Partner::class; }
    protected function title(): string { return 'Negocios aliados'; }
    protected function baseUrl(): string { return '/admin/aliados'; }

    protected function columns(): array
    {
        return ['code' => 'Código', 'name' => 'Nombre', 'zone' => 'Zona', 'benefits' => 'Beneficios'];
    }

    protected function fields(): array
    {
        return [
            self::f('code', 'Código'), self::f('name', 'Nombre'),
            self::f('description', 'Descripción', 'textarea', false),
            self::f('zone_id', 'Zona', 'select', false, self::options(Zone::orderBy('name')->get())),
        ];
    }

    protected function query(Request $request): Builder
    {
        return Partner::with('zone')->withCount('benefits')->orderBy('name');
    }

    protected function row(Model $p): array
    {
        return ['code' => $p->code, 'name' => $p->name, 'zone' => $p->zone?->name ?? '—', 'benefits' => $p->benefits_count];
    }

    protected function rules(Request $request, ?Model $item): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('partners')->ignore($item)],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:200'],
            'zone_id' => ['nullable', 'exists:zones,id'],
        ];
    }
}
