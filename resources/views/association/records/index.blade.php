@extends('layouts.association')
@section('content')
<h1>{{ __('farming.records') }}</h1>
@foreach($farms as $farm)
<article><h2>{{ $farm->name }} · {{ $farm->user->name }}</h2>
@foreach($farm->plots as $plot)
@foreach($plot->seasons as $season)
<h3>{{ $plot->name }} · {{ $season->variety }} · {{ $season->planted_on->toDateString() }}</h3>
@include('farmer.activities.list')
@include('farmer.expenses.list')
@include('farmer.harvests.list')
@endforeach
@endforeach
</article>
@endforeach
{{ $farms->links() }}
@endsection
