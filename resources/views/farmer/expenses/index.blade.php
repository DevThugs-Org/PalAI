@extends('layouts.farmer')
@section('content')
<h1>{{ __('farming.expenses') }}</h1>
@forelse($seasons as $season)
<article><h2>{{ $season->farmPlot->farm->name }} / {{ $season->farmPlot->name }} · {{ $season->variety }} · {{ $season->planted_on->toDateString() }}</h2>
@include('farmer.expenses.list')
<details><summary>{{ __('farming.new_record') }}</summary>
<form method="post" action="{{ route('farmer.expenses.store',$season) }}">@csrf
<label>{{ __('farming.category') }}<select name="category">@foreach(\App\Domain\Farming\Enums\ExpenseCategory::cases() as $value)<option value="{{ $value->value }}">{{ __('farming.'.$value->value) }}</option>@endforeach</select></label>
<label>{{ __('farming.amount') }}<input name="amount" type="number" min="0.01" step="0.01" required></label>
<label>{{ __('farming.spent') }}<input name="spent_on" type="date" required></label>
<label>{{ __('farming.description') }}<input name="description" type="text"></label>
<button>{{ __('farming.save') }}</button></form></details></article>
@empty
<a href="{{ route('farmer.farms.index') }}">{{ __('farming.first') }}</a>
@endforelse
{{ $seasons->links() }}
@endsection
