<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $query = ActivityLog::query()->orderByDesc('id');
        if ($request->filled('q')) {
            $q = '%'.$request->query('q').'%';
            $query->where(function ($builder) use ($q) {
                $builder->where('username', 'like', $q)
                    ->orWhere('action', 'like', $q)
                    ->orWhere('details', 'like', $q);
            });
        }
        return view('logs.index', [
            'logs' => $query->paginate(40)->withQueryString(),
        ]);
    }
}
