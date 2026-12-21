@extends('layouts.farmer')
@section('content')
<h1>{{ __('farming.activities') }}</h1>
<a href="{{ route('farmer.activities.import') }}">{{ __('farming.journal') }}</a>@forelse($seasons as $season)
<article><h2>{{ $season->farmPlot->farm->name }} / {{ $season->farmPlot->name }} · {{ $season->variety }} · {{ $season->planted_on->toDateString() }}</h2>
@include('farmer.activities.list')
<details><summary>{{ __('farming.new_record') }}</summary>
<form method="post" action="{{ route('farmer.activities.store',$season) }}">@csrf
<label>{{ __('farming.type') }}<select name="type">@foreach(\App\Domain\Farming\Enums\ActivityType::cases() as $value)<option value="{{ $value->value }}">{{ __('farming.'.$value->value) }}</option>@endforeach</select></label>
<label>{{ __('farming.stage') }}<select name="growth_stage">@foreach(\App\Domain\Farming\Enums\GrowthStage::cases() as $value)<option value="{{ $value->value }}">{{ __('farming.'.$value->value) }}</option>@endforeach</select></label>
<label>{{ __('farming.performed') }}<input name="performed_at" type="datetime-local" required></label>
<label>{{ __('farming.notes') }}<input name="notes" type="text" required></label>
<label>{{ __('farming.input_name') }}<input name="input[name]" type="text"></label>
<label>{{ __('farming.input_category') }}<input name="input[category]" type="text"></label>
<label>{{ __('farming.input_quantity') }}<input name="input[quantity]" type="number" min="0.0001" step="0.0001"></label>
<label>{{ __('farming.input_unit') }}<input name="input[unit]" type="text"></label>
<button>{{ __('farming.save') }}</button></form></details></article>
@empty
<a href="{{ route('farmer.farms.index') }}">{{ __('farming.first') }}</a>
@endforelse
{{ $seasons->links() }}
@endsection
