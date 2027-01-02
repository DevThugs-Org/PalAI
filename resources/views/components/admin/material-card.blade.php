@props(['material','language','url'])
@php
    $draft = $material->status->value==='draft';
    $action = __($draft?'admin.edit':'admin.view');
    // The name decides the color, so a category always looks the same.
    $tone = ['green','blue','teal','gold','rose','violet'][crc32(mb_strtolower($material->category)) % 6];
@endphp
<article class="association material">
    <div class="cover tone-{{ $tone }}"><x-admin.icon name="materials" size="44"/><x-admin.badge :status="$material->status->value"/></div>
    <div class="association-body">
        <h2><a href="{{ $url }}">{{ $material->title }}</a></h2>
        <ul class="details">
            <li><x-admin.icon name="tag" size="18"/><span><span class="sr-only">{{ __('assistance.category') }}: </span>{{ $material->category }}</span></li>
            <li><x-admin.icon name="globe" size="18"/><span><span class="sr-only">{{ __('assistance.locale') }}: </span>{{ $language }}</span></li>
            <li><x-admin.icon name="file" size="18"/><span>{{ __($material->file_path?'admin.attached':'admin.no_pdf') }}</span></li>
            <li><x-admin.icon name="calendar" size="18"/><span>{{ __('admin.updated') }}: {{ $material->updated_at?->format('d M Y') ?? '—' }}</span></li>
        </ul>
        <div class="actions">
            <x-admin.button size="sm" variant="solid" :icon="$draft?'edit':'eye'" :href="$url" :aria-label="$action.' '.$material->title">{{ $action }}</x-admin.button>
            @if($material->file_path)<x-admin.button size="sm" icon="download" :href="route('admin.materials.download',$material)" :aria-label="__('admin.download_pdf').' · '.$material->title">{{ __('admin.download_pdf') }}</x-admin.button>@endif
        </div>
    </div>
</article>
