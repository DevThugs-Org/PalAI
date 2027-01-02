@php
    $page = $application?'applications':'income-loss';
    $list = 'admin.'.$page.'.index';
    $status = $item->status->value;
    $waiting = in_array($status,['submitted','under_review']);
    $peso = [\App\Services\Display::class,'peso'];
    $queue = \App\Services\ListReturn::url($list);
    $target = ['item'=>$item]+\App\Services\ListReturn::keep($list);
    $decided = $history->last(fn($event)=>($event->context['state'] ?? null)===$status);
    $last = $status==='withdrawn' ? 'withdrawn' : ($waiting ? null : $status);
    $steps = ['submitted'=>__('assistance.submitted')];
    if ($status!=='withdrawn') $steps['under_review'] = __('assistance.under_review');
    $steps[$last ?? 'decision'] = $last ? __('assistance.'.$last) : __('admin.decision');
@endphp
<x-admin.page-header :title="__($application?'admin.application':'admin.loss').' #'.$item->id"
    :links="[__('common.assistance')=>route('admin.assistance.index'),__('common.'.$page)=>$queue]">
    <x-slot:badge><x-admin.badge :status="$status"/></x-slot:badge>
    <ol class="steps" aria-label="{{ __('admin.progress') }}">
        @foreach($steps as $key=>$text)<li @if($key===$status) aria-current="step" @endif><span>{{ $text }}</span></li>@endforeach
    </ol>
</x-admin.page-header>
<div class="split case">
    <div class="stack">
        <x-admin.card :title="__('admin.farmer')">
            <x-admin.definition :items="[__('admin.association')=>$group?->name ?? __('admin.unassigned')]">
                <div><dt>{{ __('common.name') }}</dt><dd><a href="{{ route('admin.farmers.show',$item->user_id) }}">{{ $item->user->name }}</a></dd></div>
                @unless($application)
                    @php($farm = $item->season->farmPlot->farm)
                    <div><dt>{{ __('admin.farm') }}</dt><dd>{{ $farm->name }} <x-admin.badge group="farming" :status="$farm->status->value"/></dd></div>
                @endunless
            </x-admin.definition>
        </x-admin.card>
        @if($application)
            <x-admin.card :title="$item->program->name">
                <p class="muted">{{ __('assistance.submitted') }} · {{ $item->submitted_at?->format('d M Y') ?? '—' }}</p>
                <div><h3>{{ __('assistance.statement') }}</h3><p class="prose">{{ $item->details['statement'] ?? '—' }}</p></div>
                <div><h3>{{ __('assistance.eligibility') }}</h3><p class="prose">{{ $item->program->eligibility }}</p></div>
            </x-admin.card>
        @else
            <x-admin.card :title="__('admin.loss_details')">
                <x-admin.definition :items="[
                    __('assistance.cause')=>__('assistance.causes.'.$item->cause->value),
                    __('assistance.occurred_on')=>$item->occurred_on->format('d M Y'),
                    __('admin.plot')=>$item->season->farmPlot->name,
                    __('assistance.season')=>$item->season->variety.' · '.($item->season->planted_on?->format('d M Y') ?? '—'),
                ]"/>
                <div class="file-row"><strong>{{ __('assistance.evidence') }}</strong>
                    <x-admin.button class="apart" size="sm" icon="download" :href="route('admin.income-loss.evidence',$item)">{{ __('admin.download_evidence') }}</x-admin.button></div>
            </x-admin.card>
        @endif
    </div>
    <x-admin.card class="case-decision sticky-panel" :title="__($waiting?'admin.decision':'admin.result')">
        @unless($application)
            <dl class="amounts">
                <div><dt>{{ __('admin.claimed') }}</dt><dd>{{ $peso($item->claimed_centavos) }}</dd></div>
                @unless($waiting)<div><dt>{{ __('assistance.verified') }}</dt><dd>{{ $peso($item->verified_centavos) }}</dd></div>@endunless
            </dl>
        @endunless
        @unless($waiting)
            <x-admin.definition :items="[
                __('admin.status')=>__('assistance.'.$status),
                __('admin.date')=>$decided?->created_at->format('d M Y, H:i'),
                __('admin.reviewer')=>$decided?->name,
            ]"/>
        @endunless
        @if($item->review_note!==null)
            <div><h3>{{ __($waiting?'admin.previous_note':'admin.latest_note') }} · {{ __('assistance.'.($waiting?'returned':$status)) }}</h3>
            <p class="prose">{{ $item->review_note }}</p></div>
        @endif
        @if($status==='submitted')
            <p class="muted">{{ __('admin.start_note') }}</p>
            <form method="post" action="{{ route('admin.'.$page.'.start',$target) }}">@csrf
                <x-admin.button variant="primary">{{ __('assistance.start') }}</x-admin.button>
            </form>
        @elseif($status==='under_review')
            <form method="post" data-track action="{{ route('admin.'.$page.'.decide',$target) }}">
                @csrf
                @unless($application)
                    <x-admin.field name="verified_pesos" inputmode="decimal" autocomplete="off" :label="__('admin.amount')" :hint="__('admin.peso_hint')" :also="['verified_centavos']" :data-claim-centavos="$item->claimed_centavos"/>
                    <div data-over-claim class="over-claim warning" @if($errors->has('confirm_over_claim')) data-keep @endif>
                        <label class="check" for="f-confirm_over_claim">
                            <input type="checkbox" id="f-confirm_over_claim" name="confirm_over_claim" value="1" @checked(old('confirm_over_claim')==='1') data-saved="0" @error('confirm_over_claim') aria-invalid="true" aria-describedby="over-error" @enderror>
                            {{ __('admin.over') }}
                        </label>
                        @error('confirm_over_claim')<p class="error" id="over-error">{{ $message }}</p>@enderror
                    </div>
                @endunless
                <x-admin.field name="review_note" type="textarea" maxlength="2000" :label="__('admin.note')" :hint="__('admin.visible')" required/>
                <div class="decide">
                    @foreach(($application?['approved'=>'admin.approve']:['verified'=>'farming.verify','returned'=>'farming.return'])+['rejected'=>'common.rejected'] as $decision=>$label)
                        <x-admin.button name="decision" :value="$decision" :variant="match($decision){'rejected'=>'danger','returned'=>'clear',default=>'primary'}"
                            :data-confirm="__('admin.'.($decision==='rejected'?'deny':$decision))">{{ __($label) }}</x-admin.button>
                    @endforeach
                </div>
            </form>
        @else
            <p class="muted">{{ __($status==='returned'?'admin.returned_note':'admin.finished') }}</p>
            <div><x-admin.button :href="$queue">{{ __('admin.back_queue') }}</x-admin.button></div>
        @endif
    </x-admin.card>
    <x-admin.card class="case-history" :title="__('admin.history')">
        @if($history->isEmpty())<p class="muted">{{ __('admin.no_history') }}</p>@else<x-admin.timeline :events="$history"/>@endif
    </x-admin.card>
</div>
