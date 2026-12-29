@extends('layouts.app')
@section('title', 'Activity logs')
@section('content')
<div class="page-head">
    <div>
        <h1>Activity logs</h1>
        <div class="page-kicker">Sign-in, CRUD, import, merge, and reorder history.</div>
    </div>
</div>
<form class="card p-3 mb-3" method="GET">
    <div class="row g-2">
        <div class="col-12 col-md-5"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Search user, action, or details"></div>
        <div class="col-12 col-md-2"><button class="btn btn-outline-success w-100">Search</button></div>
    </div>
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th></tr></thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="text-nowrap">{{ lk_datetime($log->created_at) }}</td>
                    <td>{{ $log->username }}</td>
                    <td><span class="action-chip">{{ $log->action }}</span> <span class="small text-muted">{{ $log->entity_type }}</span></td>
                    <td class="small">{{ \Illuminate\Support\Str::limit($log->details, 180) }}</td>
                </tr>
            @empty
                <tr><td colspan="4"><div class="empty-state">No activity yet.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
