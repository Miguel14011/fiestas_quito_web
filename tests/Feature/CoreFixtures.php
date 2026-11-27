<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Checkin;
use App\Models\Event;
use App\Models\EventRating;
use App\Models\Preference;
use App\Models\Role;
use App\Models\Season;
use App\Models\User;
use App\Models\Zone;

/** Datos mínimos para probar el Core con números calculables a mano. */
trait CoreFixtures
{
    protected Season $season;
    protected Zone $zone;
    protected array $cat = [];
    protected array $pref = [];
    protected User $organizer;

    protected function setUpCore(): void
    {
        foreach (['ADMIN', 'ORGANIZADOR', 'ASISTENTE'] as $code) {
            Role::create(['code' => $code, 'name' => $code]);
        }
        $this->season = Season::create(['code' => 'S', 'name' => 'Temporada', 'start_date' => now()->subDays(5), 'end_date' => now()->addDays(5)]);
        $this->zone = Zone::create(['code' => 'Z', 'name' => 'Zona']);
        foreach (['GASTRO' => 'Gastronomía', 'MUSICA' => 'Música'] as $code => $name) {
            $this->cat[$code] = Category::create(['code' => $code, 'name' => $name]);
            $this->pref[$code] = Preference::create(['code' => $code, 'name' => $name, 'type' => 'CATEGORIA', 'category_id' => $this->cat[$code]->id]);
        }
        $this->pref['FAMILIAR'] = Preference::create(['code' => 'FAM', 'name' => 'Ambiente familiar', 'type' => 'AMBIENTE']);
        $this->organizer = $this->makeUser('ORGANIZADOR');
    }

    protected function makeUser(string $role = 'ASISTENTE', array $weights = []): User
    {
        static $n = 0;
        $user = User::create([
            'email' => 'u'.(++$n).'@test.ec', 'first_name' => 'U', 'last_name' => (string) $n,
            'password' => 'password', 'role_id' => Role::where('code', $role)->value('id'),
        ]);
        foreach ($weights as $key => $w) {
            $user->userPreferences()->create(['preference_id' => $this->pref[$key]->id, 'weight' => $w]);
        }

        return $user;
    }

    protected function makeEvent(string $cat, array $extraTags = [], ?Season $season = null): Event
    {
        static $n = 0;
        $event = Event::create([
            'code' => 'E'.(++$n), 'title' => "Evento $n", 'start_at' => now(), 'end_at' => now()->addHour(), 'price' => 0,
            'season_id' => ($season ?? $this->season)->id, 'category_id' => $this->cat[$cat]->id,
            'zone_id' => $this->zone->id, 'organizer_id' => $this->organizer->id,
        ]);
        $event->syncTags(array_map(fn ($k) => $this->pref[$k]->id, $extraTags));

        return $event;
    }

    protected function attend(User $user, Event $event, ?int $rating = null): void
    {
        Checkin::create(['user_id' => $user->id, 'event_id' => $event->id]);
        if ($rating) {
            EventRating::create(['user_id' => $user->id, 'event_id' => $event->id, 'rating' => $rating]);
        }
    }
}
