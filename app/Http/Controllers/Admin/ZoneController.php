<?php

namespace App\Http\Controllers\Admin;

use App\Models\Zone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ZoneController extends CatalogController
{
    protected function model(): string { return Zone::class; }
    protected function title(): string { return 'Zonas'; }
    protected function baseUrl(): string { return '/admin/zonas'; }

    protected function columns(): array
    {
        return ['code' => 'Código', 'name' => 'Nombre', 'description' => 'Descripción'];
    }

    protected function fields(): array
    {
        return [self::f('code', 'Código'), self::f('name', 'Nombre'), self::f('description', 'Descripción', 'textarea', false)];
    }

    protected function rules(Request $request, ?Model $item): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('zones')->ignore($item)],
            'name' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:200'],
        ];
    }
}
