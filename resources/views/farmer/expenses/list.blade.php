@foreach($season->expenses as $expense)
<p>{{ $expense->spent_on->toDateString() }} · {{ __('farming.'.$expense->category->value) }} · ₱{{ (new \App\Domain\Farming\ValueObjects\Money($expense->amount_centavos))->formatted() }} · {{ $expense->description }}</p>
@endforeach
