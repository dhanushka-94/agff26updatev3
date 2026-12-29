@extends('layouts.app')
@section('title', $import->file_name)
@section('content')
<div class="page-head">
    <div>
        <h1>{{ $import->file_name }}</h1>
        <div class="page-kicker">{{ $import->records_imported }} records · {{ lk_datetime($import->import_date) }}</div>
    </div>
    <div class="page-actions">
        <a class="btn btn-outline-secondary" href="{{ route('import.index') }}">Back</a>
        <a class="btn btn-outline-success" href="{{ route('contacts.index', ['import_id' => $import->id]) }}">Filter contacts</a>
        @if($canManage)
        <form method="POST" action="{{ route('import.destroy', $import) }}" data-confirm="Delete this import and all of its contacts?">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger">Delete import</button>
        </form>
        @endif
    </div>
</div>
<div class="card">
    <div class="table-responsive">
    <table class="table table-hover mb-0">
        <thead><tr><th>ID</th><th>Order</th><th>Name</th><th>Mobile</th></tr></thead>
        <tbody>
        @forelse($contacts as $contact)
            <tr>
                <td><span class="id-pill">{{ $contact->id }}</span></td>
                <td>{{ $contact->display_index ?: '—' }}</td>
                <td><a href="{{ route('contacts.show', $contact) }}">{{ $contact->fullName }}</a></td>
                <td>{{ $contact->mobileNo1 ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-muted">No contacts remain in this import.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
<div class="mt-3">{{ $contacts->links() }}</div>
@endsection
