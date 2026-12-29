<?php

namespace App\Http\Controllers;

use App\Support\Access;
use App\Support\ActivityLogger;
use App\Support\DisplayOrder;
use App\Support\ReferenceCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReferenceController extends Controller
{
    public function index(Request $request)
    {
        $tables = ReferenceCatalog::tables();
        $table = $request->query('table', 'titles');
        if (!isset($tables[$table])) {
            $table = 'titles';
        }
        $search = trim((string) $request->query('q', ''));
        $model = ReferenceCatalog::model($table);
        $query = $model::query();
        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }
        $reorder = $search === '';
        $ordered = $query->orderByRaw('display_index IS NULL, display_index')->orderBy('name');
        $items = $reorder ? $ordered->get() : $ordered->paginate(30)->withQueryString();
        $fk = $tables[$table]['fk'];
        $usage = DB::table('contacts')->select($fk, DB::raw('COUNT(*) as c'))->whereNotNull($fk)->groupBy($fk)->pluck('c', $fk);

        return view('references.index', [
            'tables' => $tables,
            'table' => $table,
            'items' => $items,
            'usage' => $usage,
            'search' => $search,
            'reorder' => $reorder,
            'canEdit' => Access::can('references.edit'),
            'canMerge' => Access::can('references.merge'),
        ]);
    }

    public function reorder(Request $request)
    {
        $table = $this->requireTable($request);
        $ids = $request->input('ordered_ids', []);
        if (!is_array($ids) || count($ids) < 1) {
            return response()->json(['ok' => false, 'message' => 'ordered_ids required'], 400);
        }
        $model = ReferenceCatalog::model($table);
        $existing = $model::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $ids = array_values(array_map('intval', $ids));
        if (count($ids) !== count($existing) || array_diff($ids, $existing) || array_diff($existing, $ids)) {
            return response()->json(['ok' => false, 'message' => 'Send every item in the new order.'], 422);
        }
        DB::transaction(function () use ($table, $ids) {
            DisplayOrder::applyLocalSequential($table, $ids);
        });
        ActivityLogger::log('update', 'reference', 0, ['table' => $table, 'action' => 'reorder', 'count' => count($ids)]);
        return response()->json(['ok' => true, 'updated' => count($ids)]);
    }

    public function store(Request $request)
    {
        $table = $this->requireTable($request);
        $name = trim((string) $request->input('name', ''));
        $max = ReferenceCatalog::nameMax($table);
        if ($name === '') {
            return back()->withErrors(['name' => 'Name is required.']);
        }
        if (mb_strlen($name) > $max) {
            return back()->withErrors(['name' => "Name cannot exceed $max characters."]);
        }
        $model = ReferenceCatalog::model($table);
        if ($model::query()->where('name', $name)->exists()) {
            return back()->withErrors(['name' => 'An item with this name already exists.']);
        }
        $item = $model::query()->create([
            'name' => $name,
            'display_index' => ((int) $model::query()->max('display_index')) + 1,
        ]);
        ActivityLogger::log('create', 'reference', $item->id, ['table' => $table, 'name' => $name]);
        return redirect()->route('references.index', ['table' => $table])->with('success', 'Item added.');
    }

    public function update(Request $request, int $id)
    {
        $table = $this->requireTable($request);
        $name = trim((string) $request->input('name', ''));
        $max = ReferenceCatalog::nameMax($table);
        $model = ReferenceCatalog::model($table);
        $item = $model::query()->findOrFail($id);
        if ($name === '') {
            return back()->withErrors(['name' => 'Name is required.']);
        }
        if (mb_strlen($name) > $max) {
            return back()->withErrors(['name' => "Name cannot exceed $max characters."]);
        }
        if ($model::query()->where('name', $name)->where('id', '!=', $id)->exists()) {
            return back()->withErrors(['name' => 'An item with this name already exists.']);
        }
        $old = $item->name;
        $item->name = $name;
        $item->save();
        $synced = ReferenceCatalog::syncDenorm($table, $id, $name);
        ActivityLogger::log('update', 'reference', $id, ['table' => $table, 'old_name' => $old, 'name' => $name, 'contacts_synced' => $synced]);
        return redirect()->route('references.index', ['table' => $table])->with('success', 'Item updated.');
    }

    public function destroy(Request $request, int $id)
    {
        $table = $this->requireTable($request);
        $usage = ReferenceCatalog::usageCount($table, $id);
        if ($usage > 0) {
            return back()->withErrors(['name' => "Cannot delete: used by $usage contact(s). Merge or reassign first."]);
        }
        $model = ReferenceCatalog::model($table);
        $item = $model::query()->findOrFail($id);
        $name = $item->name;
        $item->delete();
        ActivityLogger::log('delete', 'reference', $id, ['table' => $table, 'name' => $name]);
        return redirect()->route('references.index', ['table' => $table])->with('success', 'Item deleted.');
    }

    public function mergeForm(Request $request)
    {
        $tables = ReferenceCatalog::tables();
        $table = $request->query('table', 'titles');
        if (!isset($tables[$table])) {
            $table = 'titles';
        }
        $model = ReferenceCatalog::model($table);
        $fk = $tables[$table]['fk'];
        $usage = DB::table('contacts')->select($fk, DB::raw('COUNT(*) as c'))->whereNotNull($fk)->groupBy($fk)->pluck('c', $fk);
        $items = $model::query()->orderBy('name')->get()->map(function ($item) use ($usage) {
            $item->usage_count = (int) ($usage[$item->id] ?? 0);
            return $item;
        });

        return view('references.merge', [
            'tables' => $tables,
            'table' => $table,
            'items' => $items,
            'suggestions' => $this->similar($items),
        ]);
    }

    public function merge(Request $request)
    {
        $table = $this->requireTable($request);
        $sourceId = (int) $request->input('source_id');
        $targetId = (int) $request->input('target_id');
        if ($sourceId <= 0 || $targetId <= 0 || $sourceId === $targetId) {
            return back()->withErrors(['source_id' => 'Select two different items to merge.']);
        }
        $model = ReferenceCatalog::model($table);
        $source = $model::query()->find($sourceId);
        $target = $model::query()->find($targetId);
        if (!$source || !$target) {
            return back()->withErrors(['source_id' => 'Source or target item was not found.']);
        }

        DB::transaction(function () use ($table, $source, $target) {
            $meta = ReferenceCatalog::meta($table);
            DB::table('contacts')->where($meta['fk'], $source->id)->update([
                $meta['fk'] => $target->id,
                $meta['text'] => $target->name,
            ]);
            $source->delete();
        });

        ActivityLogger::log('merge', 'reference', $target->id, [
            'table' => $table,
            'source' => $source->name,
            'target' => $target->name,
        ]);

        return redirect()->route('references.merge', ['table' => $table])->with('success', "Merged '{$source->name}' into '{$target->name}'.");
    }

    private function requireTable(Request $request): string
    {
        $table = (string) $request->input('table', $request->query('table', ''));
        if (!ReferenceCatalog::isValid($table)) {
            abort(400, 'Invalid reference table.');
        }
        return $table;
    }

    private function similar($items): array
    {
        $pairs = [];
        $list = $items->values();
        $n = $list->count();
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $a = $list[$i];
                $b = $list[$j];
                similar_text(strtolower($a->name), strtolower($b->name), $pct);
                if ($pct >= 88) {
                    $keep = $a->usage_count >= $b->usage_count ? $a : $b;
                    $drop = $keep->id === $a->id ? $b : $a;
                    $pairs[] = ['pct' => round($pct, 1), 'source' => $drop, 'target' => $keep];
                }
            }
        }
        usort($pairs, fn ($x, $y) => $y['pct'] <=> $x['pct']);
        return array_slice($pairs, 0, 12);
    }
}
