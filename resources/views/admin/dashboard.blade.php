@extends('layouts.admin')
@section('title', __('admin.dashboard'))
@section('content')
<x-admin.page-header :title="__('admin.dashboard')" :purpose="__('admin.as_of',['date'=>$today->format('d M Y')])" :links="[]">
    <x-slot:action>
        <x-admin.button icon="plus" :href="route('admin.assistance.create')">{{ __('admin.new_program') }}</x-admin.button>
        <x-admin.button icon="plus" :href="route('admin.materials.create')">{{ __('admin.new_material') }}</x-admin.button>
        <x-admin.button icon="reports" :href="route('admin.reports.index')">{{ __('admin.open_reports') }}</x-admin.button>
    </x-slot:action>
</x-admin.page-header>

@php
    $waiting = collect($queues)->flatten()->sum();
@endphp
<section class="section">
    <h2>{{ __('admin.attention') }}</h2>
    @if($waiting)
        <div class="queues">
            @foreach($queues as $page=>$counts)
                <x-admin.queue-panel :page="$page" :counts="$counts">
                    @if($page==='applications' && $oldest)
                        <div class="oldest">
                            <p><strong>{{ __('admin.oldest') }}</strong><br><span class="muted">#{{ $oldest->id }} · {{ trans_choice('admin.waited', (int)$oldest->submitted_at->copy()->startOfDay()->diffInDays($today)) }}</span></p>
                            <x-admin.button size="sm" variant="solid" :href="route('admin.applications.show',$oldest->id)" :aria-label="__('admin.review_case').' #'.$oldest->id">{{ __('admin.review_case') }}</x-admin.button>
                        </div>
                    @endif
                </x-admin.queue-panel>
            @endforeach
        </div>
    @else
        <div class="caught-up">
            <span class="tile" aria-hidden="true"><x-admin.icon name="check"/></span>
            <p><strong>{{ __('admin.caught_up') }}</strong> {{ __('admin.no_waiting') }}</p>
            <p class="actions">
                @foreach($queues as $page=>$counts)<a href="{{ route('admin.'.$page.'.index') }}">{{ __('common.'.$page) }}</a>@endforeach
            </p>
        </div>
    @endif
</section>

<section class="section">
    <h2>{{ __('admin.glance') }}</h2>
    <div class="metrics three">
        <x-admin.metric icon="farmers" tone="green" :label="__('common.farmers')" :value="number_format($farmers)" :note="__('admin.members',['count'=>number_format($members)])" :href="route('admin.farmers.index')" />
        <x-admin.metric icon="associations" tone="blue" :label="__('common.associations')" :value="number_format($associations)" :href="route('admin.associations.index')" />
        <x-admin.metric icon="monitoring" tone="teal" :label="__('admin.area')" :value="\App\Services\Display::ha($current['area'])" :note="__('admin.verified_area',['area'=>number_format($current['verified'],2)])" :href="route('admin.monitoring.index')">
            @if($current['area']>0)<span class="meter" aria-hidden="true"><i style="width:{{ round(min(100, 100*$current['verified']/$current['area']),1) }}%"></i></span>@endif
        </x-admin.metric>
        <x-admin.metric icon="leaf" tone="lime" :label="__('admin.active_area')" :value="\App\Services\Display::ha($current['active'])" :href="route('admin.monitoring.index')" />
        <x-admin.metric icon="assistance" tone="gold" :label="__('admin.programs')" :value="number_format($programs)" :href="route('admin.assistance.index',['state'=>'open'])" />
        <x-admin.metric icon="materials" tone="violet" :label="__('admin.published')" :value="number_format($materials)" :href="route('admin.materials.index',['status'=>'published'])" />
    </div>
</section>

@php
    // The enum's fixed order keeps neighboring ring colors distinct for color-blind readers.
    $causes = array_map(fn($cause) => ['label'=>__('assistance.causes.'.$cause->value),'value'=>$losses[$cause->value] ?? 0,'icon'=>strtolower($cause->value),'tone'=>strtolower($cause->value)], \App\Domain\Assistance\Enums\LossCause::cases());
    $most = $largest[0]->total ?? 0;
@endphp
<div class="split level">
    <x-admin.bar-chart variant="columns" unit="kg" icon="reports" highlight :title="__('admin.harvest')" :stats="\App\Services\Display::harvestStats($harvest)"
        :values="collect($harvest)->mapWithKeys(fn($kg,$key)=>[\App\Services\Display::month($key)=>$kg])" :empty="__('admin.no_harvest')" />
    <x-admin.donut-chart icon="alert" :title="__('admin.losses')" :items="$causes" :unit="__('admin.loss_reports')" :empty="__('admin.no_loss')" />
</div>

<div class="split level">
    <x-admin.card icon="audit" :title="__('admin.decisions')">
        <ul class="list">
            @forelse($decisions as $decision)
                @php
                    $application = $decision->action === 'ApplicationReviewed';
                    $state = $decision->context['state'];
                    [$icon,$tone] = match($state) { 'rejected'=>['rejected','red'], 'returned'=>['returned','gold'], default=>['check','green'] };
                @endphp
                <li class="decision">
                    <span class="tile tone-{{ $tone }}" aria-hidden="true"><x-admin.icon :name="$icon"/></span>
                    <div>
                        <a href="{{ route($application?'admin.applications.show':'admin.income-loss.show',$decision->subject_id) }}">{{ __($application?'admin.application':'admin.loss') }} #{{ $decision->subject_id }}</a>
                        @if($decision->detail)<small>{{ $decision->detail }}</small>@endif
                    </div>
                    <x-admin.badge :status="$state" />
                    <time datetime="{{ $decision->created_at->toDateString() }}">{{ $decision->created_at->format('d M Y') }}</time>
                </li>
            @empty
                <li class="muted">{{ __('admin.no_decisions') }}</li>
            @endforelse
        </ul>
    </x-admin.card>
    <x-admin.card icon="people" :title="__('admin.largest')">
        @if($most)
            <ol class="ranks">
                @foreach($largest as $group)
                    <li>
                        <a href="{{ route('admin.farmers.index',['association'=>$group->id,'status'=>'active']) }}">{{ $group->name }}</a>
                        <b>{{ number_format($group->total) }}<span class="sr-only"> {{ __('admin.active_members') }}</span></b>
                        <span class="rank-bar" aria-hidden="true"><i style="width:{{ round(100*$group->total/$most,1) }}%"></i></span>
                    </li>
                @endforeach
            </ol>
            <a class="icon-text more" href="{{ route('admin.associations.index') }}">{{ __('admin.all_associations') }}<x-admin.icon name="arrow" size="16"/></a>
        @else
            <p class="muted">{{ __('admin.no_members') }}</p>
        @endif
    </x-admin.card>
</div>
@endsection
