<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Benefit;
use App\Models\BenefitRule;
use App\Models\Partner;
use App\Models\Preference;
use App\Models\Season;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Gestión de beneficios y sus reglas (Core): benefits 1 ── N benefit_rules. */
class BenefitController extends Controller
{
    public function index(Request $request): Response
    {
        $benefits = Benefit::with(['partner', 'season', 'rules.preference'])
            ->withCount([
                'userBenefits as granted',
                'userBenefits as redeemed' => fn ($q) => $q->where('status', 'CANJEADO'),
            ])
            ->when($request->query('season'), fn ($q, $s) => $q->where('season_id', (int) $s))
            ->orderBy('season_id')->orderBy('name')->get();

        return Inertia::render('Admin/Benefits', [
            'filters' => ['season' => $request->query('season')],
            'benefits' => $benefits->map(fn (Benefit $b) => [
                'id' => $b->id, 'code' => $b->code, 'name' => $b->name, 'description' => $b->description,
                'partner' => $b->partner->name, 'season' => $b->season->name,
                'partner_id' => $b->partner_id, 'season_id' => $b->season_id,
                'granted' => $b->granted, 'redeemed' => $b->redeemed,
                'rules' => $b->rules->map(fn (BenefitRule $r) => [
                    'id' => $r->id, 'preference_id' => $r->preference_id, 'min_weight' => $r->min_weight,
                    'min_checkins' => $r->min_checkins, 'text' => $r->describe(),
                ]),
            ]),
            'partners' => Partner::orderBy('name')->get(['id', 'name']),
            'seasons' => Season::orderBy('start_date')->get(['id', 'name']),
            'preferences' => Preference::orderBy('type')->orderBy('name')->get()
                ->map(fn ($p) => ['id' => $p->id, 'name' => "{$p->name} · {$p->type->label()}"]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        DB::transaction(fn () => $this->persist(new Benefit, $data));

        return redirect('/admin/beneficios')->with('success', 'Beneficio creado con sus reglas.');
    }

    public function update(Request $request, Benefit $benefit)
    {
        $data = $this->validated($request, $benefit);
        DB::transaction(fn () => $this->persist($benefit, $data));

        return redirect('/admin/beneficios')->with('success', 'Beneficio actualizado.');
    }

    public function destroy(Benefit $benefit)
    {
        try {
            $benefit->delete();   // cascada: benefit_rules y user_benefits
        } catch (QueryException) {
            return back()->with('error', 'No se pudo eliminar el beneficio.');
        }

        return redirect('/admin/beneficios')->with('success', 'Beneficio eliminado.');
    }

    private function validated(Request $request, ?Benefit $benefit): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('benefits')->ignore($benefit)],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:200'],
            'partner_id' => ['required', 'exists:partners,id'],
            'season_id' => ['required', 'exists:seasons,id'],
            'rules' => ['required', 'array', 'min:1'],
            'rules.*.preference_id' => ['nullable', 'exists:preferences,id'],
            'rules.*.min_weight' => ['nullable', 'required_with:rules.*.preference_id', 'integer', 'between:1,5'],
            'rules.*.min_checkins' => ['nullable', 'integer', 'min:0'],
        ]);

        foreach ($data['rules'] as $i => $rule) {
            if (empty($rule['preference_id']) && empty($rule['min_checkins'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "rules.$i.min_checkins" => 'Cada regla debe exigir una preferencia o un mínimo de check-ins.',
                ]);
            }
        }

        return $data;
    }

    private function persist(Benefit $benefit, array $data): void
    {
        $rules = $data['rules'];
        unset($data['rules']);
        $benefit->fill($data)->save();

        // Las reglas se reemplazan completas en cada guardado.
        $benefit->rules()->delete();
        foreach ($rules as $rule) {
            $benefit->rules()->create([
                'preference_id' => $rule['preference_id'] ?: null,
                'min_weight' => $rule['preference_id'] ? ($rule['min_weight'] ?? 1) : null,
                'min_checkins' => (int) ($rule['min_checkins'] ?? 0),
            ]);
        }
    }
}
