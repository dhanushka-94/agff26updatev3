@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
    $topInstitute = max($insights['charts']['by_institute']['values'] ?: [1]);
@endphp
<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <div class="page-kicker">Live directory overview for the Agri Staff mobile app.</div>
    </div>
    <div class="page-actions">
        @canperm('contacts.view')<a class="btn btn-outline-success" href="{{ route('contacts.index') }}">Browse contacts</a>@endcanperm
        @canperm('contacts.create')<a class="btn btn-success" href="{{ route('contacts.create') }}"><i class="bi bi-plus-lg me-1"></i>Add contact</a>@endcanperm
    </div>
</div>
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="card stat p-3"><div class="label">Contacts</div><div class="value">{{ number_format($insights['totals']['contacts']) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="card stat p-3"><div class="label">Imports</div><div class="value">{{ number_format($insights['totals']['imports']) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="card stat p-3"><div class="label">Imported records</div><div class="value">{{ number_format($insights['totals']['records_imported']) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="card stat p-3"><div class="label">Reference items</div><div class="value">{{ number_format($insights['totals']['reference_items']) }}</div></div></div>
</div>
<div class="row g-3">
    <div class="col-12 col-lg-7">
        <div class="card p-3">
            <div class="panel-title">Top institutes</div>
            @foreach($insights['charts']['by_institute']['labels'] as $i => $label)
                @php $value = $insights['charts']['by_institute']['values'][$i]; @endphp
                <div class="bar-row">
                    <div class="bar-meta"><span>{{ $label }}</span><strong>{{ number_format($value) }}</strong></div>
                    <div class="bar-track"><div class="bar-fill" data-pct="{{ $topInstitute ? round(($value / $topInstitute) * 100) : 0 }}"></div></div>
                </div>
            @endforeach
        </div>
    </div>
    <div class="col-12 col-lg-5">
        <div class="card p-3">
            <div class="panel-title">Recent imports</div>
            @forelse($insights['recent_imports'] as $import)
                <div class="d-flex justify-content-between gap-2 py-2 border-bottom">
                    <div class="min-w-0">
                        <a href="{{ route('import.show', $import->id) }}">{{ $import->file_name }}</a>
                        <div class="small text-muted">{{ lk_datetime($import->import_date) }}</div>
                    </div>
                    <span class="id-pill">{{ $import->records_imported }}</span>
                </div>
            @empty
                <div class="empty-state">No imports yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
