@extends('layouts.farmer')
@section('content')
<h1>{{ __('health.title') }} #{{ $assessment->id }}</h1>
<img width="320" src="{{ route('farmer.disease.photo',$assessment) }}" alt="{{ __('health.image') }}">
<x-disease-result :assessment="$assessment" />
@if($assessment->status->value==='failed')
<form action="{{ route('farmer.disease.retry',$assessment) }}" method="post">
@csrf
<button>{{ __('health.retry') }}</button></form>
@elseif(!$assessment->completed_at)
<a href="{{ route('farmer.disease.show',$assessment) }}">{{ __('health.refresh') }}</a>
@endif
@endsection
