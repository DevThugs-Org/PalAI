@extends('layouts.admin')
@section('content')
<h1>{{ __('assistance.losses') }}</h1>
@forelse($items as $item)
<article>
<h2>#{{ $item->id }} · {{ $item->user->name }} · {{ __('assistance.'.$item->status->value) }}</h2>
<p>{{ $item->season->farmPlot->farm->name }} · {{ $item->season->variety }} · {{ __('assistance.causes.'.$item->cause->value) }} · {{ $item->occurred_on->toDateString() }}</p>
<p>{{ __('assistance.claimed_centavos') }} {{ $item->claimed_centavos }}</p>
<a href="{{ route('admin.income-loss.evidence',$item) }}">{{ __('assistance.evidence') }}</a>
@if(!is_null($item->verified_centavos))
<p>{{ __('assistance.verified_centavos') }} {{ $item->verified_centavos }}</p>
@endif
<p>{{ $item->review_note }}</p>
@if($item->status->value==='submitted')
<form method="post" action="{{ route('admin.income-loss.start',$item) }}">
@csrf
<button>{{ __('assistance.start') }}</button>
</form>
@elseif($item->status->value==='under_review')
<form method="post" action="{{ route('admin.income-loss.decide',$item) }}">
@csrf
<label>{{ __('assistance.reason') }} <textarea name="review_note" required></textarea></label>
<label>{{ __('assistance.verified_centavos') }} <input type="number" name="verified_centavos" min="0"></label>
<button name="decision" value="verified">{{ __('assistance.verified') }}</button>
<button name="decision" value="returned">{{ __('assistance.returned') }}</button>
<button name="decision" value="rejected">{{ __('assistance.rejected') }}</button>
</form>
@endif
</article>
@empty
<p>{{ __('assistance.empty') }}</p>
@endforelse
{{ $items->links() }}
@endsection
