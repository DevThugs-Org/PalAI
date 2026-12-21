@props(['counts'])
<section class="banner"><small>{{__('common.dashboard')}}</small><h1>{{auth()->user()->name}}</h1></section>
<section class="metrics">
@foreach($counts as $label=>$count)
<article><h2>{{__('common.'.$label)}}</h2><strong>{{$count}}</strong></article>
@endforeach
</section>
@if(auth()->user()->role->name==='farmer')
<a href="{{route('farmer.activities.import')}}">{{__('common.activities')}} · {{__('common.import')}}</a>
@elseif(auth()->user()->role->name==='association')
<a href="{{route('association.subscription.index')}}">{{__('common.subscription')}}</a>
@endif
