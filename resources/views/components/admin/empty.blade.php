@props(['message','title'=>null,'icon'=>'search'])
<div class="card empty">
    <x-admin.icon :name="$icon" size="24"/>
    <h2>{{ $title ?? __($icon==='search'?'admin.no_matches':'admin.nothing') }}</h2>
    <p>{{ $message }}</p>
    {{ $slot }}
</div>
