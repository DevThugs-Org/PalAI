@extends('layouts.admin')
@section('content')
<h1>{{ __('assistance.programs') }}</h1>
@foreach($programs->getCollection()->toBase()->prepend(null) as $item)
<article>
<form method="post" enctype="multipart/form-data" action="{{ route('admin.assistance.save',$item?->id) }}">
@csrf
<label>{{ __('assistance.name') }} <input required name="name" type="text" value="{{ $item?->name }}"></label>
<label>{{ __('assistance.description') }} <textarea required name="description">{{ $item?->description }}</textarea></label>
<label>{{ __('assistance.eligibility') }} <textarea required name="eligibility">{{ $item?->eligibility }}</textarea></label>
<label>{{ __('assistance.opens_on') }} <input required name="opens_on" type="date" value="{{ $item?->opens_on?->toDateString() }}"></label>
<label>{{ __('assistance.closes_on') }} <input required name="closes_on" type="date" value="{{ $item?->closes_on?->toDateString() }}"></label>
<button>{{ __('assistance.save') }}</button>
</form>
</article>
@endforeach
{{ $programs->links() }}
@endsection
