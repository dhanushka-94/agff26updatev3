@extends('layouts.app')
@section('title', 'References')
@section('content')
<div class="page-head">
    <div>
        <h1>References</h1>
        <div class="page-kicker">{{ $reorder && $canEdit ? 'Drag the handle to change display order.' : 'Search results are listed without drag reorder.' }}</div>
    </div>
</div>
<div class="ref-tabs mb-3">
    @foreach($tables as $key => $meta)
        <a class="btn btn-sm {{ $table === $key ? 'btn-success' : 'btn-outline-success' }}" href="{{ route('references.index', ['table' => $key]) }}">{{ $meta['label'] }}</a>
    @endforeach
</div>
<form class="row g-2 mb-3" method="GET">
    <input type="hidden" name="table" value="{{ $table }}">
    <div class="col-12 col-md-4"><input class="form-control" name="q" value="{{ $search }}" placeholder="Search names"></div>
    <div class="col-12 col-md-2"><button class="btn btn-outline-success w-100">Search</button></div>
</form>
@if($canEdit)
<form class="card p-3 mb-3" method="POST" action="{{ route('references.store') }}">
    @csrf
    <input type="hidden" name="table" value="{{ $table }}">
    <div class="row g-2">
        <div class="col-12 col-md-8"><input class="form-control" name="name" maxlength="{{ \App\Support\ReferenceCatalog::nameMax($table) }}" placeholder="New {{ strtolower($tables[$table]['label']) }} name" required></div>
        <div class="col-12 col-md-4"><button class="btn btn-success w-100">Add</button></div>
    </div>
</form>
@endif
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr>@if($canEdit && $reorder)<th></th>@endif<th>Order</th><th>Name</th><th>Used by</th><th></th></tr></thead>
            <tbody id="refSort" data-table="{{ $table }}" data-reorder-url="{{ route('references.reorder') }}">
            @foreach($items as $item)
                <tr data-id="{{ $item->id }}">
                    @if($canEdit && $reorder)<td class="drag-handle" title="Drag to reorder"><i class="bi bi-grip-vertical"></i></td>@endif
                    <td><span class="order-pill">{{ $item->display_index ?: '—' }}</span></td>
                    <td>
                        @if($canEdit)
                            <form class="ref-edit" method="POST" action="{{ route('references.update', $item->id) }}">
                                @csrf @method('PUT')
                                <input type="hidden" name="table" value="{{ $table }}">
                                <input class="form-control form-control-sm" name="name" value="{{ $item->name }}" maxlength="{{ \App\Support\ReferenceCatalog::nameMax($table) }}" required>
                                <button class="btn btn-sm btn-outline-success">Save</button>
                            </form>
                        @else
                            {{ $item->name }}
                        @endif
                    </td>
                    <td>{{ (int) ($usage[$item->id] ?? 0) }}</td>
                    <td class="text-end">
                        @if($canEdit)
                            <form method="POST" action="{{ route('references.destroy', $item->id) }}" data-confirm="Delete this item?">
                                @csrf @method('DELETE')
                                <input type="hidden" name="table" value="{{ $table }}">
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@if(!$reorder)
<div class="mt-3">{{ $items->links() }}</div>
@endif
@endsection
@if($canEdit && $reorder)
@push('scripts')
<script src="{{ asset('assets/js/references.js') }}"></script>
@endpush
@endif
