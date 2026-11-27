# Fiestas de Quito Live

Plataforma de eventos del calendario festivo de Quito (Finados, Fiestas de Quito, Navidad, Año Viejo)
con **motor de sugerencias** y **beneficios por temporada**.

**Stack:** Laravel 12 (MVC, Eloquent) + React 18 a través de Inertia.js + Tailwind CSS 4.
Base de datos: SQLite por defecto (sin configuración); también funciona con MySQL.

---

## 1. Puesta en marcha

Requisitos: PHP ≥ 8.2 (el de XAMPP sirve), Composer y Node ≥ 18.

```bash
composer install
npm install
cp .env.example .env          # solo si no existe .env
php artisan key:generate      # solo si no existe .env
php artisan migrate:fresh --seed
npm run build                 # o "npm run dev" mientras desarrollas
php artisan serve             # http://127.0.0.1:8000
```

> En este equipo PHP no está en el PATH: usa `C:\xampp\php\php.exe` en lugar de `php`,
> y Composer está en `..\.tools\composer.phar` (`C:\xampp\php\php.exe ..\.tools\composer.phar install`).

**Cuentas de demostración** (contraseña `password`; también aparecen en la pantalla de login):

| Rol | Correo | Para qué sirve |
|---|---|---|
| Asistente | `maria@fiestasquito.ec` | Tiene preferencias, historial y beneficios (wireframes) |
| Asistente | `nuevo@fiestasquito.ec` | Sin preferencias ni historial: para probar el flujo desde cero |
| Organizador | `organizador@fiestasquito.ec` | Gestiona sus eventos y ve check-ins/calificación |
| Administrador | `admin@fiestasquito.ec` | Catálogos, usuarios, beneficios y reporte |

Las temporadas se siembran con las fechas del **año actual** (Fiestas de Quito: 20/11 – 06/12),
así que la temporada activa depende de la fecha del sistema.

**Usar MySQL (XAMPP):** crear la base `fiestas_quito` y en `.env`:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fiestas_quito
DB_USERNAME=root
DB_PASSWORD=
```

**Pruebas:** `php artisan test` (13 pruebas: fórmulas del Core, reglas de beneficios, permisos y flujo HTTP).

**Vencimiento de beneficios:** `php artisan benefits:expire` (programado a diario en `routes/console.php`;
además se ejecuta al abrir "Mis beneficios" y el reporte).

---

## 2. Arquitectura MVC

```
Request ─▶ routes/web.php ─▶ Middleware (auth, role:...) ─▶ Controller ─▶ Model / Service (Core)
                                                              │
                                                              └─▶ Inertia::render('Página', props) ─▶ React (resources/js/Pages)
```

| Capa | Ubicación |
|---|---|
| **Modelo** | `app/Models/*` (Eloquent + relaciones), `app/Enums/*` |
| **Core** | `app/Services/Core/RecommendationEngine.php`, `BenefitEvaluator.php`, `UserHistory.php` |
| **Controlador** | `app/Http/Controllers/{Attendee,Admin}/*`, `EventController.php`, `AuthController.php` |
| **Vista** | `resources/js/Pages/{Auth,Attendee,Admin}/*.jsx` (React) |
| **Esquema** | `database/migrations/*` · datos demo en `database/seeders/DatabaseSeeder.php` |

Los catálogos del administrador (usuarios, temporadas, categorías, zonas, preferencias, aliados) y los
eventos comparten un CRUD genérico: `Admin/CatalogController` (abstracto) + la vista `Admin/Catalog.jsx`.

---

## 3. Cómo se entrelazan las tablas

```
                    roles ──1:N── users ──────────────────────────────┐
                                    │ (organizer_id)                  │
 seasons ──1:N──┐                   ▼                                 │
 categories ─1:N┼──────────────▶ events ◀──N:M── preferences ◀──N:M───┤
 zones ─────1:N─┘                   │  (event_preferences)  │ (user_preferences + weight)
   │                                │                        │        │
   │              ┌─────────────────┼──────────────┐         │        │
   │              ▼                 ▼              ▼         │        │
   │        agenda_items        checkins     event_ratings   │        │
   │        (user×event)      (user×event)   (user×event)    │        │
   │                                                         │        │
   │   ═══════════════════ CORE ══════════════════════════════╪════════╪══
   │                                                         │        │
   │   recommendations (user × event × season, score, reason) ◀── RecommendationEngine
   │                                                         │
   └─1:N─ partners ─1:N─ benefits ◀─N:1─ seasons             │
                           │ 1:N                             │
                           ▼                                 │
                     benefit_rules ──N:1 (opcional)──────────┘
                           │
                           ▼
                     user_benefits (user × benefit, status, redeem_code) ◀── BenefitEvaluator
```

Puntos clave del diseño:

* **`preferences` es la pieza que une todo.** El mismo catálogo se usa en tres lugares:
  1. `user_preferences` → lo que le gusta al asistente, con un **peso 1–5**.
  2. `event_preferences` → las **etiquetas** de cada evento.
  3. `benefit_rules.preference_id` → lo que exige un beneficio.

  Así, comparar "gustos del usuario" contra "etiquetas del evento" o contra "requisitos del beneficio"
  es una simple intersección de `preference_id`.
* Las preferencias de tipo `CATEGORIA` y `ZONA` apuntan a su categoría/zona (`preferences.category_id`,
  `preferences.zone_id`). Al guardar un evento, `Event::syncTags()` agrega **automáticamente** esas
  etiquetas; el organizador solo elige las demás (presupuesto, horario, ambiente).
* `seasons` define la **temporada activa** (`Season::active()`: la que contiene la fecha actual). Tanto
  eventos como beneficios cuelgan de una temporada, por eso ambos procesos del Core la usan como filtro.
* `checkins` + `event_ratings` son el **historial** (asistencia y gusto) — se cruzan con `events.category_id`.
* Restricciones únicas: un check-in, una calificación, un ítem de agenda y una sugerencia por
  `(user, event)`; un beneficio por `(user, benefit)`.

### Correspondencia con el diagrama ER

Se usan nombres `snake_case` (convención de Laravel): `firstName → first_name`, `roleId → role_id`,
`startAt → start_at`, etc. Extensiones respecto al ER del análisis:

| Tabla | Columna añadida | Motivo |
|---|---|---|
| `recommendations` | `preference_affinity`, `history_affinity`, `popularity` | Guardar el desglose del puntaje para explicarlo en pantalla |
| `recommendations` | `discarded_at` | Requisito "agendar **o descartar**": una sugerencia descartada no vuelve a aparecer |
| `benefit_rules` | `preference_id` y `min_weight` opcionales | Permite reglas solo de check-ins ("3 check-ins o más") |

---

## 4. El Core

### 4.1 `RecommendationEngine::generate(User, Season)`

| Paso | Implementación | Tablas |
|---|---|---|
| a. Eventos de la temporada no visitados ni agendados (ni descartados) | `candidateEvents()` | events, checkins, agenda_items, recommendations |
| b.1 `afinidad_preferencias = Σ pesos coincidentes / Σ pesos del usuario` | `calculatePreferenceAffinity()` | user_preferences, event_preferences |
| b.2 `afinidad_historial = (asist. en categoría / asist. totales) × (calif. prom. categoría / 5)` | `calculateHistoryAffinity()` | checkins, event_ratings, events |
| b.3 `popularidad = check-ins del evento / máx. check-ins de la temporada` | `calculatePopularity()` | checkins, events |
| b.4 `puntaje = 0.5·P + 0.3·H + 0.2·Pop` | `calculateScore()` | — |
| c. Ordenar, guardar los 10 mejores con su motivo | `generate()`, `buildReason()` | recommendations |

Decisiones:
* Si el usuario no tiene historial, H = 0 (como indica el análisis).
* Si asistió a eventos de una categoría pero no calificó ninguno, se asume calificación **neutral 3**.
* Los datos se cargan en bloque (4 consultas agregadas) y las fórmulas son funciones puras → sin N+1 y fáciles de probar.

Se ejecuta en la primera visita a *Sugerencias* y cada vez que el asistente pulsa **Actualizar**.
Haciendo clic sobre el puntaje se ve el desglose del cálculo.

**Ejemplo verificado (María, Fiestas de Quito, "Feria de comida quiteña")**
pesos del usuario = 23; coincidentes = Gastronomía 5 + Centro Histórico 4 + Presupuesto bajo 2 + Familiar 5 = 16 → P = 0.6957;
H = 2/6 × 4.5/5 = 0.30; Pop = 0.80 → **puntaje = 0.3478 + 0.09 + 0.16 = 0.5978**.

### 4.2 `BenefitEvaluator`

* `evaluate(User, Season)`: toma los beneficios de la temporada que el usuario **no posee**; para cada uno
  evalúa **todas** sus reglas (`BenefitRule::isSatisfiedBy`: peso ≥ mínimo en la preferencia exigida y
  check-ins en la temporada ≥ mínimo) y, si cumple, crea `user_benefits` con estado `DISPONIBLE` y un código de canje.
* `UserBenefit::redeem()`: `DISPONIBLE → CANJEADO`.
* `expireBenefits(Season)`: al terminar la temporada, `DISPONIBLE → VENCIDO`.

Se dispara **después de cada check-in** (diagrama de actividades) y al **consultar "Mis beneficios"**
(caso de uso «include» Evaluar reglas).

### 4.3 Reporte de beneficios

`Admin/ReportController`: `benefits ⋈ partners ⟕ user_benefits` agrupado por beneficio, filtrado por temporada;
muestra otorgados, canjeados, disponibles, vencidos y % de canje.

---

## 5. Pantallas

| Rol | Ruta | Pantalla |
|---|---|---|
| Asistente | `/preferencias` | Mis preferencias (Fig. 1) |
| | `/sugerencias` | Sugerencias para ti (Fig. 2) — Core |
| | `/beneficios` | Mis beneficios (Fig. 3) — Core |
| | `/cartelera` | Cartelera de la temporada activa con filtros por categoría y zona |
| | `/historial` | Agenda, asistencias y calificaciones |
| Organizador | `/eventos` | Mis eventos (CRUD, check-ins y calificación promedio) |
| Administrador | `/admin/reporte` | Reporte de beneficios (Fig. 4) |
| | `/admin/beneficios` | Beneficios y sus reglas |
| | `/admin/usuarios`, `/admin/temporadas`, `/admin/categorias`, `/admin/zonas`, `/admin/preferencias`, `/admin/aliados`, `/eventos` | Gestión de recursos |

Fuera del alcance (según el análisis): concurso "Quiteña bonita", pagos y validación del canje en los locales.
