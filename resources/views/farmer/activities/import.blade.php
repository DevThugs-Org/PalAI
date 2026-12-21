@extends('layouts.farmer')
@section('content')
<h1>{{ __('farming.import') }}</h1>
<p>{{ __('farming.address') }}</p>
<template id="choices"><select required>
<option value="">{{ __('farming.select') }}</option>
@foreach($seasons as $s)
<option value="{{ $s->id }}">{{ $s->farmPlot->farm->name }} / {{ $s->farmPlot->name }} · {{ $s->variety }} · {{ $s->planted_on->toDateString() }}</option>
@endforeach
</select></template>
<form id="journal" data-messages="{{ json_encode(__('farming.messages')) }}"  action="{{ route('farmer.activities.import.store') }}" method="post">@csrf
<div></div><button disabled>{{ __('farming.import_notes') }}</button></form>
<p id="result" role="status"></p>
<button id="clear-journal" hidden>{{ __('farming.clear') }}</button>
@endsection
