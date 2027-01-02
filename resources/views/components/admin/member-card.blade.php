@props(['member','tone'=>'green','href'=>null])
@php($user = $member->user)
<article class="association member">
    <div class="association-body">
        <header>
            <span class="avatar tone-{{ $tone }}" aria-hidden="true">{{ \App\Services\Display::initials($user->name) }}</span>
            <div>
                <h3>@if($href)<a href="{{ $href }}">{{ $user->name }}</a>@else{{ $user->name }}@endif</h3>
                <x-admin.badge group="common.status" :status="$member->status->value"/>
            </div>
        </header>
        <ul class="details">
            <li><x-admin.icon name="mail" size="18"/><span><span class="sr-only">{{ __('auth.email') }}: </span>{{ $user->email }}</span></li>
            @if($user->phone)<li><x-admin.icon name="phone" size="18"/><span><span class="sr-only">{{ __('common.phone') }}: </span>{{ \App\Services\Display::phone($user->phone) }}</span></li>@endif
            @if($href)<li><x-admin.icon name="leaf" size="18"/><span>{{ __('common.farms') }}: {{ $user->farm_count }}</span></li>@endif
        </ul>
        @if($href)
            <div class="actions"><x-admin.button size="sm" variant="solid" icon="eye" :href="$href" :aria-label="__('admin.review_case').' '.$user->name">{{ __('admin.review_case') }}</x-admin.button></div>
        @endif
    </div>
</article>
