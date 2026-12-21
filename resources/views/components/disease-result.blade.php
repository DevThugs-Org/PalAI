@props(['assessment'])
<p>{{ __('health.'.$assessment->status->value) }}</p>
@if($advice=$assessment->advisory)
<p>{{ __('health.'.$advice->template_key) }} · {{ __('health.confidence') }} {{ number_format(100*$assessment->confidence,1) }}% · {{ $assessment->model_version }}</p>
@php($key='advisories.v'.$advice->template_version.'.'.$advice->template_key)
<p>{{ config('services.inference.advisories_reviewed') && Lang::hasForLocale($key,app()->getLocale()) ? __($key) : __('health.consult') }}</p>
@endif
<x-ai-disclaimer />
