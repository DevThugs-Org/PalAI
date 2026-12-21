@extends('layouts.admin')
@section('content')
<h1>{{ __('assistance.applications') }}</h1>
@forelse($items as $item)
<article>
<h2>#{{ $item->id }} · {{ $item->user->name }} · {{ __('assistance.'.$item->status->value) }}</h2>
<p>{{ $item->program->name }} · {{ $item->details['statement'] }}</p>
<p>{{ $item->review_note }}</p>
@if($item->status->value==='submitted')
<form method="post" action="{{ route('admin.applications.start',$item) }}">
@csrf
<button>{{ __('assistance.start') }}</button>
</form>
@elseif($item->status->value==='under_review')
<form method="post" action="{{ route('admin.applications.decide',$item) }}">
@csrf
<label>{{ __('assistance.reason') }} <textarea name="review_note" required></textarea></label>
<button name="decision" value="approved">{{ __('assistance.approved') }}</button>
<button name="decision" value="rejected">{{ __('assistance.rejected') }}</button>
</form>
@endif
</article>
@empty
<p>{{ __('assistance.empty') }}</p>
@endforelse
{{ $items->links() }}
@endsection
