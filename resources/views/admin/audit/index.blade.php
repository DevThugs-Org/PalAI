@extends('layouts.admin')
@section('content')
<h1>{{__('common.audit')}}</h1>
<form><input aria-label="{{__('common.search')}}" name="action" value="{{request('action')}}"><button>{{__('common.search')}}</button></form>
@foreach($items as $item)
<article>{{$item->created_at}} · {{$item->actor_id}} · {{$item->action}} · {{$item->subject_type}} #{{$item->subject_id}} · {{json_encode($item->context)}}</article>
@endforeach
{{$items->links()}}
@endsection
