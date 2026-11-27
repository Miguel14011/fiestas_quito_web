<?php

namespace App\Http\Controllers;

use App\Enums\RoleCode;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function showRegister(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /** Registro público: siempre crea un ASISTENTE. */
    public function register(Request $request)
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:50'],
            'last_name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'birth_date' => ['nullable', 'date'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create($data + ['role_id' => Role::where('code', RoleCode::ASISTENTE->value)->value('id')]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/preferencias')->with('success', '¡Bienvenido! Registra tus preferencias para recibir sugerencias.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    /** Página inicial según el rol. */
    public function home(Request $request)
    {
        return redirect(match ($request->user()->role->code) {
            RoleCode::ADMIN->value => '/admin/reporte',
            RoleCode::ORGANIZADOR->value => '/eventos',
            default => '/sugerencias',
        });
    }
}
