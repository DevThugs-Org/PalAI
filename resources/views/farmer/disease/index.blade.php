@extends('layouts.farmer')
@section('content')
<h1>{{ __('health.title') }}</h1>
<x-ai-disclaimer />
@if($seasons->isNotEmpty())
<form method="post" enctype="multipart/form-data" action="{{ route('farmer.disease.store') }}">
@csrf
<label>{{ __('health.season') }} <select name="crop_season_id">
@foreach($seasons as $season)
<option value="{{ $season->id }}">{{ $season->farmPlot->farm->name }} / {{ $season->farmPlot->name }} / {{ $season->variety }} {{ $season->planted_on?->toDateString() }}</option>
@endforeach
</select></label>
<label>{{ __('health.image') }} <input name="image" type="file" required accept="image/jpeg,image/png,image/webp"></label>
@error('image')<p>{{ $message }}</p>@enderror
<button>{{ __('health.submit') }}</button>
</form>
@else
<p>{{ __('health.empty') }}</p>
@endif
@foreach($assessments as $assessment)
<p><a href="{{ route('farmer.disease.show',$assessment) }}">#{{ $assessment->id }} · {{ __('health.'.$assessment->status->value) }} · {{ $assessment->created_at }}</a></p>
@endforeach
{{ $assessments->links() }}
@endsection
