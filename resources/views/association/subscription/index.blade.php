@extends('layouts.association')
@section('content')
<h1>{{__('common.subscription')}}</h1>
<form method="post" action="{{route('association.subscription.store')}}">@csrf

<label>{{__('billing.plan')}}<input name="plan" type="text" required></label>
<label>{{__('billing.starts_on')}}<input name="starts_on" type="date" required></label>
<label>{{__('billing.ends_on')}}<input name="ends_on" type="date" required></label>
<label>{{__('billing.price_centavos')}}<input name="price_centavos" type="number" required></label>
<label>{{__('billing.payment_reference')}}<input name="payment_reference" type="text" required></label>
<button>{{__('common.save')}}</button></form>
@foreach($items as $period)
<article><x-period :period="$period"/></article>
@endforeach
{{$items->links()}}
@endsection
