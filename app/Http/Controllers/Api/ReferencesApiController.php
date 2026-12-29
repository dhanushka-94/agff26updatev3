<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use App\Support\DisplayOrder;
use App\Support\LankaTime;
use App\Support\ReferenceCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReferencesApiController extends Controller
{
    public function __invoke(Request $request)
    {
        $method = strtoupper($request->method());
        if ($method === 'HEAD') {
            $method = 'GET';
        }
        if (!in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
            return ApiResponse::error(405, 'Unsupported method: '.$method);
        }

        $table = (string) $request->query('table', '');
        if ($table !== '' && !ReferenceCatalog::isValid($table)) {
            return ApiResponse::error(400, 'Invalid table name');
        }

        try {
            return match ($method) {
                'GET' => $this->get($request, $table),
                'POST' => $this->post($request, $table),
                'PUT' => $this->put($request, $table),
                'DELETE' => $this->delete($request, $table),
            };
        } catch (\Throwable $e) {
            return ApiResponse::error(400, $e->getMessage());
        }
    }

    private function get(Request $request, string $table)
    {
        if ($table === '') {
            $all = [];
            foreach (ReferenceCatalog::tables() as $name => $meta) {
                $all[$name] = [
                    'name' => $meta['label'],
                    'count' => (int) DB::table($name)->count(),
                ];
            }
            return ApiResponse::make(ApiResponse::envelope($all));
        }

        if ($request->filled('id') && is_numeric($request->query('id'))) {
            $id = (int) $request->query('id');
            $row = DB::table($table)->where('id', $id)->first();
            if (!$row) {
                throw new \RuntimeException("Item with ID $id not found in $table");
            }
            return ApiResponse::make(ApiResponse::envelope($this->row($row)));
        }

        $search = (string) $request->query('search', '');
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(1, (int) $request->query('per_page', 50)));
        $sortBy = (string) $request->query('sort_by', 'name');
        $sortOrder = strtoupper((string) $request->query('sort_order', 'ASC')) === 'DESC' ? 'desc' : 'asc';
        if (!in_array($sortBy, ['id', 'name', 'display_index', 'created_at'], true)) {
            $sortBy = 'name';
        }

        $query = DB::table($table);
        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }
        $total = (clone $query)->count();
        $items = $query->orderBy($sortBy, $sortOrder)->forPage($page, $perPage)->get()->map(fn ($row) => $this->row($row))->all();

        return ApiResponse::make(ApiResponse::envelope($items, [
            'table' => $table,
            'display_name' => ReferenceCatalog::label($table),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => (int) ceil($total / max(1, $perPage)),
        ]));
    }

    private function post(Request $request, string $table)
    {
        if ($table === '') {
            throw new \RuntimeException('Table name is required for POST requests');
        }
        $input = $request->json()->all() ?: $request->all();
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            throw new \RuntimeException('Name is required');
        }
        if (mb_strlen($name) > ReferenceCatalog::nameMax($table)) {
            throw new \RuntimeException('Name is too long');
        }
        if (DB::table($table)->where('name', $name)->exists()) {
            throw new \RuntimeException("Item with name '$name' already exists in $table");
        }
        $id = DB::table($table)->insertGetId([
            'name' => $name,
            'display_index' => DisplayOrder::nextForTable($table),
        ]);
        $row = DB::table($table)->where('id', $id)->first();
        return ApiResponse::make(ApiResponse::envelope($this->row($row), [], 'Item created successfully'), 201);
    }

    private function put(Request $request, string $table)
    {
        if ($table === '') {
            throw new \RuntimeException('Table name is required for PUT requests');
        }
        $input = $request->json()->all() ?: $request->all();
        if (!isset($input['id']) || !is_numeric($input['id'])) {
            throw new \RuntimeException('Valid ID is required for updates');
        }
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            throw new \RuntimeException('Name is required');
        }
        if (mb_strlen($name) > ReferenceCatalog::nameMax($table)) {
            throw new \RuntimeException('Name is too long');
        }
        $id = (int) $input['id'];
        if (!DB::table($table)->where('id', $id)->exists()) {
            throw new \RuntimeException("Item with ID $id not found in $table");
        }
        if (DB::table($table)->where('name', $name)->where('id', '!=', $id)->exists()) {
            throw new \RuntimeException("Another item with name '$name' already exists in $table");
        }
        DB::table($table)->where('id', $id)->update(['name' => $name]);
        ReferenceCatalog::syncDenorm($table, $id, $name);
        $row = DB::table($table)->where('id', $id)->first();
        return ApiResponse::make(ApiResponse::envelope($this->row($row), [], 'Item updated successfully'));
    }

    private function delete(Request $request, string $table)
    {
        if ($table === '') {
            throw new \RuntimeException('Table name is required for DELETE requests');
        }
        if (!$request->filled('id') || !is_numeric($request->query('id'))) {
            throw new \RuntimeException('Valid ID is required for deletion');
        }
        $id = (int) $request->query('id');
        if (!DB::table($table)->where('id', $id)->exists()) {
            throw new \RuntimeException("Item with ID $id not found in $table");
        }
        $usage = ReferenceCatalog::usageCount($table, $id);
        if ($usage > 0) {
            throw new \RuntimeException("Cannot delete item: it is referenced by $usage contacts");
        }
        DB::table($table)->where('id', $id)->delete();
        return ApiResponse::make(ApiResponse::envelope(['id' => $id], [], 'Item deleted successfully'));
    }

    private function row(object $row): array
    {
        $data = (array) $row;
        foreach (['id', 'display_index'] as $key) {
            if (array_key_exists($key, $data)) {
                $data[$key] = ApiResponse::intOrNull($data[$key]);
            }
        }
        foreach (['created_at', 'updated_at'] as $key) {
            if (!empty($data[$key])) {
                $data[$key] = LankaTime::api($data[$key]);
            }
        }
        return $data;
    }
}
