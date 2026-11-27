<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * CRUD genérico (consultar, crear, modificar, eliminar) para los catálogos.
 * Cada subclase define el modelo, las columnas, el formulario y la validación;
 * todas comparten la vista React "Admin/Catalog".
 */
abstract class CatalogController extends Controller
{
    /** @return class-string<Model> */
    abstract protected function model(): string;

    abstract protected function title(): string;

    abstract protected function baseUrl(): string;

    /** @return array<string,string> clave => encabezado */
    abstract protected function columns(): array;

    /** @return array<int,array{name:string,label:string,type:string,options?:array,required?:bool}> */
    abstract protected function fields(): array;

    abstract protected function rules(Request $request, ?Model $item): array;

    protected function query(Request $request): Builder
    {
        return ($this->model())::query()->orderBy('id');
    }

    /** Valores que se muestran en la tabla. */
    protected function row(Model $item): array
    {
        return $item->only(array_keys($this->columns()));
    }

    /** Valores con los que se precarga el formulario de edición. */
    protected function formValues(Model $item): array
    {
        return $item->only(array_column($this->fields(), 'name'));
    }

    protected function save(Request $request, Model $item, array $data): void
    {
        $item->fill($data)->save();
    }

    protected function authorizeItem(Request $request, Model $item): void {}

    protected function extraProps(Request $request): array
    {
        return [];
    }

    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Catalog', [
            'title' => $this->title(),
            'baseUrl' => $this->baseUrl(),
            'columns' => collect($this->columns())->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values(),
            'fields' => $this->fields(),
            'items' => $this->query($request)->get()->map(fn (Model $m) => [
                'id' => $m->getKey(),
                'row' => $this->row($m),
                'form' => $this->formValues($m),
            ]),
            ...$this->extraProps($request),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules($request, null));
        $item = new ($this->model());
        $this->save($request, $item, $data);

        return redirect($this->baseUrl())->with('success', 'Registro creado correctamente.');
    }

    public function update(Request $request, int $id)
    {
        $item = ($this->model())::findOrFail($id);
        $this->authorizeItem($request, $item);
        $data = $request->validate($this->rules($request, $item));
        $this->save($request, $item, $data);

        return redirect($this->baseUrl())->with('success', 'Registro actualizado correctamente.');
    }

    public function destroy(Request $request, int $id)
    {
        $item = ($this->model())::findOrFail($id);
        $this->authorizeItem($request, $item);

        try {
            $item->delete();
        } catch (QueryException) {
            return back()->with('error', 'No se puede eliminar: existen registros relacionados que dependen de este.');
        }

        return redirect($this->baseUrl())->with('success', 'Registro eliminado.');
    }

    // ------------------------------------------------------------ utilidades

    /** @return array<int,array{value:mixed,label:string}> */
    protected static function options(iterable $items, string $label = 'name'): array
    {
        return collect($items)->map(fn ($m) => ['value' => $m->id, 'label' => $m->{$label}])->values()->all();
    }

    protected static function f(string $name, string $label, string $type = 'text', bool $required = true, array $options = []): array
    {
        return compact('name', 'label', 'type', 'required') + ($options ? ['options' => $options] : []);
    }
}
