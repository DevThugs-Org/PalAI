@extends('layouts.admin')
@inject('reports','App\Services\AdminReportService')
@php
    $type = $report['type'];
    $filters = $report['filters'];
    $title = __('admin.types.'.$type);
    $private = in_array($type,['production','losses']);
    $label = match($type) {
        'membership'=>__('admin.association'),
        'assistance'=>__('admin.program_label'),
        default=>__('common.municipality'),
    };
    $allowed = fn($kind) => match($kind) {
        'assistance'=>['from','to'],
        'membership'=>['province','municipality'],
        default=>['from','to','province','municipality'],
    };
    $columns = [];
    foreach ($report['columns'] as $key) {
        $columns[$key] = $key==='label' ? $label : ['label'=>__('admin.columns.'.$key),'numeric'=>true];
    }
    $date = fn($value) => \Illuminate\Support\Carbon::parse($value)->format('d M Y');
    $icons = ['production'=>['leaf','green'],'assistance'=>['assistance','blue'],'losses'=>['alert','gold'],'membership'=>['people','violet']];
    $looks = ['farmers'=>['people','blue'],'farms'=>['map','green'],'area'=>['layers','teal'],'harvest'=>['total','lime'],'expenses'=>['subscriptions','violet'],
        'submitted'=>['clock','blue'],'under_review'=>['eye','violet'],'approved'=>['check','green'],'rejected'=>['rejected','red'],'total'=>['file','teal'],
        'reports'=>['file','blue'],'verified_reports'=>['check','green'],'claimed'=>['subscriptions','gold'],'verified'=>['subscriptions','green'],
        'active'=>['check','green'],'pending'=>['clock','gold'],'officers'=>['farmers','blue']];
    $default = [today()->startOfYear()->toDateString(),today()->toDateString()];
@endphp
@section('title',$title)
@section('content')
<x-admin.page-header :title="__('common.reports')" :purpose="__('admin.report_purpose')" icon="reports">
</x-admin.page-header>
<section class="section">
    <h2>{{ __('admin.choose_report') }}</h2>
    <nav class="type-cards" aria-label="{{ __('admin.report_type') }}">
        @foreach(__('admin.types') as $kind=>$text)
            <a class="type-card" href="{{ route('admin.reports.index',['type'=>$kind]+array_filter(array_intersect_key($filters,array_flip($allowed($kind))),'filled')) }}" @if($kind===$type) aria-current="true" @endif>
                <span class="tile tone-{{ $icons[$kind][1] }}" aria-hidden="true"><x-admin.icon :name="$icons[$kind][0]"/></span>
                <strong>{{ $text }}</strong><span>{{ __('admin.about.'.$kind) }}</span>
            </a>
        @endforeach
    </nav>
</section>
<section class="section">
<h2>{{ __('admin.set_filters') }}</h2>
<x-admin.filters floating class="with-dates" data-export-filters :values="$filters" :keep="['type'=>$type]" :chips="[
    'province'=>$filters['province']??null,
    'municipality'=>$filters['municipality']??null,
    'dates'=>$type!=='membership' && [$filters['from'],$filters['to']]!==$default ? $date($filters['from']).' – '.$date($filters['to']) : null,
]">
    <div class="filter-grid">
        @if($type!=='assistance')
            <x-admin.field name="province" type="select" :label="__('common.province')" :options="[''=>__('admin.all_provinces')]+$provinces" :value="$filters['province']??''"/>
            <x-admin.field name="municipality" type="select" :label="__('common.municipality')" :options="[''=>__('admin.all_towns')]+$municipalities" :value="$filters['municipality']??''"/>
        @endif
        @if($type!=='membership')
            <div class="dates">
                @foreach(['from','to'] as $field)
                    <x-admin.field :name="$field" type="date" :label="__('admin.'.$field)" :value="$filters[$field]" :max="today()->toDateString()"/>
                @endforeach
            </div>
        @endif
    </div>
</x-admin.filters>
</section>
@if($report['totals'])
    {{-- These are the totals of the table below. Withheld totals arrive here as text, never as a number. --}}
    <section class="section" data-report-totals>
        <h2>{{ __('admin.report_totals') }}</h2>
        <div @class(['metrics three','five'=>count($report['columns'])===6])>
            @foreach(array_slice($report['columns'],1) as $key)
                <x-admin.metric :icon="$looks[$key][0]" :tone="$looks[$key][1]" :label="__('admin.columns.'.$key)" :text="is_string($report['totals'][$key])" :value="$reports->format($key,$report['totals'][$key])"/>
            @endforeach
        </div>
    </section>
@endif
<section class="report-sheet card">
    <div class="row">
        <h2 class="card-title"><span class="tile tone-{{ $icons[$type][1] }} screen-only" aria-hidden="true"><x-admin.icon :name="$icons[$type][0]"/></span><span><span class="print-brand">PalAI · </span>{{ $title }}</span></h2>
        <div class="actions report-actions">
            <x-admin.button variant="primary" icon="download" :href="route('admin.reports.export',$filters)">{{ __('common.export') }}</x-admin.button>
            <x-admin.button class="js-only" type="button" icon="print" data-print>{{ __('admin.print') }}</x-admin.button>
            <noscript><p class="hint">{{ __('admin.print_help') }}</p></noscript>
        </div>
    </div>
    <p class="hint screen-only">{{ __('admin.applied_only') }} <strong class="danger" data-stale hidden role="status">{{ __('admin.stale_filters') }}</strong></p>
    <div>
        <ul class="report-meta">
            <li><x-admin.icon name="calendar" size="18"/><strong>@if($type==='membership'){{ __('admin.as_at') }} {{ $report['generated_at']->format('d M Y') }}@else{{ $date($filters['from']) }} – {{ $date($filters['to']) }}@endif</strong></li>
            @if($type!=='assistance')<li><x-admin.icon name="pin" size="18"/>{{ implode(', ',array_filter([$filters['municipality']??null,$filters['province']??null],'filled')) ?: __('common.all') }}</li>@endif
            <li><x-admin.icon name="clock" size="18"/>{{ __('admin.generated') }} {{ $report['generated_at']->format('d M Y, H:i') }} (Asia/Manila)</li>
        </ul>
        <p class="muted">{{ __('admin.basis.'.$type) }}</p>
        @if($private)<p class="muted">{{ __('admin.location_basis') }}</p>@endif
    </div>
    @if($report['rows'])
        <x-admin.table :caption="$title" :columns="array_values($columns)">
            @foreach([...$report['rows'],$report['totals']] as $row)
                <tr @class(['report-total'=>$loop->last])>
                    <x-admin.cell header :column="$columns['label']">{{ $row['label'] }}</x-admin.cell>
                    @foreach(array_slice($report['columns'],1) as $key)
                        <x-admin.cell :column="$columns[$key]">@if(is_string($row[$key]))<span class="badge neutral">{{ $reports->format($key,$row[$key]) }}</span>@else{{ $reports->format($key,$row[$key]) }}@endif</x-admin.cell>
                    @endforeach
                </tr>
            @endforeach
        </x-admin.table>
    @else
        <p class="muted">{{ __('admin.none') }}</p>
    @endif
    @if($private)<p><strong>{{ __('admin.withheld') }}</strong> · {{ __('admin.privacy') }}</p>@endif
</section>
@endsection
