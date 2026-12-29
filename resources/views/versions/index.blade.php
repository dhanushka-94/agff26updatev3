@extends('layouts.app')
@section('title', 'Versions')
@section('content')
<div class="page-head">
    <div>
        <h1>Versions</h1>
        <div class="page-kicker">Snapshots keep a copy of contacts and references for the mobile app.</div>
    </div>
</div>
@canperm('versions.create')
<form class="card p-3 mb-3" method="POST" action="{{ route('versions.store') }}">
    @csrf
    <div class="panel-title">Create snapshot</div>
    <div class="mb-2 text-muted">Next snapshot: {{ $nextVersion }}</div>
    <textarea class="form-control mb-2" name="version_description" rows="2" maxlength="2000" placeholder="Optional description"></textarea>
    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="increment_major" value="1" id="major"><label class="form-check-label" for="major">Increment major version</label></div>
    <button class="btn btn-success">Create snapshot</button>
</form>
@endcanperm
<div class="card">
    <div class="table-responsive">
    <table class="table table-hover mb-0">
        <thead><tr><th>Version</th><th>Type</th><th>Contacts</th><th>Created</th><th></th></tr></thead>
        <tbody>
        @forelse($snapshots as $snapshot)
            <tr>
                <td><a href="{{ route('versions.show', $snapshot) }}">{{ $snapshot->version_name }}</a></td>
                <td>{{ $snapshot->snapshot_type }}</td>
                <td>{{ $snapshot->contacts_count }}</td>
                <td>{{ lk_datetime($snapshot->created_at) }}</td>
                <td class="text-end text-nowrap">
                    @canperm('versions.restore')
                    <a class="btn btn-sm btn-outline-success" href="{{ route('versions.restore', $snapshot) }}">Restore</a>
                    @endcanperm
                    @canperm('versions.delete')
                    <form class="d-inline" method="POST" action="{{ route('versions.destroy', $snapshot) }}" data-confirm="Delete this snapshot?">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                    @endcanperm
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-muted">No snapshots yet.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
<div class="mt-3">{{ $snapshots->links() }}</div>
<p class="text-muted small mt-3">Restore is limited to administrators and creates a backup snapshot first by default.</p>
@endsection
