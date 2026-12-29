<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Hierarchy
{
    public static function tree(): array
    {
        $rows = DB::select("SELECT
                c.id, c.fullName, c.designation, c.mobileNo1, c.display_index AS contact_display_index,
                c.department_id, COALESCE(d.name, c.department) AS department_name, d.display_index AS department_display_index,
                c.institute_id, COALESCE(i.name, c.institute) AS institute_name, i.display_index AS institute_display_index,
                c.regional_station_id, COALESCE(rs.name, c.regional_sub_station) AS regional_name, rs.display_index AS station_display_index,
                c.unit_id, COALESCE(u.name, c.unit) AS unit_name, u.display_index AS unit_display_index
            FROM contacts c
            LEFT JOIN departments d ON c.department_id = d.id
            LEFT JOIN institutes i ON c.institute_id = i.id
            LEFT JOIN regional_stations rs ON c.regional_station_id = rs.id
            LEFT JOIN units u ON c.unit_id = u.id
            ORDER BY
                d.display_index IS NULL, d.display_index, department_name,
                i.display_index IS NULL, i.display_index, institute_name,
                rs.display_index IS NULL, rs.display_index, regional_name,
                u.display_index IS NULL, u.display_index, unit_name,
                c.display_index IS NULL, c.display_index, c.id");

        $tree = [];
        $deptIndex = [];
        $instIndex = [];
        $stIndex = [];
        $unitIndex = [];
        $stats = ['contacts' => 0, 'departments' => 0, 'institutes' => 0, 'stations' => 0, 'units' => 0];

        foreach ($rows as $row) {
            $stats['contacts']++;
            $deptName = self::label($row->department_name, '(No department)');
            $instName = self::label($row->institute_name, '(No institute)');
            $stName = self::label($row->regional_name, '(No regional / sub-station)');
            $unitName = self::label($row->unit_name, '(No unit)');
            $deptId = $row->department_id ? (int) $row->department_id : null;
            $instId = $row->institute_id ? (int) $row->institute_id : null;
            $stId = $row->regional_station_id ? (int) $row->regional_station_id : null;
            $unitId = $row->unit_id ? (int) $row->unit_id : null;

            $deptKey = 'd:'.($deptId ?: 'x:'.mb_strtolower($deptName));
            $instKey = $deptKey.'|i:'.($instId ?: 'x:'.mb_strtolower($instName));
            $stKey = $instKey.'|r:'.($stId ?: 'x:'.mb_strtolower($stName));
            $unitKey = $stKey.'|u:'.($unitId ?: 'x:'.mb_strtolower($unitName));

            if (!isset($deptIndex[$deptKey])) {
                $tree[] = [
                    'key' => $deptKey,
                    'type' => 'department',
                    'ref_id' => $deptId,
                    'display_index' => $row->department_display_index !== null ? (int) $row->department_display_index : null,
                    'name' => $deptName,
                    'count' => 0,
                    'children' => [],
                ];
                $deptIndex[$deptKey] = count($tree) - 1;
                $stats['departments']++;
            }
            $di = $deptIndex[$deptKey];
            $tree[$di]['count']++;

            if (!isset($instIndex[$instKey])) {
                $tree[$di]['children'][] = [
                    'key' => $instKey,
                    'type' => 'institute',
                    'ref_id' => $instId,
                    'display_index' => $row->institute_display_index !== null ? (int) $row->institute_display_index : null,
                    'name' => $instName,
                    'count' => 0,
                    'children' => [],
                ];
                $instIndex[$instKey] = count($tree[$di]['children']) - 1;
                $stats['institutes']++;
            }
            $ii = $instIndex[$instKey];
            $tree[$di]['children'][$ii]['count']++;

            if (!isset($stIndex[$stKey])) {
                $tree[$di]['children'][$ii]['children'][] = [
                    'key' => $stKey,
                    'type' => 'station',
                    'ref_id' => $stId,
                    'display_index' => $row->station_display_index !== null ? (int) $row->station_display_index : null,
                    'name' => $stName,
                    'count' => 0,
                    'children' => [],
                ];
                $stIndex[$stKey] = count($tree[$di]['children'][$ii]['children']) - 1;
                $stats['stations']++;
            }
            $si = $stIndex[$stKey];
            $tree[$di]['children'][$ii]['children'][$si]['count']++;

            if (!isset($unitIndex[$unitKey])) {
                $tree[$di]['children'][$ii]['children'][$si]['children'][] = [
                    'key' => $unitKey,
                    'type' => 'unit',
                    'ref_id' => $unitId,
                    'display_index' => $row->unit_display_index !== null ? (int) $row->unit_display_index : null,
                    'name' => $unitName,
                    'count' => 0,
                    'contacts' => [],
                ];
                $unitIndex[$unitKey] = count($tree[$di]['children'][$ii]['children'][$si]['children']) - 1;
                $stats['units']++;
            }
            $ui = $unitIndex[$unitKey];
            $tree[$di]['children'][$ii]['children'][$si]['children'][$ui]['count']++;
            $tree[$di]['children'][$ii]['children'][$si]['children'][$ui]['contacts'][] = [
                'id' => (int) $row->id,
                'display_index' => $row->contact_display_index !== null ? (int) $row->contact_display_index : null,
                'name' => $row->fullName,
                'designation' => $row->designation ?: '',
                'mobile' => $row->mobileNo1 ?: '',
            ];
        }

        return ['stats' => $stats, 'tree' => $tree];
    }

    public static function cascadeMaps(): array
    {
        $institutesByDept = [];
        $stationsByInst = [];
        $unitsByStation = [];
        $unitsByInst = [];

        foreach (DB::table('contacts')->select('department_id', 'institute_id')->whereNotNull('department_id')->whereNotNull('institute_id')->distinct()->get() as $row) {
            $institutesByDept[(string) $row->department_id][] = (int) $row->institute_id;
        }
        foreach (DB::table('contacts')->select('institute_id', 'regional_station_id')->whereNotNull('institute_id')->whereNotNull('regional_station_id')->distinct()->get() as $row) {
            $stationsByInst[(string) $row->institute_id][] = (int) $row->regional_station_id;
        }
        foreach (DB::table('contacts')->select('regional_station_id', 'unit_id')->whereNotNull('regional_station_id')->whereNotNull('unit_id')->distinct()->get() as $row) {
            $unitsByStation[(string) $row->regional_station_id][] = (int) $row->unit_id;
        }
        foreach (DB::table('contacts')->select('institute_id', 'unit_id')->whereNotNull('institute_id')->whereNotNull('unit_id')->distinct()->get() as $row) {
            $unitsByInst[(string) $row->institute_id][] = (int) $row->unit_id;
        }

        return compact('institutesByDept', 'stationsByInst', 'unitsByStation', 'unitsByInst');
    }

    private static function label(?string $name, string $fallback): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', str_replace(["\r", "\n"], ' ', (string) $name)));
        return $name !== '' ? $name : $fallback;
    }
}
