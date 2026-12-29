@extends('layouts.app')
@section('title', $snapshot->version_name)
@section('content')
<div class="page-head">
    <div>
        <h1>{{ $snapshot->version_name }}</h1>
        <div class="page-kicker">{{ $snapshot->version_description ?: 'No description' }} · {{ $snapshot->contacts_count }} contacts · {{ $snapshot->references_count }} references</div>
    </div>
    <div class="page-actions">
        <a class="btn btn-outline-secondary" href="{{ route('versions.index') }}">Back</a>
        @canperm('versions.restore')
            <a class="btn btn-outline-success" href="{{ route('versions.restore', $snapshot) }}">Restore</a>
        @endcanperm
    </div>
</div>
<div class="card">
    <div class="table-responsive">
    <table class="table table-hover mb-0">
        <thead><tr><th>Contact ID</th><th>Saved name</th></tr></thead>
        <tbody>
        @foreach($contacts as $row)
            @php $data = json_decode($row->data_json, true) ?: []; @endphp
            <tr>
                <td><span class="id-pill">{{ $row->contact_id }}</span></td>
                <td>{{ $data['fullName'] ?? '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
<div class="mt-3">{{ $contacts->links() }}</div>
@endsection
