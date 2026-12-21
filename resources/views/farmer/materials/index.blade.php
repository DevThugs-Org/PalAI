@extends('layouts.farmer')
@section('content')
<h1>{{ __('assistance.materials') }}</h1>
@forelse($materials as $item)
<article lang="{{ $item->locale }}">
<small>{{ $item->category }} · {{ $item->locale }}</small>
<h2>{{ $item->title }}</h2>
<p style="white-space:pre-wrap">{{ $item->body }}</p>
@if($item->file_path)
<a href="{{ route('farmer.materials.download',$item) }}">PDF</a>
@endif
</article>
@empty
<p>{{ __('assistance.empty') }}</p>
@endforelse
{{ $materials->links() }}
@endsection
