<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Field;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Shared list / create / edit / delete screens for master data. */
abstract class ResourceController extends Controller
{
    protected string $model;

    protected string $title;

    protected string $singular;

    protected string $route;

    protected string $permission;

    protected array $search = ['name'];

    protected string $imageFolder = '';

    /** @return Field[] */
    abstract protected function fields(?Model $record): array;

    protected function query(): Builder
    {
        return $this->model::query()->latest('id');
    }

    /** Reason why a record must be kept, or null when it can be deleted. */
    protected function blocker(Model $record): ?string
    {
        return null;
    }

    protected function persist(Model $record, array $data, Request $request): void
    {
        $record->fill($data)->save();
    }

    protected function prepare($records): void {}

    /** Extra row buttons: [label, icon, url] */
    protected function rowActions(Model $record): array
    {
        return [];
    }

    public function index(Request $request)
    {
        $query = $this->query();
        if ($term = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($term) {
                foreach ($this->search as $column) {
                    $q->orWhere($column, 'like', '%'.addcslashes($term, '%_\\').'%');
                }
            });
        }
        $records = $query->paginate(20)->withQueryString();
        $this->prepare($records);

        return view('admin.resource.index', $this->shared() + [
            'records' => $records,
            'columns' => array_filter($this->fields(null), fn (Field $f) => $f->listed),
            'actions' => fn (Model $r) => $this->rowActions($r),
        ]);
    }

    public function create()
    {
        return view('admin.resource.form', $this->shared() + ['record' => null, 'fields' => $this->fields(null)]);
    }

    public function edit(string $id)
    {
        $record = $this->find($id);

        return view('admin.resource.form', $this->shared() + ['record' => $record, 'fields' => $this->fields($record)]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new $this->model);
    }

    public function update(Request $request, string $id)
    {
        return $this->save($request, $this->find($id));
    }

    public function destroy(string $id)
    {
        $record = $this->find($id);
        if ($reason = $this->blocker($record)) {
            return back()->with('error', $reason);
        }
        $record->delete();
        if ($this->imageFolder && $record->getAttributes()['image'] ?? null) {
            Storage::disk('public')->delete($this->imageFolder.'/'.$record->image);
        }

        return back()->with('success', "{$this->singular} deleted.");
    }

    protected function find(string $id): Model
    {
        return $this->query()->findOrFail($id);
    }

    private function save(Request $request, Model $record)
    {
        $fields = $this->fields($record->exists ? $record : null);
        $rules = [];
        foreach ($fields as $field) {
            $rule = $field->rules ?: ['nullable'];
            if ($field->unique) {
                $rule[] = Rule::unique($field->unique, $field->name)->where('company_id', Tenant::id())->ignore($record->getKey());
            }
            $rules[$field->name] = $rule;
        }
        $data = $request->validate($rules, [], collect($fields)->pluck('label', 'name')->all());

        foreach ($fields as $field) {
            if ($field->type === 'image') {
                unset($data[$field->name]);
                if ($request->hasFile($field->name)) {
                    if ($old = $record->getAttributes()[$field->name] ?? null) {
                        Storage::disk('public')->delete($this->imageFolder.'/'.$old);
                    }
                    $data[$field->name] = basename($request->file($field->name)->store($this->imageFolder, 'public'));
                }
            } elseif ($field->type === 'number' && ($data[$field->name] ?? null) === null && $field->default !== null) {
                $data[$field->name] = $field->default;
            }
        }

        DB::transaction(fn () => $this->persist($record, $data, $request));

        return redirect()->route($this->route.'.index')->with('success', "{$this->singular} saved.");
    }

    protected function shared(): array
    {
        return [
            'title' => $this->title,
            'singular' => $this->singular,
            'route' => $this->route,
            'permission' => $this->permission,
            'imageFolder' => $this->imageFolder,
        ];
    }

    protected function statusField(): Field
    {
        return Field::make('status', 'Status', 'select')->rules('required|boolean')
            ->options([1 => 'Active', 0 => 'Inactive'])->default(1)->listed();
    }

    protected function ownedExists(string $table): \Illuminate\Validation\Rules\Exists
    {
        return Rule::exists($table, 'id')->where('company_id', Tenant::id());
    }
}
