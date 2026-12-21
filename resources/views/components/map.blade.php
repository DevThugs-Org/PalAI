@props(['boundary'=>null,'editable'=>false])
<div data-map>
@if($boundary)<p>{{ __('farming.mapped') }} · {{ number_format(app(\App\Services\GeoService::class)->area($boundary), 4) }} ha</p>@endif
@if($editable)
<label>{{ __('farming.boundary') }}
<textarea rows="2" name="boundary">{{ $boundary ? json_encode($boundary) : '' }}</textarea></label>
<p>{{ __('farming.grid') }}</p>
<button type="button" data-reset>{{ __('farming.reset') }}</button>
@else
<input type="hidden" value="{{ json_encode($boundary) }}">
@endif
<svg viewBox="0 0 400 300" width="400" style="max-width:100%;background:#ebf3e8" aria-label="{{ __('farming.map') }}" ></svg>
</div>
