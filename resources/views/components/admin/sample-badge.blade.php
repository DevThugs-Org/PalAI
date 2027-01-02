@if(\App\Services\SampleData::present())<span {{ $attributes->class('badge info sample') }}>{{ __('admin.sample') }}</span>@endif
