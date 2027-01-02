@props(['current'])
@php($counts = app(\App\Services\AdminOverviewService::class)->reviewCounts())
<nav class="tabs" aria-label="{{ __('common.assistance') }}">
    @foreach(['assistance'=>['assistance.programs','assistance'],'applications'=>['common.applications','file'],'income-loss'=>['common.income-loss','alert']] as $tab=>[$text,$icon])
        <a href="{{ route('admin.'.$tab.'.index') }}" @if($current===$tab) aria-current="page" @endif><x-admin.icon :name="$icon" size="18"/>{{ __($text) }} <x-admin.count :value="$counts[$tab] ?? 0">{{ __('admin.open_cases') }}</x-admin.count></a>
    @endforeach
</nav>
