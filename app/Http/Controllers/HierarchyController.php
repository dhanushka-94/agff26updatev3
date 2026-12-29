<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Support\Access;
use App\Support\ActivityLogger;
use App\Support\DisplayOrder;
use App\Support\Hierarchy;
use App\Support\ReferenceCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HierarchyController extends Controller
{
    public function index()
    {
        return view('hierarchy.index', [
            'payload' => Hierarchy::tree(),
            'canEdit' => Access::can('references.edit'),
            'canReorderContacts' => Access::can('contacts.edit'),
        ]);
    }

    public function rename(Request $request)
    {
        $map = [
            'department' => 'departments',
            'institute' => 'institutes',
            'station' => 'regional_stations',
            'unit' => 'units',
        ];
        $type = (string) $request->input('type');
        $id = (int) $request->input('id');
        $name = trim((string) $request->input('name'));
        if (!isset($map[$type]) || $id <= 0 || $name === '') {
            return back()->withErrors(['name' => 'Invalid rename request.']);
        }
        $table = $map[$type];
        if (mb_strlen($name) > ReferenceCatalog::nameMax($table)) {
            return back()->withErrors(['name' => 'Name is too long.']);
        }
        $model = ReferenceCatalog::model($table);
        if ($model::query()->where('name', $name)->where('id', '!=', $id)->exists()) {
            return back()->withErrors(['name' => 'An item with this name already exists.']);
        }
        $item = $model::query()->findOrFail($id);
        $item->name = $name;
        $item->save();
        ReferenceCatalog::syncDenorm($table, $id, $name);
        ActivityLogger::log('update', 'hierarchy', $id, ['type' => $type, 'name' => $name]);
        return back()->with('success', 'Name updated.');
    }

    public function reorder(Request $request)
    {
        $map = [
            'department' => 'departments',
            'institute' => 'institutes',
            'station' => 'regional_stations',
            'unit' => 'units',
        ];
        $type = (string) $request->input('type');
        $id = (int) $request->input('id');
        $direction = $request->input('direction') === 'up' ? 'up' : 'down';
        if (!isset($map[$type]) || $id <= 0) {
            return back()->withErrors(['name' => 'Invalid reorder request.']);
        }
        $table = $map[$type];
        $rows = DB::table($table)->orderByRaw('display_index IS NULL, display_index')->orderBy('name')->get();
        $ids = $rows->pluck('id')->map(fn ($v) => (int) $v)->all();
        $index = array_search($id, $ids, true);
        if ($index === false) {
            return back();
        }
        $swapWith = $direction === 'up' ? $index - 1 : $index + 1;
        if (!isset($ids[$swapWith])) {
            return back();
        }
        [$ids[$index], $ids[$swapWith]] = [$ids[$swapWith], $ids[$index]];
        DisplayOrder::applySiblingSafeOrder($table, $ids);
        ActivityLogger::log('update', 'hierarchy', $id, ['type' => $type, 'action' => 'reorder']);
        return back()->with('success', 'Order updated.');
    }

    public function drag(Request $request)
    {
        $itemType = (string) $request->input('item_type');
        $orderedIds = $request->input('ordered_ids', []);
        if (!is_array($orderedIds)) {
            return response()->json(['ok' => false, 'message' => 'ordered_ids required'], 400);
        }
        $orderedIds = array_values(array_filter(array_map('intval', $orderedIds), fn ($id) => $id > 0));

        $refTables = [
            'department' => 'departments',
            'institute' => 'institutes',
            'station' => 'regional_stations',
            'unit' => 'units',
        ];

        if (isset($refTables[$itemType])) {
            if (!Access::can('references.edit')) {
                return response()->json(['ok' => false, 'message' => 'You cannot reorder hierarchy references.'], 403);
            }
            if (!$orderedIds) {
                return response()->json(['ok' => false, 'message' => 'ordered_ids required'], 400);
            }
            $result = DB::transaction(fn () => DisplayOrder::applySiblingSafeOrder($refTables[$itemType], $orderedIds));
            ActivityLogger::log('update', 'hierarchy', 0, [
                'message' => "Reordered $itemType items via drag-and-drop",
                'ordered_ids' => $orderedIds,
                'updated' => $result['updated'],
            ]);
            return response()->json(['ok' => true, 'mode' => 'ref_reorder', 'updated' => $result['updated']]);
        }

        if ($itemType === 'contact') {
            if (!Access::can('contacts.edit')) {
                return response()->json(['ok' => false, 'message' => 'You cannot reorder contacts.'], 403);
            }
            if (!$orderedIds) {
                return response()->json(['ok' => false, 'message' => 'ordered_ids required'], 400);
            }

            $movedId = (int) $request->input('moved_id', 0);
            $target = is_array($request->input('target')) ? $request->input('target') : [];
            $deptId = $this->nullableInt($target['department_id'] ?? null);
            $instId = $this->nullableInt($target['institute_id'] ?? null);
            $stationId = $this->nullableInt($target['station_id'] ?? null);
            $unitId = $this->nullableInt($target['unit_id'] ?? null);

            $reparent = false;
            if ($movedId > 0) {
                $contact = Contact::query()->find($movedId);
                if (!$contact) {
                    return response()->json(['ok' => false, 'message' => 'Moved contact not found'], 404);
                }
                $sameParent =
                    $this->nullableInt($contact->department_id) === $deptId &&
                    $this->nullableInt($contact->institute_id) === $instId &&
                    $this->nullableInt($contact->regional_station_id) === $stationId &&
                    $this->nullableInt($contact->unit_id) === $unitId;
                $reparent = !$sameParent;
            }

            $updated = DB::transaction(function () use ($reparent, $movedId, $deptId, $instId, $stationId, $unitId, $orderedIds) {
                if ($reparent && $movedId > 0) {
                    Contact::query()->where('id', $movedId)->update([
                        'department_id' => $deptId,
                        'institute_id' => $instId,
                        'regional_station_id' => $stationId,
                        'unit_id' => $unitId,
                        'department' => ReferenceCatalog::nameFor('departments', $deptId),
                        'institute' => ReferenceCatalog::nameFor('institutes', $instId),
                        'regional_sub_station' => ReferenceCatalog::nameFor('regional_stations', $stationId),
                        'unit' => ReferenceCatalog::nameFor('units', $unitId),
                    ]);
                }
                return DisplayOrder::applyLocalSequential('contacts', $orderedIds);
            });

            ActivityLogger::log('update', 'hierarchy', $movedId ?: 0, [
                'message' => $reparent ? 'Moved contact to another unit via drag-and-drop' : 'Reordered contacts via drag-and-drop',
                'moved_id' => $movedId,
                'reparent' => $reparent,
                'ordered_ids' => $orderedIds,
                'updated' => $updated,
            ]);

            return response()->json([
                'ok' => true,
                'mode' => $reparent ? 'contact_reparent' : 'contact_reorder',
                'updated' => $updated,
            ]);
        }

        return response()->json(['ok' => false, 'message' => 'Unsupported item_type'], 400);
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '' || $value === false) {
            return null;
        }
        $n = (int) $value;
        return $n > 0 ? $n : null;
    }
}
