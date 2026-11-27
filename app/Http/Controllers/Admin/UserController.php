<?php

namespace App\Http\Controllers\Admin;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends CatalogController
{
    protected function model(): string { return User::class; }
    protected function title(): string { return 'Usuarios'; }
    protected function baseUrl(): string { return '/admin/usuarios'; }

    protected function columns(): array
    {
        return ['name' => 'Nombre', 'email' => 'Correo', 'role' => 'Rol', 'checkins' => 'Check-ins', 'benefits' => 'Beneficios'];
    }

    protected function fields(): array
    {
        return [
            self::f('first_name', 'Nombres'), self::f('last_name', 'Apellidos'),
            self::f('email', 'Correo', 'email'),
            self::f('birth_date', 'Fecha de nacimiento', 'date', false),
            self::f('role_id', 'Rol', 'select', true, self::options(Role::orderBy('id')->get())),
            self::f('password', 'Contraseña (vacío = sin cambios al editar)', 'password', false),
        ];
    }

    protected function query(Request $request): Builder
    {
        return User::with('role')->withCount(['checkins', 'userBenefits'])->orderBy('role_id')->orderBy('last_name');
    }

    protected function row(Model $u): array
    {
        return ['name' => $u->fullName(), 'email' => $u->email, 'role' => $u->role->name,
            'checkins' => $u->checkins_count, 'benefits' => $u->user_benefits_count];
    }

    protected function formValues(Model $u): array
    {
        return ['first_name' => $u->first_name, 'last_name' => $u->last_name, 'email' => $u->email,
            'birth_date' => $u->birth_date?->toDateString(), 'role_id' => $u->role_id, 'password' => ''];
    }

    protected function rules(Request $request, ?Model $item): array
    {
        return [
            'first_name' => ['required', 'string', 'max:50'],
            'last_name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users')->ignore($item)],
            'birth_date' => ['nullable', 'date'],
            'role_id' => ['required', 'exists:roles,id'],
            'password' => [$item ? 'nullable' : 'required', 'string', 'min:8'],
        ];
    }

    protected function save(Request $request, Model $item, array $data): void
    {
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $item->fill($data)->save();
    }

    protected function authorizeItem(Request $request, Model $item): void
    {
        if ($request->isMethod('delete')) {
            abort_if($item->id === $request->user()->id, 422, 'No puedes eliminar tu propio usuario.');
        }
    }
}
