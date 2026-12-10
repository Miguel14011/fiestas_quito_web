<?php

namespace App\Http\Controllers;

use App\Enums\RoleCode;
use App\Http\Controllers\Admin\CatalogController;
use App\Models\Category;
use App\Models\Event;
use App\Models\Preference;
use App\Models\Role;
use App\Models\Season;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Gestión de eventos.
 *  - ADMIN: todos los eventos y puede asignar el organizador.
 *  - ORGANIZADOR: solo sus propios eventos; además ve check-ins y calificación promedio.
 */
class EventController extends CatalogController
{
    protected function model(): string { return Event::class; }
    protected function baseUrl(): string { return '/eventos'; }

    protected function title(): string
    {
        return $this->isAdmin() ? 'Eventos' : 'Mis eventos';
    }

    private function isAdmin(): bool
    {
        return (bool) request()->user()?->hasRole(RoleCode::ADMIN);
    }

    protected function columns(): array
    {
        return [
            'code' => 'Código', 'title' => 'Evento', 'season' => 'Temporada', 'category' => 'Categoría',
            'zone' => 'Zona', 'start' => 'Inicio', 'tags' => 'Etiquetas', 'checkin_code' => 'Código check-in',
            ...($this->isAdmin() ? ['organizer' => 'Organizador'] : []),
            'checkins' => 'Check-ins', 'rating' => 'Calif. prom.',
        ];
    }

    protected function fields(): array
    {
        // Las etiquetas de tipo Categoría y Zona se asignan solas según la categoría y zona del evento.
        $tags = Preference::whereNotIn('type', ['CATEGORIA', 'ZONA'])->orderBy('type')->orderBy('name')->get();

        return [
            self::f('code', 'Código'), self::f('title', 'Título'),
            self::f('description', 'Descripción', 'textarea', false),
            self::f('start_at', 'Inicio', 'datetime-local'), self::f('end_at', 'Fin', 'datetime-local'),
            self::f('price', 'Precio (USD)', 'number'),
            self::f('season_id', 'Temporada', 'select', true, self::options(Season::orderBy('start_date')->get())),
            self::f('category_id', 'Categoría', 'select', true, self::options(Category::orderBy('name')->get())),
            self::f('zone_id', 'Zona', 'select', true, self::options(Zone::orderBy('name')->get())),
            ...($this->isAdmin() ? [self::f('organizer_id', 'Organizador', 'select', true,
                User::whereHas('role', fn ($q) => $q->where('code', RoleCode::ORGANIZADOR->value))->get()
                    ->map(fn ($u) => ['value' => $u->id, 'label' => $u->fullName()])->all())] : []),
            self::f('tags', 'Etiquetas (la categoría y la zona se agregan automáticamente)', 'multiselect', false,
                $tags->map(fn ($p) => ['value' => $p->id, 'label' => "{$p->name} · {$p->type->label()}"])->all()),
        ];
    }

    protected function query(Request $request): Builder
    {
        return Event::query()
            ->when(! $this->isAdmin(), fn ($q) => $q->where('organizer_id', $request->user()->id))
            ->with(['season', 'category', 'zone', 'tags', 'organizer'])
            ->withCount('checkins')->withAvg('ratings', 'rating')
            ->orderBy('start_at');
    }

    protected function row(Model $e): array
    {
        return [
            'code' => $e->code, 'title' => $e->title, 'season' => $e->season->name,
            'category' => $e->category->name, 'zone' => $e->zone->name,
            'start' => $e->start_at->format('d/m/Y H:i'),
            'tags' => $e->tags->pluck('name')->implode(', '),
            'checkin_code' => $e->checkin_code,
            'organizer' => $e->organizer->fullName(),
            'checkins' => $e->checkins_count,
            'rating' => $e->ratings_avg_rating ? number_format((float) $e->ratings_avg_rating, 1) : '—',
        ];
    }

    protected function formValues(Model $e): array
    {
        return [
            'code' => $e->code, 'title' => $e->title, 'description' => $e->description,
            'start_at' => $e->start_at->format('Y-m-d\TH:i'), 'end_at' => $e->end_at->format('Y-m-d\TH:i'),
            'price' => (float) $e->price, 'season_id' => $e->season_id, 'category_id' => $e->category_id,
            'zone_id' => $e->zone_id, 'organizer_id' => $e->organizer_id,
            'tags' => $e->tags->filter(fn ($p) => ! in_array($p->type->value, ['CATEGORIA', 'ZONA']))->pluck('id')->values(),
        ];
    }

    protected function rules(Request $request, ?Model $item): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('events')->ignore($item)],
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after_or_equal:start_at'],
            'price' => ['required', 'numeric', 'min:0'],
            'season_id' => ['required', 'exists:seasons,id'],
            'category_id' => ['required', 'exists:categories,id'],
            'zone_id' => ['required', 'exists:zones,id'],
            // El organizador asignado debe tener el rol ORGANIZADOR (no un asistente ni un admin).
            'organizer_id' => [$this->isAdmin() ? 'required' : 'nullable', Rule::exists('users', 'id')->where(
                fn ($q) => $q->whereIn('role_id', Role::where('code', RoleCode::ORGANIZADOR->value)->select('id'))
            )],
            'tags' => ['array'],
            'tags.*' => ['integer', 'exists:preferences,id'],
        ];
    }

    protected function save(Request $request, Model $item, array $data): void
    {
        $tags = $data['tags'] ?? [];
        unset($data['tags']);

        if (! $this->isAdmin()) {
            $data['organizer_id'] = $item->organizer_id ?? $request->user()->id;
        }

        DB::transaction(function () use ($item, $data, $tags) {
            $item->fill($data)->save();
            $item->syncTags($tags);
        });
    }

    protected function authorizeItem(Request $request, Model $item): void
    {
        abort_unless($this->isAdmin() || $item->organizer_id === $request->user()->id, 403);
    }
}
