@extends('layouts.admin')
@section('content')
@php
    $display = \App\Services\Display::class;
    $columns = [__('admin.association'),__('billing.payment_reference'),__('admin.plan_period'),['label'=>__('admin.amount_label'),'numeric'=>true],__('admin.status'),__('admin.action')];
    $filtered = filled(request('association'));
    $name = $filtered ? ($payments->first()?->association->name ?? __('admin.association').' #'.(int)request('association')) : null;
@endphp
<x-admin.page-header :title="__('admin.subscriptions')" :purpose="__('admin.payments')" />
@if($filtered)
    <div class="chips"><span class="muted">{{ __('admin.showing') }}</span>
        <a class="chip" href="{{ route('admin.subscriptions.index') }}"><span class="sr-only">{{ __('admin.remove_filter') }}</span>{{ $name }}<x-admin.icon name="close" size="16"/></a>
        <a href="{{ route('admin.subscriptions.index') }}">{{ __('admin.clear') }}</a></div>
@endif
@if($payments->isEmpty())
    <x-admin.empty icon="subscriptions" :message="__('admin.empty')">
        @if($filtered)<x-admin.button :href="route('admin.subscriptions.index')">{{ __('admin.clear') }}</x-admin.button>@endif
    </x-admin.empty>
@else
<x-admin.table :caption="__('admin.results').' · '.$payments->total()" :columns="$columns">
    @foreach($payments as $period)
        @php
            $pending = $period->status->value === 'pending';
            $ended = $period->ends_on->lt(today());
            $summary = $period->association->name.' · '.$display::peso($period->price_centavos).' · '.$period->payment_reference;
        @endphp
        <tr>
            <x-admin.cell header :column="$columns[0]"><a href="{{ route('admin.associations.show',$period->association_id) }}">{{ $period->association->name }}</a></x-admin.cell>
            <x-admin.cell :column="$columns[1]">{{ $period->payment_reference }}</x-admin.cell>
            <x-admin.cell class="nowrap" :column="$columns[2]">{{ $period->plan }}<small>{{ $period->starts_on->format('d M Y') }} – {{ $period->ends_on->format('d M Y') }}</small></x-admin.cell>
            <x-admin.cell :column="$columns[3]">{{ $display::peso($period->price_centavos) }}</x-admin.cell>
            <x-admin.cell :class="$pending && $ended ? 'wide-cell' : ''" :column="$columns[4]"><x-admin.badge :status="$period->status->value" group="common.status"/>@if($pending && $ended)<small>{{ __('admin.ended') }}</small>@endif</x-admin.cell>
            <x-admin.cell :column="$columns[5]">
                <div class="actions">
                    @if($pending && !$ended)
                        <form method="post" action="{{ route('admin.associations.confirm',$period) }}">@csrf
                            <x-admin.button size="sm" variant="primary" :aria-label="__('billing.confirm').' · '.$period->payment_reference" :data-confirm="__('admin.confirm_payment').PHP_EOL.$summary">{{ __('billing.confirm') }}</x-admin.button>
                        </form>
                    @endif
                    <form method="post" action="{{ route('admin.associations.cancel',$period) }}">@csrf
                        <x-admin.button size="sm" variant="danger" :aria-label="__('admin.cancel').' · '.$period->payment_reference" :data-confirm="__('admin.cancel_note').PHP_EOL.$summary">{{ __('admin.cancel') }}</x-admin.button>
                    </form>
                </div>
            </x-admin.cell>
        </tr>
    @endforeach
</x-admin.table>
@endif
{{ $payments->links('components.admin.pagination') }}
@endsection
