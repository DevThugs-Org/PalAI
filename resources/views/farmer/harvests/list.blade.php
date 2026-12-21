@foreach($season->harvests as $harvest)
<p>{{ $harvest->harvested_on->toDateString() }} · {{ $harvest->quantity_kg }} kg · ₱{{ (new \App\Domain\Farming\ValueObjects\Money($harvest->price_per_kg_centavos))->formatted() }} / kg</p>
@endforeach
