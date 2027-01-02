@extends('layouts.admin')
@section('title', $farmer->name)
@section('content')
@php
    $display = \App\Services\Display::class;
    $current = $active ?? $memberships->first();
@endphp
<x-admin.page-header :title="$farmer->name" :links="[__('common.farmers')=>\App\Services\ListReturn::url('admin.farmers.index')]"
    :purpose="$active ? $active->association->name.', '.$active->association->municipality : __('admin.unassigned')">
    @if($current)
        <x-slot:badge><x-admin.badge group="common.status" :status="$current->status->value"/></x-slot:badge>
    @endif
</x-admin.page-header>
<div class="metrics three">
    <x-admin.metric icon="monitoring" :label="__('common.farms')" :value="number_format($farms->total())"/>
    <x-admin.metric icon="leaf" :label="__('common.seasons')" :value="number_format($activeSeasons)"/>
    <x-admin.metric icon="assistance" :label="__('admin.open_cases_label')" :value="number_format($openCases)" :note="__('admin.open_cases_note')"/>
</div>
<div class="split">
    <div class="stack">
        @php($columns = [__('common.name'),__('admin.status'),['label'=>__('admin.area'),'numeric'=>true],['label'=>__('admin.plots'),'numeric'=>true]])
        @if($farms->isEmpty())
            <x-admin.card :title="__('common.farms')"><p class="muted">{{ __('admin.no_farms') }}</p></x-admin.card>
        @else
            <x-admin.table :caption="__('common.farms').' ('.$farms->total().')'" :columns="$columns">
                @foreach($farms as $farm)
                    <tr><x-admin.cell header :column="$columns[0]">{{ $farm->name }}</x-admin.cell>
                        <x-admin.cell :column="$columns[1]"><x-admin.badge group="farming" :status="$farm->status->value"/></x-admin.cell>
                        <x-admin.cell :column="$columns[2]">{{ $display::ha($farm->area_ha) }}</x-admin.cell>
                        <x-admin.cell :column="$columns[3]">{{ $farm->plots_count }}</x-admin.cell></tr>
                @endforeach
            </x-admin.table>
            {{ $farms->links('components.admin.pagination') }}
        @endif
        @php($columns = [__('farming.variety'),__('farming.plant_date'),__('admin.status'),['label'=>__('common.quantity_kg'),'numeric'=>true],['label'=>__('common.expenses'),'numeric'=>true]])
        @if($seasons->isEmpty())
            <x-admin.card :title="__('admin.recent')"><p class="muted">{{ __('admin.no_seasons') }}</p></x-admin.card>
        @else
            <x-admin.table :caption="__('admin.recent')" :columns="$columns">
                @foreach($seasons as $season)
                    <tr><x-admin.cell header :column="$columns[0]">{{ $season->variety }}</x-admin.cell>
                        <x-admin.cell class="nowrap" :column="$columns[1]">{{ $season->planted_on?->format('d M Y') ?? '—' }}</x-admin.cell>
                        <x-admin.cell :column="$columns[2]"><x-admin.badge group="farming" :status="$season->status->value"/></x-admin.cell>
                        <x-admin.cell :column="$columns[3]">{{ $display::kg($season->harvests_sum_quantity_kg) }}</x-admin.cell>
                        <x-admin.cell :column="$columns[4]">{{ $display::peso((int)$season->expenses_sum_amount_centavos) }}</x-admin.cell></tr>
                @endforeach
            </x-admin.table>
        @endif
        <div class="split even">
            @foreach(['applications'=>$applications,'income-loss'=>$losses] as $page=>$cases)
                <x-admin.card :title="__('common.'.$page)">
                    <ul class="list">
                        @forelse($cases as $case)
                            <li class="row">
                                <a href="{{ route('admin.'.$page.'.show',$case) }}">#{{ $case->id }} · {{ $page==='applications' ? $case->program->name : __('assistance.causes.'.$case->cause->value) }}</a>
                                <x-admin.badge :status="$case->status->value"/>
                            </li>
                        @empty
                            <li class="muted">{{ __('assistance.empty') }}</li>
                        @endforelse
                    </ul>
                    @if($cases->count()===10)<p class="hint">{{ __('admin.latest_ten') }}</p>@endif
                </x-admin.card>
            @endforeach
        </div>
    </div>
    <div class="stack">
        <x-admin.card :title="__('common.contact')">
            <x-admin.definition class="single" :items="[__('common.phone')=>$farmer->phone,__('auth.email')=>$farmer->email]"/>
            <details @if($errors->hasAny(['name','phone','version'])) open @endif>
                <summary>{{ __('admin.edit_contact') }}</summary>
                <form method="post" data-track action="{{ route('admin.farmers.update',$farmer) }}">
                    @csrf
                    <x-admin.version :item="$farmer" :editing="true" :fields="\App\Services\EditVersion::FARMER"/>
                    <x-admin.field name="name" maxlength="150" :label="__('common.name')" :value="$farmer->name" required/>
                    <x-admin.field name="phone" maxlength="32" :label="__('common.phone')" :value="$farmer->phone" type="tel"/>
                    <div><x-admin.button variant="primary">{{ __('common.save') }}</x-admin.button></div>
                </form>
            </details>
        </x-admin.card>
        <x-admin.card :title="__('admin.membership')">
            <div class="list">
            @forelse($memberships as $member)
                @php($status = $member->status->value)
                <div class="section">
                    <div class="row">
                        <a href="{{ route('admin.associations.show',$member->association) }}">{{ $member->association->name }}</a>
                        <x-admin.badge group="common.status" :status="$status"/>
                    </div>
                    @if(in_array($status,['left','rejected']))
                        <p class="hint">{{ __($status==='left'?'admin.left':'admin.again') }}</p>
                    @else
                        <div class="actions">
                        @foreach(match($status){'pending'=>['active','rejected'],'active'=>['suspended'],'suspended'=>['active']} as $next)
                            @if($next==='active' && $active)
                                <p class="hint">{{ __('admin.other') }}</p>
                            @else
                                <form class="inline" method="post" action="{{ route('admin.members.update',$member) }}">
                                    @csrf
                                    <x-admin.button size="sm" name="status" :value="$next" :variant="$next==='active'?'primary':'danger'"
                                        :data-confirm="$next==='active' ? null : __('admin.'.$next,['name'=>$member->association->name])">{{ __($status==='suspended'?'admin.reinstate':'common.'.$next) }}</x-admin.button>
                                </form>
                            @endif
                        @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <p class="muted">{{ __('admin.unassigned') }}</p>
            @endforelse
            </div>
        </x-admin.card>
    </div>
</div>
@endsection
