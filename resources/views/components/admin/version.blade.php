@props(['item','fields','editing'])
@php
    $version = \App\Services\EditVersion::of($item, $fields);
    $conflict = $editing && $errors->has('version');
    $name = fn($field) => Lang::has('common.'.$field) ? __('common.'.$field) : __('assistance.'.$field);
@endphp
<input type="hidden" name="version" value="{{ $editing && !$conflict && is_string(old('version')) ? old('version') : $version }}">
@if($conflict)
    <x-admin.notice tone="warning">
        <strong>{{ __('admin.stale') }}</strong>
        <dl class="compare">
            @foreach($fields as $field)
                <div>
                    @if($field==='file_path')
                        <dt>PDF</dt><dd><small>{{ __('admin.saved_now') }}</small>{{ __($item->file_path?'admin.attached':'admin.no_pdf') }}</dd>
                    @else
                        @php($typed = is_scalar(old($field)) ? old($field) : '')
                        <dt>{{ $name($field) }}</dt>
                        <dd><small>{{ __('admin.typed') }}</small>{{ $typed }}</dd>
                        <dd><small>{{ __('admin.saved_now') }}</small>{{ in_array($field,['opens_on','closes_on']) ? substr((string)$item->getRawOriginal($field),0,10) : $item->getRawOriginal($field) }}</dd>
                    @endif
                </div>
            @endforeach
        </dl>
    </x-admin.notice>
@endif
