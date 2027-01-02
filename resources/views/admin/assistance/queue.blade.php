@php
    $page = $application?'applications':'income-loss';
    $list = 'admin.'.$page.'.index';
    $dateLabel = __($application?'assistance.submitted':'assistance.occurred_on');
    $status = $filters['status'] ?? 'needs_action';
    $others = array_filter(array_diff_key($filters,['status'=>1]),'filled');
    $range = filled($filters['from']??null) || filled($filters['to']??null)
        ? $dateLabel.': '.($filters['from'] ?? '…').' – '.($filters['to'] ?? '…') : null;
    $columns = [
        'case'=>__('admin.case'), 'farmer'=>['label'=>__('admin.farmer'),'icon'=>'farmers'],
        'subject'=>$application ? ['label'=>__('admin.program_label'),'icon'=>'assistance'] : ['label'=>__('assistance.cause'),'icon'=>'alert'],
        'date'=>['label'=>__($application?'assistance.submitted':'admin.updated'),'icon'=>'calendar'],
        'status'=>['label'=>__('admin.status'),'icon'=>'check'], 'view'=>__('admin.action'),
    ];
    $looks = ['needs_action'=>['bell','gold'],'submitted'=>['clock','blue'],'under_review'=>['eye','violet'],'approved'=>['check','green'],
        'verified'=>['check','green'],'returned'=>['returned','teal'],'rejected'=>['rejected','red'],'withdrawn'=>['minus','slate']];
    $cards = [];
    foreach($states as $value=>$text) {
        $cards[] = ['label'=>['submitted'=>__('admin.start'),'under_review'=>__('admin.review')][$value] ?? $text,'icon'=>$looks[$value][0],'tone'=>$looks[$value][1],
            'count'=>$totals[$value] ?? 0,'href'=>route($list,$others+['status'=>$value]),'current'=>$value===$status];
    }
    $tones = ['green','blue','teal','gold','rose','violet'];
    $shown = $items->hasPages() ? ' · '.$items->firstItem().'–'.$items->lastItem() : '';
    $back = \App\Services\ListReturn::carry($filters,$items->currentPage());
@endphp
<x-admin.page-header :title="__('common.'.$page)" :purpose="__('admin.queue_purpose')" :links="[__('common.assistance')=>route('admin.assistance.index')]" :icon="$application?'file':'alert'">
    <x-slot:badge><x-admin.sample-badge/></x-slot:badge>
</x-admin.page-header>
<x-admin.assistance-tabs :current="$page"/>
<x-admin.stat-links :label="__('admin.status')" :items="$cards"/>
<x-admin.filters floating class="with-dates" :values="$filters" :keep="['status'=>$filters['status']??null]" :chips="[
    'q'=>filled($filters['q']??null) ? __('common.search').': '.$filters['q'] : null,
    'program'=>$application ? ($programs[$filters['program']??''] ?? null) : null,
    'cause'=>filled($filters['cause']??null) ? __('assistance.causes.'.$filters['cause']) : null,
    'dates'=>$range,
]">
    <div class="filter-grid">
        <x-admin.field class="wide" name="q" type="search" maxlength="100" :label="__('admin.lookup')" :placeholder="__('admin.lookup')" :value="$filters['q']??''"/>
        @if($application)
            <x-admin.field name="program" type="select" :label="__('admin.program_label')" :options="[''=>__('admin.all_programs')]+$programs" :value="$filters['program']??''"/>
        @else
            <x-admin.field name="cause" type="select" :label="__('assistance.cause')" :options="[''=>__('admin.all_causes')]+__('assistance.causes')" :value="$filters['cause']??''"/>
        @endif
        <div class="dates">
            @foreach(['from','to'] as $field)
                <x-admin.field :name="$field" type="date" :label="$dateLabel.' · '.__('admin.'.$field)" :value="$filters[$field]??''"/>
            @endforeach
        </div>
    </div>
</x-admin.filters>
@if($items->isEmpty())
    <x-admin.empty :icon="$others?'search':'check'" :title="!$others && $status==='needs_action' ? __('admin.caught_up') : null" :message="__($others?'admin.none':($status==='needs_action'?'admin.no_waiting':'admin.no_status'))">
        @if($others)<x-admin.button :href="route($list,['status'=>$status])">{{ __('admin.clear') }}</x-admin.button>@endif
    </x-admin.empty>
@else
<div class="people-table">
<x-admin.table stacked :icon="$application?'file':'alert'" :caption="__('admin.results').' · '.number_format($items->total()).$shown" :columns="$columns">
    @foreach($items as $item)
        @php
            $state = $item->status->value;
            $url = route('admin.'.$page.'.show',['item'=>$item]+$back);
            $action = __(in_array($state,['submitted','under_review'])?'admin.review_case':'admin.view');
        @endphp
        <tr role="row">
            <x-admin.cell header class="case-id" :column="$columns['case']"><a href="{{ $url }}">#{{ $item->id }}</a></x-admin.cell>
            <x-admin.cell :column="$columns['farmer']"><span class="person"><span class="avatar tone-{{ $tones[$item->user_id % 6] }}" aria-hidden="true">{{ \App\Services\Display::initials($item->user->name) }}</span><a href="{{ route('admin.farmers.show',$item->user_id) }}">{{ $item->user->name }}</a></span></x-admin.cell>
            <x-admin.cell :column="$columns['subject']">@if($application){{ $item->program->name }}@else<span class="cause"><span class="tile tone-{{ strtolower($item->cause->value) }}" aria-hidden="true"><x-admin.icon :name="strtolower($item->cause->value)" size="18"/></span>{{ __('assistance.causes.'.$item->cause->value) }}</span>@endif</x-admin.cell>
            <x-admin.cell :column="$columns['date']">
                @if($application)
                    {{ $item->submitted_at?->format('d M Y') ?? '—' }}
                    @if($item->submitted_at && $state==='submitted')
                        <small class="icon-text"><x-admin.icon name="clock" size="14"/><span>{{ trans_choice('admin.waited',(int)$item->submitted_at->copy()->startOfDay()->diffInDays(today())) }}</span></small>
                    @endif
                @else
                    {{ $item->updated_at?->format('d M Y') ?? '—' }}
                    <small>{{ $dateLabel }} · {{ $item->occurred_on->format('d M Y') }}</small>
                @endif
            </x-admin.cell>
            <x-admin.cell :column="$columns['status']"><x-admin.badge :status="$state"/></x-admin.cell>
            <x-admin.cell action :column="$columns['view']"><x-admin.button size="sm" variant="solid" icon="eye" :href="$url" :aria-label="$action.' #'.$item->id">{{ $action }}</x-admin.button></x-admin.cell>
        </tr>
    @endforeach
</x-admin.table>
</div>
@endif
{{ $items->links('components.admin.pagination') }}
