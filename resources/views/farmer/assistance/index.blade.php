@extends('layouts.farmer')
@section('content')
<h1>{{ __('assistance.programs') }}</h1>
@forelse($programs as $program)
@php($item=$applications->get($program->id))
<article>
<h2>{{ $program->name }}</h2>
<p>{{ $program->opens_on->toDateString() }} – {{ $program->closes_on->toDateString() }}</p>
<p>{{ $program->description }}</p>
<p>{{ __('assistance.eligibility') }} · {{ $program->eligibility }}</p>
@if(!$program->isOpen())
<p>{{ __('assistance.closed') }}</p>
@endif
@if($item)
<strong>#{{ $item->id }} · {{ __('assistance.'.$item->status->value) }}</strong>
<p>{{ $item->details['statement'] }} {{ $item->review_note }}</p>
@endif
@if($program->isOpen() && (!$item || $item->editable()))
<form method="post" action="{{ $item ? route('farmer.applications.update',$item) : route('farmer.applications.store',$program) }}">
@csrf
<label>{{ __('assistance.statement') }} <textarea name="statement" required>{{ $item?->details['statement'] ?? '' }}</textarea></label>
<button>{{ __('assistance.save') }}</button>
</form>
@endif
@php($action=match($item?->status->value){'draft'=>$program->isOpen()?'submit':null,'submitted'=>'withdraw','withdrawn'=>'reopen',default=>null})
@if($action)
<form method="post" action="{{ route('farmer.applications.transition',[$item,$action]) }}">
@csrf
<button>{{ __('assistance.'.$action) }}</button>
</form>
@endif
</article>
@empty
<p>{{ __('assistance.empty') }}</p>
@endforelse
<h2>{{ __('assistance.losses') }}</h2>
@foreach($reports->toBase()->prepend(null) as $item)
<article>
@if($item)
<strong>#{{ $item->id }} · {{ __('assistance.'.$item->status->value) }}</strong>
<p>{{ __('assistance.causes.'.$item->cause->value) }} · {{ $item->occurred_on->toDateString() }} · {{ __('assistance.claimed_centavos') }} {{ $item->claimed_centavos }}</p>
<p>{{ $item->review_note }}</p>
@if(!is_null($item->verified_centavos))
<p>{{ __('assistance.verified_centavos') }} {{ $item->verified_centavos }}</p>
@endif
<a href="{{ route('farmer.losses.evidence',$item) }}">{{ __('assistance.evidence') }}</a>
@endif
@if(!$item || $item->editable())
<form method="post" enctype="multipart/form-data" action="{{ route('farmer.losses.save',$item?->id) }}">
@csrf
<label>{{ __('assistance.season') }} <select name="crop_season_id" required>
@foreach($seasons as $season)
<option value="{{ $season->id }}" @selected($season->id===$item?->crop_season_id)>{{ $season->farmPlot->farm->name }} · {{ $season->farmPlot->name }} · {{ $season->variety }} #{{ $season->id }}</option>
@endforeach
</select></label>
<label>{{ __('assistance.cause') }} <select name="cause" required>
@foreach(\App\Domain\Assistance\Enums\LossCause::cases() as $cause)
<option value="{{ $cause->value }}" @selected($item?->cause===$cause)>{{ __('assistance.causes.'.$cause->value) }}</option>
@endforeach
</select></label>
<label>{{ __('assistance.occurred_on') }} <input type="date" name="occurred_on" required value="{{ $item?->occurred_on?->toDateString() }}"></label>
<label>{{ __('assistance.claimed_centavos') }} <input type="number" min="1" name="claimed_centavos" required value="{{ $item?->claimed_centavos }}"></label>
<label>{{ __('assistance.evidence') }} <input type="file" name="evidence" accept="image/jpeg,image/png,image/webp" @required(!$item)></label>
<button>{{ __('assistance.save') }}</button>
</form>
@if($item)
<form method="post" action="{{ route('farmer.losses.submit',$item) }}">
@csrf
<button>{{ __('assistance.submit') }}</button>
</form>
@endif
@endif
</article>
@endforeach
@endsection
