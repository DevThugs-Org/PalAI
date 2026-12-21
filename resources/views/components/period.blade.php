@props(['period'])
<p>{{$period->plan}} · {{$period->payment_reference}} · {{__('common.status.'.$period->status->value)}}</p>
<p>{{$period->starts_on->toDateString()}} – {{$period->ends_on->toDateString()}} · {{__('billing.price_centavos')}} {{$period->price_centavos}}</p>
