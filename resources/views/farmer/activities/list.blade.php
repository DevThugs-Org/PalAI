@foreach($season->activities as $activity)
<p>{{ $activity->performed_at }} · {{ __('farming.'.$activity->type->value) }} · {{ __('farming.'.$activity->growth_stage?->value) }} · {{ $activity->notes }}</p>
@foreach($activity->inputs as $input)
<p>{{ $input->category }} · {{ $input->name }} · {{ $input->quantity }} {{ $input->unit }}</p>
@endforeach
@endforeach
