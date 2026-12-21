@props(['rows'])
<h1>{{__('common.reports')}}</h1>
<a href="{{route(auth()->user()->role->name.'.reports.export')}}">{{__('common.export')}}</a>
@forelse($rows as $row)
<article>@foreach($row as $key=>$value)<p>{{__('common.'.$key)}} · {{$value}}</p>@endforeach</article>
@empty<p>0</p>@endforelse
