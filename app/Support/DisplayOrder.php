<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class DisplayOrder
{
    public static function nextForTable(string $table): int
    {
        return ((int) DB::table($table)->max('display_index')) + 1;
    }

    public static function nextForContact(?int $unitId): int
    {
        $query = DB::table('contacts');
        if ($unitId) {
            $query->where('unit_id', $unitId);
        } else {
            $query->whereNull('unit_id');
        }
        return ((int) $query->max('display_index')) + 1;
    }

    public static function applyLocalSequential(string $table, array $orderedIds): int
    {
        $orderedIds = array_values(array_filter(array_map('intval', $orderedIds), fn ($id) => $id > 0));
        $n = 0;
        foreach ($orderedIds as $i => $id) {
            DB::table($table)->where('id', $id)->update(['display_index' => $i + 1]);
            $n++;
        }
        return $n;
    }

    public static function applySiblingSafeOrder(string $table, array $orderedIds): array
    {
        $orderedIds = array_values(array_unique(array_filter(array_map('intval', $orderedIds), fn ($id) => $id > 0)));
        if (!$orderedIds) {
            return ['updated' => 0, 'mapping' => []];
        }

        $rows = DB::table($table)->whereIn('id', $orderedIds)->get(['id', 'display_index']);
        $current = [];
        foreach ($rows as $row) {
            $current[(int) $row->id] = $row->display_index !== null ? (int) $row->display_index : null;
        }
        $orderedIds = array_values(array_filter($orderedIds, fn ($id) => array_key_exists($id, $current)));
        if (!$orderedIds) {
            return ['updated' => 0, 'mapping' => []];
        }

        $pool = [];
        foreach ($orderedIds as $id) {
            if (!empty($current[$id])) {
                $pool[] = $current[$id];
            }
        }
        sort($pool, SORT_NUMERIC);

        $next = (int) DB::table($table)->max('display_index');
        $used = [];
        $unique = [];
        foreach ($pool as $value) {
            if (isset($used[$value])) {
                do {
                    $next++;
                } while (isset($used[$next]));
                $unique[] = $next;
                $used[$next] = true;
            } else {
                $unique[] = $value;
                $used[$value] = true;
            }
        }
        while (count($unique) < count($orderedIds)) {
            do {
                $next++;
            } while (isset($used[$next]));
            $unique[] = $next;
            $used[$next] = true;
        }
        sort($unique, SORT_NUMERIC);

        $tmpBase = max($next, (int) DB::table($table)->max('display_index')) + 1000000;
        foreach ($orderedIds as $i => $id) {
            DB::table($table)->where('id', $id)->update(['display_index' => $tmpBase + $i]);
        }

        $mapping = [];
        foreach ($orderedIds as $i => $id) {
            $idx = (int) $unique[$i];
            DB::table($table)->where('id', $id)->update(['display_index' => $idx]);
            $mapping[$id] = $idx;
        }

        return ['updated' => count($orderedIds), 'mapping' => $mapping];
    }
}
