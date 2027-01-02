@extends('layouts.admin')
@section('content')
@php
    $display = \App\Services\Display::class;
    $statuses = [];
    foreach(\App\Domain\Farming\Enums\FarmStatus::cases() as $status) {
        $statuses[$status->value] = __('farming.'.$status->value);
    }
    $iso = fn($date) => $date->toDateString();
    $start = $today->copy()->startOfYear();
    $periods = [
        'this_year'=>[$iso($start),$iso($today)],
        'twelve_months'=>[$iso($today->copy()->startOfMonth()->subMonthsNoOverflow(11)),$iso($today)],
        'last_year'=>[$iso($start->copy()->subYear()),$iso($start->copy()->subDay())],
    ];
    $chosen = [$filters['from'],$filters['to']];
    $place = array_filter(array_diff_key($filters,['from'=>1,'to'=>1]),'filled');
    $named = $from->format('d M Y').' – '.$to->format('d M Y');
@endphp
@php
    // The enum's fixed order keeps neighboring ring colors distinct for color-blind readers.
    $causes = array_map(fn($cause) => ['label'=>__('assistance.causes.'.$cause->value),'value'=>$period['losses'][$cause->value] ?? 0,'icon'=>strtolower($cause->value),'tone'=>strtolower($cause->value)], \App\Domain\Assistance\Enums\LossCause::cases());
    $trend = $period['trend'];
    $tones = ['green','blue','teal','gold','rose','violet'];
@endphp
<x-admin.page-header :title="__('admin.monitoring')" :purpose="__('admin.monitor_intro')" icon="monitoring">
</x-admin.page-header>
<nav class="chips" aria-label="{{ __('admin.period_filters') }}">
    <span class="tile" aria-hidden="true"><x-admin.icon name="calendar"/></span>
    @foreach($periods as $key=>[$first,$last])
        <a class="chip" href="{{ route('admin.monitoring.index',$place+['from'=>$first,'to'=>$last]) }}" @if($chosen===[$first,$last]) aria-current="true" @endif>{{ __('admin.'.$key) }}</a>
    @endforeach
</nav>
<x-admin.filters floating class="with-dates" :values="$filters" :chips="[
    'province'=>$filters['province']??null,
    'municipality'=>$filters['municipality']??null,
    'unassigned'=>($filters['unassigned']??false) ? __('admin.unassigned') : null,
    'farm_status'=>filled($filters['farm_status']??null) ? $statuses[$filters['farm_status']] : null,
    'dates'=>$chosen!==$periods['this_year'] ? $named : null,
]">
    <div class="filter-grid">
        <x-admin.field name="province" type="select" :label="__('common.province')" :options="[''=>__('admin.all_provinces')]+$provinces" :value="$filters['province']??''"/>
        <x-admin.field name="municipality" type="select" :label="__('common.municipality')" :options="[''=>__('admin.all_towns')]+$municipalities" :value="$filters['municipality']??''"/>
        <x-admin.field name="farm_status" type="select" :label="__('admin.farm_status')" :options="[''=>__('admin.all_statuses')]+$statuses" :value="$filters['farm_status']??''"/>
        <div class="dates">
            @foreach(['from','to'] as $field)
                <x-admin.field :name="$field" type="date" :label="__('admin.'.$field)" :max="$iso($today)" :value="$filters[$field]"/>
            @endforeach
            <div class="field">
                <label class="check" for="f-unassigned"><input type="checkbox" id="f-unassigned" name="unassigned" value="1" @checked(old('unassigned',$filters['unassigned']??false)) @error('unassigned') aria-invalid="true" aria-describedby="location-error" @enderror>{{ __('admin.unassigned') }}</label>
                @error('unassigned')<p class="error" id="location-error">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>
</x-admin.filters>
<details>
    <summary>{{ __('admin.how_figures') }}</summary>
    <div class="section muted"><p>{{ __('admin.location_basis') }}</p><p>{{ __('admin.period_basis') }}</p><p>{{ __('admin.yield_basis') }}</p></div>
</details>
<nav class="chips" aria-label="{{ __('admin.sections') }}">
    @foreach(['current'=>['admin.current_status','check'],'period'=>['admin.period','calendar'],'towns'=>['admin.by_town','pin'],'farms'=>['common.farms','leaf']] as $anchor=>[$text,$icon])
        <a class="chip" href="#{{ $anchor }}"><x-admin.icon :name="$icon" size="16"/>{{ __($text) }}</a>
    @endforeach
</nav>
<section class="section" id="current" tabindex="-1">
    <h2>{{ __('admin.current_status') }} · {{ $today->format('d M Y') }}</h2>
    <div class="metrics four">
        <x-admin.metric icon="people" tone="blue" :label="__('admin.with_farms')" :value="number_format($current['farmers'])"/>
        <x-admin.metric icon="map" tone="green" :label="__('common.farms')" :value="number_format($current['farms'])"/>
        <x-admin.metric icon="layers" tone="teal" :label="__('admin.area')" :value="$display::ha($current['area'])"/>
        <x-admin.metric icon="leaf" tone="lime" :label="__('admin.active_area')" :value="$display::ha($current['active'])"/>
    </div>
    <div class="split even level">
        <x-admin.donut-chart icon="check" :title="__('admin.by_status')" :items="$display::farmStatuses($current['statuses'])" :unit="__('common.farms')" :empty="__('assistance.empty')"/>
        <x-admin.bar-chart icon="leaf" tone="lime" :title="__('admin.varieties')" :values="$varieties" :empty="__('assistance.empty')"/>
    </div>
</section>
<section class="section" id="period" tabindex="-1">
    <h2>{{ __('admin.period') }} · {{ $named }}</h2>
    <div class="metrics four">
        <x-admin.metric icon="total" tone="green" :label="__('farming.harvests')" :value="$display::kg($period['harvest'])"/>
        <x-admin.metric icon="subscriptions" tone="violet" :label="__('common.expenses')" :value="$display::peso($period['expenses'])"/>
        <x-admin.metric icon="average" tone="gold" :label="__('admin.yield')" :text="$period['yield']===null" :value="$period['yield']===null ? __('admin.insufficient') : number_format($period['yield'],2).' kg/ha'"/>
        <x-admin.metric icon="disease" tone="rose" :label="__('admin.warnings')" :value="number_format($period['warnings'])" :note="__('admin.warning_basis')"><x-ai-disclaimer/></x-admin.metric>
    </div>
    <div class="split level">
        <x-admin.bar-chart variant="columns" unit="kg" icon="reports" highlight :stats="$display::harvestStats($trend)" :title="__('admin.trend')" :values="collect($trend)->mapWithKeys(fn($kg,$key)=>[$display::month((string)$key)=>$kg])" :empty="__('admin.no_harvest')"/>
        <x-admin.donut-chart icon="alert" :title="__('admin.causes')" :items="$causes" :unit="__('admin.loss_reports')" :empty="__('assistance.empty')"/>
    </div>
</section>
@php($columns = [__('common.municipality'),['label'=>__('common.farmers'),'numeric'=>true],['label'=>__('common.farms'),'numeric'=>true],['label'=>__('admin.area'),'numeric'=>true],['label'=>__('admin.active_area'),'numeric'=>true],['label'=>__('admin.harvest_year'),'numeric'=>true]])
<section class="section" id="towns" tabindex="-1">
    <div><h2>{{ __('admin.by_town') }}</h2><p class="muted">{{ __('admin.town_note') }}</p></div>
    @if($rows && count($rows)<=6)
        <div class="associations programs">
            @foreach($rows as $row)<x-admin.town-card :row="$row"/>@endforeach
        </div>
    @elseif($rows)
        <x-admin.table icon="pin" :caption="__('admin.by_town')" :columns="$columns">
            @foreach($rows as $row)
                <tr>
                    <x-admin.cell header :column="$columns[0]">{{ $row['municipality']!=='' ? $row['municipality'].', '.$row['province'] : __('common.unknown') }}</x-admin.cell>
                    <x-admin.cell :column="$columns[1]">{{ number_format($row['farmers']) }}</x-admin.cell>
                    <x-admin.cell :column="$columns[2]">{{ number_format($row['farms']) }}</x-admin.cell>
                    <x-admin.cell :column="$columns[3]">{{ $display::ha($row['area']) }}</x-admin.cell>
                    <x-admin.cell :column="$columns[4]">{{ $display::ha($row['active']) }}</x-admin.cell>
                    <x-admin.cell :column="$columns[5]">{{ $display::kg($row['harvest']) }}</x-admin.cell>
                </tr>
            @endforeach
        </x-admin.table>
    @else
        <x-admin.empty :message="__('admin.none')"/>
    @endif
</section>
@php($columns = [['label'=>__('admin.farm'),'icon'=>'leaf'],['label'=>__('admin.farmer'),'icon'=>'farmers'],['label'=>__('admin.association'),'icon'=>'associations'],['label'=>__('admin.area'),'icon'=>'layers','numeric'=>true],['label'=>__('admin.status'),'icon'=>'check'],__('admin.action')])
<section class="section" id="farms" tabindex="-1">
    <h2>{{ __('common.farms') }}</h2>
    @if($farms->isEmpty())
        <x-admin.empty :message="__('admin.none')"/>
    @else
        <div class="people-table">
        <x-admin.table stacked icon="leaf" :caption="__('admin.results').' · '.number_format($farms->total()).($farms->hasPages() ? ' · '.$farms->firstItem().'–'.$farms->lastItem() : '')" :columns="$columns">
            @foreach($farms as $farm)
                <tr role="row">
                    <x-admin.cell header :column="$columns[0]">{{ $farm->name }}</x-admin.cell>
                    <x-admin.cell :column="$columns[1]"><span class="person"><span class="avatar tone-{{ $tones[$farm->user_id % 6] }}" aria-hidden="true">{{ $display::initials($farm->farmer) }}</span><span>{{ $farm->farmer }}</span></span></x-admin.cell>
                    <x-admin.cell :column="$columns[2]">{{ $farm->association ?? __('common.unknown') }}</x-admin.cell>
                    <x-admin.cell :column="$columns[3]">{{ $display::ha($farm->area_ha) }}</x-admin.cell>
                    <x-admin.cell :column="$columns[4]"><x-admin.badge group="farming" :status="$farm->status"/></x-admin.cell>
                    <x-admin.cell action :column="$columns[5]"><x-admin.button size="sm" variant="solid" icon="eye" :href="route('admin.farmers.show',$farm->user_id)" :aria-label="__('admin.view').' '.$farm->farmer">{{ __('admin.view') }}</x-admin.button></x-admin.cell>
                </tr>
            @endforeach
        </x-admin.table>
        </div>
    @endif
    {{ $farms->links('components.admin.pagination') }}
</section>
<x-admin.notice tone="info"><p>{{ __('admin.internal') }} <a href="{{ route('admin.reports.index') }}">{{ __('admin.open_reports') }}</a></p></x-admin.notice>
@endsection
