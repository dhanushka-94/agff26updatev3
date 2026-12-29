@extends('layouts.app')
@section('title', 'Insights')
@section('content')
<div class="page-head">
    <div>
        <h1>Insights</h1>
        <div class="page-kicker">Directory completeness across email, phones, and offices.</div>
    </div>
</div>
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><div class="card stat p-3"><div class="label">With email</div><div class="value">{{ number_format($insights['email']['any_email']) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="card stat p-3"><div class="label">No email</div><div class="value">{{ number_format($insights['email']['no_email']) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="card stat p-3"><div class="label">Mobile 1 filled</div><div class="value">{{ number_format($insights['phone']['mobile1']) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="card stat p-3"><div class="label">No phone</div><div class="value">{{ number_format($insights['phone']['no_phone']) }}</div></div></div>
</div>
<div class="row g-3">
    @foreach(['by_department'=>'Departments','by_designation'=>'Designations','by_type'=>'Types','by_status'=>'Statuses'] as $key => $label)
        @php $max = max($insights['charts'][$key]['values'] ?: [1]); @endphp
        <div class="col-12 col-lg-6">
            <div class="card p-3">
                <div class="panel-title">{{ $label }}</div>
                @foreach($insights['charts'][$key]['labels'] as $i => $name)
                    @php $value = $insights['charts'][$key]['values'][$i]; @endphp
                    <div class="bar-row">
                        <div class="bar-meta"><span>{{ $name }}</span><strong>{{ number_format($value) }}</strong></div>
                        <div class="bar-track"><div class="bar-fill" data-pct="{{ $max ? round(($value / $max) * 100) : 0 }}"></div></div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
@endsection
