<?php

namespace App\Http\Controllers\Attendee;

use App\Http\Controllers\Controller;
use App\Models\Preference;
use App\Services\Core\RecommendationEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** "Mis preferencias" (Figura 1): tabla user_preferences. */
class PreferenceController extends Controller
{
    public function index(Request $request): Response
    {
        $weights = $request->user()->preferenceWeights();

        return Inertia::render('Attendee/Preferences', [
            'preferences' => Preference::orderBy('type')->orderBy('name')->get()->map(fn (Preference $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'type' => $p->type->label(),
                'weight' => $weights[$p->id] ?? 0,
            ]),
        ]);
    }

    public function update(Request $request, RecommendationEngine $engine)
    {
        $data = $request->validate([
            'weights' => ['array'],
            'weights.*' => ['integer', 'between:0,5'],
        ]);

        $validIds = Preference::pluck('id')->all();
        $user = $request->user();

        DB::transaction(function () use ($data, $validIds, $user) {
            foreach ($data['weights'] ?? [] as $preferenceId => $weight) {
                if (! in_array((int) $preferenceId, $validIds, true)) {
                    continue;
                }
                if ((int) $weight === 0) {      // 0 = sin interés → se elimina la preferencia
                    $user->userPreferences()->where('preference_id', $preferenceId)->delete();
                } else {
                    $user->userPreferences()->updateOrCreate(['preference_id' => $preferenceId], ['weight' => $weight]);
                }
            }
        });

        // Las sugerencias guardadas se recalculan con las nuevas preferencias.
        $engine->refresh($user);

        return redirect('/preferencias')->with('success', 'Preferencias guardadas. Tus sugerencias se actualizaron.');
    }
}
