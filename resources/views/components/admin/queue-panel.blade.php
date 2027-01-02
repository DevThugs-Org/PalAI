@props(['page','counts'])
@php($total = array_sum($counts))
<section @class(['card','queue-panel','waiting'=>$total>0])>
    <header><h3 class="card-title"><span class="tile tone-{{ $page==='applications'?'gold':'rose' }}" aria-hidden="true"><x-admin.icon :name="$page==='applications'?'assistance':'alert'"/></span>{{ __('common.'.$page) }}</h3><strong>{{ number_format($total) }}<span class="sr-only"> {{ __('admin.open_cases') }}</span></strong></header>
    <ul>
        @foreach($counts as $status=>$count)
            <li><a href="{{ route('admin.'.$page.'.index',['status'=>$status]) }}">
                <x-admin.icon :name="$status==='submitted'?'clock':'eye'" size="18"/><span>{{ __($status==='submitted'?'admin.start':'admin.review') }}</span>
                <b @class(['zero'=>$count==0])>{{ number_format($count) }}</b><x-admin.icon name="arrow" size="16"/>
            </a></li>
        @endforeach
    </ul>
    {{ $slot }}
</section>
