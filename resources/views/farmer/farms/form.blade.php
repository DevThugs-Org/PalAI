<form action="{{ $item ? route('farmer.farms.update',$item) : route('farmer.farms.store') }}" method="post">
@csrf
@if($item) @method('PUT') @endif
<label>{{ __('farming.name') }}<input required name="name" value="{{ $item?->name }}"></label>
<label>{{ __('farming.area') }}<input required type="number" min=".0001" step=".0001" name="area_ha" value="{{ $item?->area_ha }}"></label>
<label>{{ __('farming.lat') }}<input required type="number" step="any" name="latitude" value="{{ $item?->latitude }}"></label>
<label>{{ __('farming.lng') }}<input required type="number" step="any" name="longitude" value="{{ $item?->longitude }}"></label>
<x-map :editable="true" :boundary="$item?->boundary"/>
<button>{{ __('farming.save_farm') }}</button>
</form>
