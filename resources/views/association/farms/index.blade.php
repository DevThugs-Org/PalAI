@extends('layouts.association')
@section('content')
<h1>{{ __('farming.review') }}</h1>
@forelse($farms as $farm)
<article><h2>{{ $farm->name }} · {{ $farm->user->name }}</h2>
<p>{{ $farm->area_ha }} ha · {{ $farm->latitude }}, {{ $farm->longitude }}</p>
@if($farm->boundary)<x-map :boundary="$farm->boundary"/>@endif
@foreach($farm->plots as $plot)
<p>{{ $plot->name }} · {{ $plot->area_ha }} ha</p>
@if($plot->boundary)<x-map :boundary="$plot->boundary"/>@endif
@endforeach
<form method="post" action="{{ route('association.farms.review',$farm) }}">@csrf
<label>{{ __('farming.reason') }}<textarea name="review_note"></textarea></label>
<button name="status" value="verified">{{ __('farming.verify') }}</button>
<button name="status" value="returned">{{ __('farming.return') }}</button>
</form></article>
@empty <p>{{ __('farming.no_review') }}</p>
@endforelse
{{ $farms->links() }}
@endsection
