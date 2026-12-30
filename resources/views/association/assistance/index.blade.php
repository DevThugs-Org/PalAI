@extends('layouts.association')
@section('content')
<div class="ap-heading"><div><h1>{{ __('common.assistance') }}</h1><p>{{ __('portal.assistance_intro') }}</p></div></div>
<div class="ap-notice">{{ __('portal.assistance_note') }}</div>
<div class="ap-programs">
@forelse($programs as $program)
@php($open = $program->isOpen())
<article class="ap-panel ap-program">
<div class="ap-section-title"><x-association.status :value="$open ? 'open' : 'upcoming'"/><small>{{ trans_choice($open ? 'portal.closes_in' : 'portal.opens_in', $days = (int) today()->diffInDays($open ? $program->closes_on : $program->opens_on), ['count' => $days]) }}</small></div>
<h2>{{ $program->name }}</h2>
<p>{{ $program->description }}</p>
@if($open)@php($length = max(1, $program->opens_on->diffInDays($program->closes_on)))<div class="ap-window" role="img" aria-label="{{ trans_choice('portal.closes_in', $days, ['count' => $days]) }}"><i style="width:{{ min(100, round(($length - $days) / $length * 100)) }}%"></i></div>@endif
<dl><div><dt><x-association.icon name="members"/>{{ __('portal.eligibility') }}</dt><dd>{{ $program->eligibility }}</dd></div>
<div><dt><x-association.icon name="calendar"/>{{ __('portal.application_window') }}</dt><dd>{{ $program->opens_on->format('M d, Y') }} – {{ $program->closes_on->format('M d, Y') }}</dd></div></dl>
<div class="ap-actions"><a class="ap-button ap-button-secondary" href="{{ route('association.announcements.index', ['program' => $program->id]) }}"><x-association.icon name="announcements"/>{{ __('portal.tell_members') }}</a></div>
</article>
@empty<section class="ap-panel"><x-association.empty icon="assistance">{{ __('portal.no_programs') }}</x-association.empty></section>@endforelse
</div>
<div class="ap-pagination">{{ $programs->links() }}</div>
@endsection
