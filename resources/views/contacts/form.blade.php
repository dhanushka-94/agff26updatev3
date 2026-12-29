@extends('layouts.app')
@section('title', $mode === 'create' ? 'Add contact' : 'Edit contact')
@section('content')
<div class="page-head">
    <div>
        <h1>{{ $mode === 'create' ? 'Add contact' : 'Edit contact' }}</h1>
        <div class="page-kicker">Phones must use +94 followed by 9 digits. Empty phone and email fields are allowed.</div>
    </div>
</div>
<div id="contactCascade" hidden data-cascade='@json($cascade)'></div>
<form class="card p-3" method="POST" action="{{ $mode === 'create' ? route('contacts.store') : route('contacts.update', $contact) }}" novalidate>
    @csrf
    @if($mode === 'edit') @method('PUT') @endif
    <div class="row g-3">
        <div class="col-12 col-md-3">
            <label class="form-label">Title</label>
            <select class="form-select @error('title_id') is-invalid @enderror" name="title_id">
                <option value="">—</option>
                @foreach($options['titles'] as $opt)<option value="{{ $opt->id }}" @selected(old('title_id', $contact->title_id) == $opt->id)>{{ $opt->display_index ? $opt->display_index.'. ' : '' }}{{ $opt->name }}</option>@endforeach
            </select>
            @error('title_id')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-9">
            <label class="form-label">Full name</label>
            <input class="form-control @error('fullName') is-invalid @enderror" name="fullName" value="{{ old('fullName', $contact->fullName) }}" minlength="2" maxlength="255" required>
            @error('fullName')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label">Designation</label>
            <select class="form-select" name="designation_id">
                <option value="">—</option>
                @foreach($options['designations'] as $opt)<option value="{{ $opt->id }}" @selected(old('designation_id', $contact->designation_id) == $opt->id)>{{ $opt->display_index ? $opt->display_index.'. ' : '' }}{{ $opt->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label">Department</label>
            <select class="form-select" name="department_id" id="department_id">
                <option value="">—</option>
                @foreach($options['departments'] as $opt)<option value="{{ $opt->id }}" @selected(old('department_id', $contact->department_id) == $opt->id)>{{ $opt->display_index ? $opt->display_index.'. ' : '' }}{{ $opt->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label">Institute</label>
            <select class="form-select" name="institute_id" id="institute_id">
                <option value="">—</option>
                @foreach($options['institutes'] as $opt)<option value="{{ $opt->id }}" @selected(old('institute_id', $contact->institute_id) == $opt->id)>{{ $opt->display_index ? $opt->display_index.'. ' : '' }}{{ $opt->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label">Regional / sub-station</label>
            <select class="form-select" name="regional_station_id" id="regional_station_id">
                <option value="">—</option>
                @foreach($options['regional_stations'] as $opt)<option value="{{ $opt->id }}" @selected(old('regional_station_id', $contact->regional_station_id) == $opt->id)>{{ $opt->display_index ? $opt->display_index.'. ' : '' }}{{ $opt->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label">Unit</label>
            <select class="form-select" name="unit_id" id="unit_id">
                <option value="">—</option>
                @foreach($options['units'] as $opt)<option value="{{ $opt->id }}" @selected(old('unit_id', $contact->unit_id) == $opt->id)>{{ $opt->display_index ? $opt->display_index.'. ' : '' }}{{ $opt->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label">Type</label>
            <select class="form-select" name="contact_type_id">
                <option value="">—</option>
                @foreach($options['contact_types'] as $opt)<option value="{{ $opt->id }}" @selected(old('contact_type_id', $contact->contact_type_id) == $opt->id)>{{ $opt->display_index ? $opt->display_index.'. ' : '' }}{{ $opt->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label">Status</label>
            <select class="form-select" name="contact_status_id">
                <option value="">—</option>
                @foreach($options['contact_statuses'] as $opt)<option value="{{ $opt->id }}" @selected(old('contact_status_id', $contact->contact_status_id) == $opt->id)>{{ $opt->display_index ? $opt->display_index.'. ' : '' }}{{ $opt->name }}</option>@endforeach
            </select>
        </div>
        @foreach(['mobileNo1'=>'Mobile 1','mobileNo2'=>'Mobile 2','whatsAppNo'=>'WhatsApp','officeNo1'=>'Office 1','officeNo2'=>'Office 2','faxNo1'=>'Fax 1','faxNo2'=>'Fax 2'] as $field => $label)
            <div class="col-12 col-sm-6 col-xl-3">
                <label class="form-label">{{ $label }}</label>
                <input class="form-control @error($field) is-invalid @enderror" name="{{ $field }}" value="{{ old($field, $contact->$field) }}" placeholder="+94XXXXXXXXX" data-phone maxlength="20">
                <div class="small text-muted" data-phone-hint>Optional. Use +94 and 9 digits.</div>
                @error($field)<div class="field-error">{{ $message }}</div>@enderror
            </div>
        @endforeach
        <div class="col-12 col-md-6">
            <label class="form-label">Personal email</label>
            <input class="form-control @error('personalEmail') is-invalid @enderror" type="email" name="personalEmail" value="{{ old('personalEmail', $contact->personalEmail) }}" maxlength="255">
            @error('personalEmail')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label">Official email</label>
            <input class="form-control @error('officialEmail') is-invalid @enderror" type="email" name="officialEmail" value="{{ old('officialEmail', $contact->officialEmail) }}" maxlength="255">
            @error('officialEmail')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div class="col-12"><label class="form-label">Address</label><textarea class="form-control" name="address" rows="2" maxlength="5000">{{ old('address', $contact->address) }}</textarea></div>
        <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2" maxlength="5000">{{ old('description', $contact->description) }}</textarea></div>
    </div>
    <div class="mt-3 d-flex flex-wrap gap-2">
        <button class="btn btn-success">Save contact</button>
        <a class="btn btn-outline-secondary" href="{{ $mode === 'edit' ? route('contacts.show', $contact) : route('contacts.index') }}">Cancel</a>
    </div>
</form>
@endsection
@push('scripts')
<script src="{{ asset('assets/js/contact-form.js') }}"></script>
@endpush
