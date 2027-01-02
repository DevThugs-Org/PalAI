@if(\App\Services\AssociationMap::token())
<dialog id="map-dialog" class="map-dialog" aria-labelledby="map-title">
    <header>
        <h2 id="map-title"></h2>
        <form method="dialog"><button class="round" aria-label="{{ __('admin.close') }}"><x-admin.icon name="close"/></button></form>
    </header>
    <div class="map-stage">
        <div class="map-box" data-map-canvas></div>
        <x-admin.map-styles/>
    </div>
    <div class="map-details">
        <ul class="details">
            <li><x-admin.icon name="pin" size="18"/><span><span data-map-place></span><small data-map-note></small></span></li>
            <li data-map-contact-row><x-admin.icon name="farmers" size="18"/><span><span class="sr-only">{{ __('common.contact') }}: </span><span data-map-contact></span></span></li>
            <li><x-admin.icon name="people" size="18"/><span data-map-members></span></li>
        </ul>
        <div class="actions">
            <x-admin.button href="#" icon="route" data-map-directions target="_blank" rel="noopener noreferrer">{{ __('admin.map.directions') }}</x-admin.button>
            <x-admin.button href="#" variant="solid" icon="associations" data-map-url>{{ __('admin.map.open_record') }}</x-admin.button>
        </div>
    </div>
</dialog>
@endif
