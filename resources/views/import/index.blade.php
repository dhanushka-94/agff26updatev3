@extends('layouts.app')
@section('title', 'Import')
@section('content')
<div class="page-head">
    <div>
        <h1>Import contacts</h1>
        <div class="page-kicker">Drop an Excel file or choose one. Invalid phones and emails are cleared instead of stored.</div>
    </div>
    @canperm('imports.create')
        <a class="btn btn-outline-success" href="{{ route('import.sample') }}">Download sample</a>
    @endcanperm
</div>
@canperm('imports.create')
<form class="card p-3 mb-3" method="POST" action="{{ route('import.store') }}" enctype="multipart/form-data">
    @csrf
    <div class="dropzone mb-3" data-dropzone="#excelFile">
        <i class="bi bi-cloud-arrow-up"></i>
        <div class="fw-semibold mt-2">Drag and drop Excel file here</div>
        <div class="text-muted small" data-drop-label>.xls or .xlsx, max 5MB</div>
        <input class="d-none" id="excelFile" type="file" name="excelFile" accept=".xls,.xlsx" required>
    </div>
    @error('excelFile')<div class="field-error mb-2">{{ $message }}</div>@enderror
    <button class="btn btn-success">Upload and import</button>
</form>
@endcanperm
<div class="card">
    <div class="table-responsive">
    <table class="table table-hover mb-0">
        <thead><tr><th>File</th><th>Records</th><th>Date</th><th></th></tr></thead>
        <tbody>
        @forelse($imports as $import)
            <tr>
                <td><a href="{{ route('import.show', $import) }}">{{ $import->file_name }}</a></td>
                <td>{{ $import->records_imported }}</td>
                <td>{{ lk_datetime($import->import_date) }}</td>
                <td class="text-end">
                    <a class="btn btn-sm btn-outline-success" href="{{ route('import.show', $import) }}">Open</a>
                    @if($canManage)
                    <form class="d-inline" method="POST" action="{{ route('import.destroy', $import) }}" data-confirm="Delete this import and all of its contacts?">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-muted">No imports yet.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
<div class="mt-3">{{ $imports->links() }}</div>
@endsection
