@extends('layouts.app')
@section('title', 'Restore '.$snapshot->version_name)
@section('content')
<div class="page-head">
    <div>
        <h1>Restore {{ $snapshot->version_name }}</h1>
        <div class="page-kicker">This replaces live directory data with the selected snapshot.</div>
    </div>
    <div class="page-actions">
        <a class="btn btn-outline-secondary" href="{{ route('versions.show', $snapshot) }}">Back</a>
    </div>
</div>
<div class="card p-3 mb-3">
    <div class="detail-grid">
        <div class="detail-item"><div class="k">Version</div><div class="v">{{ $snapshot->version_name }}</div></div>
        <div class="detail-item"><div class="k">Type</div><div class="v">{{ $snapshot->snapshot_type }}</div></div>
        <div class="detail-item"><div class="k">Contacts</div><div class="v">{{ number_format($snapshot->contacts_count) }}</div></div>
        <div class="detail-item"><div class="k">References</div><div class="v">{{ number_format($snapshot->references_count) }}</div></div>
        <div class="detail-item"><div class="k">Created</div><div class="v">{{ lk_datetime($snapshot->created_at) }}</div></div>
        <div class="detail-item"><div class="k">Status</div><div class="v">{{ $snapshot->status }}</div></div>
    </div>
</div>
<div class="alert alert-danger">
    Restoring this snapshot overwrites current contacts and/or references. A backup snapshot is created first unless you turn that off.
</div>
<form class="card p-3" method="POST" action="{{ route('versions.restore.store', $snapshot) }}" data-confirm="Restore this snapshot and overwrite live directory data?">
    @csrf
    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="confirm_restore" value="1" id="confirm_restore" required>
        <label class="form-check-label" for="confirm_restore">I understand this will overwrite current directory data.</label>
    </div>
    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="create_backup" value="1" id="create_backup" checked>
        <label class="form-check-label" for="create_backup">Create a backup snapshot of the current data first.</label>
    </div>
    <div class="mb-3">
        <label class="form-label" for="confirm_text">Type RESTORE to confirm</label>
        <input class="form-control" id="confirm_text" name="confirm_text" maxlength="20" required>
    </div>
    <button class="btn btn-danger">Restore snapshot</button>
</form>
@endsection
