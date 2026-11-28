<?php

namespace App\Http\Controllers;

use App\Models\AuditEntry;
use App\Models\Building;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RecordsController extends Controller
{
    private const TYPES = [
        'buildings' => [Building::class, 'name'],
        'rooms' => [Room::class, 'room_number'],
        'tenants' => [Tenant::class, 'full_name'],
    ];

    public function index(Request $request, string $type)
    {
        [$model, $field] = self::TYPES[$type];
        $query = $model::query();
        if ($type === 'rooms') {
            $query->withCount(['beds as capacity' => fn ($beds) => $beds->where('enabled', true)]);
        }
        $term = $request->string('q')->trim()->toString();
        $rows = $query->when($term !== '', fn ($query) => $query->where($field, 'like', '%'.$term.'%'))
            ->orderBy($field)->paginate(12)->withQueryString();
        $edit = $request->user()->can('manage') && $request->filled('edit')
            ? $model::findOrFail($request->integer('edit')) : null;

        return view('desk.records', [
            'type' => $type, 'field' => $field, 'rows' => $rows, 'edit' => $edit,
            'buildings' => Building::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function save(Request $request, string $type, ?int $id = null)
    {
        [$model, $field] = self::TYPES[$type];
        $rules = [$field => ['required', 'string', 'max:100']];
        if ($type !== 'tenants') {
            $rules[$field][] = Rule::unique($type, $field)->ignore($id);
        }
        if ($type === 'rooms') {
            $rules += [
                'building_id' => 'required|exists:buildings,id',
                'capacity' => 'required|integer|between:1,100',
                'rent' => 'required|integer|between:1,1000000',
            ];
        }
        if ($type === 'tenants') {
            $rules += [
                'email' => ['required', 'email', 'max:180', Rule::unique('tenants')->ignore($id)],
                'phone' => 'nullable|string|max:50',
            ];
        }
        $data = $request->validate($rules);

        DB::transaction(function () use ($model, $type, $id, $field, $data) {
            $record = $id === null ? new $model : $model::lockForUpdate()->findOrFail($id);
            $attributes = [$field => $data[$field]];
            if ($type === 'rooms') {
                $attributes += ['building_id' => $data['building_id'], 'monthly_rate_cents' => $data['rent'] * 100];
            } elseif ($type === 'tenants') {
                $attributes += ['email' => $data['email'], 'phone' => $data['phone'] ?? ''];
            }
            $record->forceFill($attributes)->save();
            if ($record instanceof Room) {
                $this->resize($record, (int) $data['capacity']);
            }
            AuditEntry::create(['user_id' => auth()->id(), 'action' => 'record_saved', 'subject_type' => class_basename($record), 'subject_id' => $record->id, 'occurred_at' => now()]);
        }, 3);

        return to_route('records.index', $type)->with('status', 'Record saved.');
    }

    private function resize(Room $room, int $capacity): void
    {
        $beds = $room->beds()->withExists(['stays as occupied' => fn ($stays) => $stays->whereNull('checked_out_at')])
            ->orderByDesc('occupied')->orderByDesc('enabled')->orderBy('id')->get();
        if ($beds->where('occupied', true)->count() > $capacity) {
            throw ValidationException::withMessages(['capacity' => 'Capacity cannot be below current occupancy.']);
        }
        foreach ($beds as $index => $bed) {
            $bed->setEnabled($index < $capacity);
        }
        $number = 1;
        for ($count = $beds->count(); $count < $capacity; $count++) {
            while ($beds->contains('label', 'Bed '.$number)) {
                $number++;
            }
            $room->beds()->create(['label' => 'Bed '.$number++, 'enabled' => true]);
        }
    }

    public function remove(string $type, int $id)
    {
        [$model] = self::TYPES[$type];
        DB::transaction(function () use ($model, $id) {
            $record = $model::lockForUpdate()->findOrFail($id);
            $inUse = match (true) {
                $record instanceof Building => $record->rooms()->exists(),
                $record instanceof Room => $record->beds()->whereHas('stays')->exists(),
                $record instanceof Tenant => $record->stays()->exists(),
            };
            if ($inUse) {
                throw ValidationException::withMessages(['record' => 'This record is in use and cannot be deleted.']);
            }
            $record->delete();
            AuditEntry::create(['user_id' => auth()->id(), 'action' => 'record_deleted', 'subject_type' => class_basename($record), 'subject_id' => $id, 'occurred_at' => now()]);
        }, 3);

        return to_route('records.index', $type)->with('status', 'Record deleted.');
    }
}
