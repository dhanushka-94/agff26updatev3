<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VersionSnapshot;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VersionsApiController extends Controller
{
    public function __invoke(Request $request)
    {
        if (!$request->isMethod('GET') && !$request->isMethod('HEAD')) {
            return ApiResponse::make([
                'status' => 'error',
                'timestamp' => now()->format('Y-m-d H:i:s'),
                'message' => 'Method Not Allowed',
                'error' => 'Only GET requests are supported for version data',
            ], 405);
        }

        try {
            $snapshotId = $request->filled('id') ? (int) $request->query('id') : 0;
            if ($snapshotId > 0) {
                $snapshot = VersionSnapshot::query()->with('creator')->find($snapshotId);
                if (!$snapshot) {
                    return ApiResponse::make([
                        'status' => 'error',
                        'timestamp' => now()->format('Y-m-d H:i:s'),
                        'message' => 'Snapshot not found',
                        'error' => 'No snapshot with ID '.$snapshotId.' exists',
                    ], 404);
                }
                $data = $this->snapshotRow($snapshot);
                $data['contacts_count'] = (int) DB::table('snapshot_contacts')->where('snapshot_id', $snapshotId)->count();
                $data['references_count'] = (int) DB::table('snapshot_references')->where('snapshot_id', $snapshotId)->count();
                return ApiResponse::make(ApiResponse::envelope($data, ['type' => 'snapshot_details']));
            }

            $page = max(1, (int) $request->query('page', 1));
            $limit = min(100, max(1, (int) $request->query('limit', 20)));
            $query = VersionSnapshot::query()->with('creator');
            if (in_array($request->query('type'), ['full', 'contacts', 'references'], true)) {
                $query->where('snapshot_type', $request->query('type'));
            }
            if (in_array($request->query('status'), ['completed', 'in_progress', 'failed'], true)) {
                $query->where('status', $request->query('status'));
            }
            $total = (clone $query)->count();
            $rows = $query->orderByDesc('created_at')->forPage($page, $limit)->get()->map(fn ($s) => $this->snapshotRow($s))->all();

            return ApiResponse::make(ApiResponse::envelope($rows, [
                'type' => 'snapshots_list',
                'pagination' => [
                    'total_items' => $total,
                    'total_pages' => (int) ceil($total / $limit),
                    'current_page' => $page,
                    'limit' => $limit,
                ],
            ]));
        } catch (\Throwable $e) {
            return ApiResponse::error(500, 'Internal Server Error', 'Unable to load version data');
        }
    }

    private function snapshotRow(VersionSnapshot $snapshot): array
    {
        return [
            'id' => (int) $snapshot->id,
            'version_name' => $snapshot->version_name,
            'version_description' => $snapshot->version_description,
            'created_by' => (int) $snapshot->created_by,
            'created_at' => optional($snapshot->created_at)->format('Y-m-d H:i:s') ?? (string) $snapshot->getRawOriginal('created_at'),
            'snapshot_type' => $snapshot->snapshot_type,
            'status' => $snapshot->status,
            'contacts_count' => (int) $snapshot->contacts_count,
            'references_count' => (int) $snapshot->references_count,
            'username' => $snapshot->creator?->username,
        ];
    }
}
