@extends('layouts.app')
@section('title', 'Contacts')
@section('content')
<div class="page-head">
    <div>
        <h1>Contacts</h1>
        <div class="page-kicker">{{ number_format($total) }} total contacts · ID is the unique list key</div>
    </div>
    @canperm('contacts.create')
        <a class="btn btn-success" href="{{ route('contacts.create') }}"><i class="bi bi-plus-lg me-1"></i>Add contact</a>
    @endcanperm
</div>
<form class="card p-3 mb-3" method="GET">
    <div class="row g-2">
        <div class="col-12 col-lg-4"><input class="form-control" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search ID, name, phone, email, office"></div>
        <div class="col-12 col-sm-6 col-lg-2">
            <select class="form-select" name="department_id">
                <option value="">Department</option>
                @foreach($options['departments'] as $opt)<option value="{{ $opt->id }}" @selected(($filters['department_id'] ?? '') == $opt->id)>{{ $opt->display_index ? $opt->display_index.'. ' : '' }}{{ $opt->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-12 col-sm-6 col-lg-2">
            <select class="form-select" name="institute_id">
                <option value="">Institute</option>
                @foreach($options['institutes'] as $opt)<option value="{{ $opt->id }}" @selected(($filters['institute_id'] ?? '') == $opt->id)>{{ $opt->display_index ? $opt->display_index.'. ' : '' }}{{ $opt->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-12 col-sm-6 col-lg-2">
            <select class="form-select" name="contact_type_id">
                <option value="">Type</option>
                @foreach($options['contact_types'] as $opt)<option value="{{ $opt->id }}" @selected(($filters['contact_type_id'] ?? '') == $opt->id)>{{ $opt->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-12 col-sm-6 col-lg-2"><button class="btn btn-outline-success w-100">Filter</button></div>
        <div class="col-12 col-sm-6 col-lg-3">
            <select class="form-select" name="regional_station_id">
                <option value="">Station</option>
                @foreach($options['regional_stations'] as $opt)<option value="{{ $opt->id }}" @selected(($filters['regional_station_id'] ?? '') == $opt->id)>{{ $opt->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <select class="form-select" name="unit_id">
                <option value="">Unit</option>
                @foreach($options['units'] as $opt)<option value="{{ $opt->id }}" @selected(($filters['unit_id'] ?? '') == $opt->id)>{{ $opt->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <select class="form-select" name="contact_status_id">
                <option value="">Status</option>
                @foreach($options['contact_statuses'] as $opt)<option value="{{ $opt->id }}" @selected(($filters['contact_status_id'] ?? '') == $opt->id)>{{ $opt->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-12 col-sm-6 col-lg-3"><a class="btn btn-outline-secondary w-100" href="{{ route('contacts.index') }}">Reset</a></div>
    </div>
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>ID</th><th>Order</th><th>Name</th><th>Designation</th><th>Institute</th><th>Mobile</th><th></th></tr></thead>
            <tbody>
            @forelse($contacts as $contact)
                <tr>
                    <td><span class="id-pill">{{ $contact->id }}</span></td>
                    <td><span class="order-pill">{{ $contact->display_index ?: '—' }}</span></td>
                    <td><a href="{{ route('contacts.show', $contact) }}">{{ $contact->fullName }}</a></td>
                    <td>
                        @if($contact->designationRef?->display_index)
                            <span class="text-muted">{{ $contact->designationRef->display_index }}.</span>
                        @endif
                        {{ $contact->designationRef?->name ?: $contact->designation }}
                    </td>
                    <td>
                        @if($contact->instituteRef?->display_index)
                            <span class="text-muted">{{ $contact->instituteRef->display_index }}.</span>
                        @endif
                        {{ $contact->instituteRef?->name ?: $contact->institute }}
                    </td>
                    <td>{{ $contact->mobileNo1 ?: '—' }}</td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-success" href="{{ route('contacts.show', $contact) }}">View</a>
                        @canperm('contacts.edit')<a class="btn btn-sm btn-outline-secondary" href="{{ route('contacts.edit', $contact) }}">Edit</a>@endcanperm
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted">No contacts found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $contacts->links() }}</div>
@endsection
