<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
@php
    $route = request()->route()?->getName() ?? '';
    $section = $route === 'notifications.index' ? 'notifications' : (explode('.', $route)[1] ?? 'dashboard');
    $active = in_array($section, ['applications', 'income-loss']) ? 'assistance' : $section;
    $nav = [
        [null, ['dashboard']],
        ['admin.people', ['farmers', 'associations']],
        ['admin.services', ['assistance', 'materials']],
        ['admin.analytics', ['monitoring', 'reports']],
        ['admin.administration', ['audit']],
    ];
    $label = fn($key) => __((in_array($key, ['dashboard', 'materials', 'monitoring', 'subscriptions']) ? 'admin.' : 'common.').$key);
    $reviewCounts = isset($queues) ? array_map('array_sum', $queues) : app(\App\Services\AdminOverviewService::class)->reviewCounts();
    $open = array_sum($reviewCounts);
    $user = auth()->user();
    $unread = $user->unreadNotifications()->count();
    $initials = \App\Services\Display::initials($user->name);
    $content = $__env->yieldContent('content');
@endphp
<title>@yield('title', $label($active)) · PalAI</title>
<script>document.documentElement.classList.add('js');try{if(localStorage.getItem('palai.admin.sidebarCollapsed')==='true')document.documentElement.classList.add('sidebar-collapsed')}catch{}</script>
@vite(['resources/css/admin.css','resources/js/admin.js'])
</head>
<body>
<a class="skip" href="#content">{{ __('admin.skip') }}</a>
<aside id="sidebar" class="sidebar">
    <div class="brand">
        <span class="brand-logo"><img src="/images/brand/PalAI_Logo.svg" alt="PalAI" width="100" height="38"><small class="brand-name">{{ __('admin.role') }}</small></span>
        <span class="drawer-close"><x-admin.button type="button" size="sm" icon="close" data-drawer-close>{{ __('admin.close') }}</x-admin.button></span>
    </div>
    <nav aria-label="{{ __('admin.navigation') }}">
        @foreach($nav as [$heading, $keys])
            <div class="nav-group">
                @if($heading)<p class="nav-heading"><span>{{ __($heading) }}</span></p>@endif
                @foreach($keys as $key)
                    <a class="nav-link" data-tip="{{ $label($key) }}" href="{{ route('admin.'.$key.($key==='dashboard'?'':'.index')) }}" @if($active===$key) aria-current="page" @endif>
                        <x-admin.icon :name="$key"/> <span class="nav-label">{{ $label($key) }}</span>
                        @if($key==='assistance')<x-admin.count :value="$open">{{ __('admin.open_cases') }}</x-admin.count>@endif
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>
    <div class="sidebar-foot">
        <button type="button" class="sidebar-toggle" aria-controls="sidebar" aria-expanded="true" aria-label="{{ __('admin.collapse_sidebar') }}"
                data-collapse="{{ __('admin.collapse_sidebar') }}" data-expand="{{ __('admin.expand_sidebar') }}" data-tip="{{ __('admin.expand_sidebar') }}">
            <x-admin.icon name="fold"/><span>{{ __('admin.collapse_sidebar') }}</span>
        </button>
    </div>
</aside>
<div class="nav-tip" aria-hidden="true" hidden></div>
<div id="page">
<header class="topbar">
    <span class="js-only menu-button"><x-admin.button type="button" size="sm" icon="menu" id="menu" aria-controls="sidebar" aria-expanded="false"><span class="menu-text">{{ __('admin.menu') }}</span></x-admin.button></span>
    <strong>{{ $label($active) }}</strong>
    <a class="bell" href="{{ route('notifications.index') }}" @if($active==='notifications') aria-current="page" @endif>
        <x-admin.icon name="bell"/><span class="sr-only">{{ __('common.notifications') }}</span>
        <x-admin.count :value="$unread">{{ __('admin.unread') }}</x-admin.count>
    </a>
    <details class="account">
        <summary><span class="avatar" aria-hidden="true">{{ $initials }}</span><span class="account-name">{{ $user->name }}</span></summary>
        <div class="account-panel">
            <div><strong>{{ $user->name }}</strong><p class="muted">{{ $user->email }}</p></div>
            <form method="post" action="{{ route('language') }}">@csrf
                <label for="account-locale">{{ __('assistance.locale') }}</label>
                <select id="account-locale" name="locale">
                    @foreach(['en'=>'English','fil'=>'Filipino','ceb'=>'Cebuano'] as $code=>$language)
                        <option value="{{ $code }}" @selected(app()->getLocale()===$code)>{{ $language }}</option>
                    @endforeach
                </select>
                <x-admin.button size="sm">{{ __('admin.change_language') }}</x-admin.button>
            </form>
            <form method="post" action="{{ route('logout') }}">@csrf<x-admin.button size="sm">{{ __('auth.logout') }}</x-admin.button></form>
        </div>
    </details>
</header>
<main id="content" tabindex="-1">
    @foreach(['success'=>'success','status'=>'success','error'=>'danger'] as $flash=>$tone)
        @if(session($flash))<x-admin.notice :tone="$tone" :role="$flash==='error'?'alert':'status'"><p>{{ session($flash) }}</p></x-admin.notice>@endif
    @endforeach
    @if($errors->any())<x-admin.errors :content="$content"/>@endif
    {!! $content !!}
    <footer>{{ __('admin.notice') }}</footer>
</main>
</div>
<div class="backdrop" data-backdrop hidden></div>
<x-admin.confirm-dialog/>
@stack('scripts')
</body>
</html>
