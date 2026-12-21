@extends('layouts.admin')
@section('content')
<h1>{{ __('assistance.materials') }}</h1>
@foreach($materials->getCollection()->toBase()->prepend(null) as $item)
<article>
@if($item)
<h2>{{ $item->title }} · {{ __('assistance.'.$item->status->value) }}</h2>
<p>{{ $item->body }}</p>
@php([$next,$action]=match($item->status->value){'draft'=>['published','publish'],'published'=>['archived','archive'],'archived'=>['draft','reopen']})
<form method="post" action="{{ route('admin.materials.transition',[$item,$next]) }}">
@csrf
<button>{{ __('assistance.'.$action) }}</button>
</form>
@endif
@if(!$item || $item->status->value==='draft')
<form method="post" enctype="multipart/form-data" action="{{ route('admin.materials.save',$item?->id) }}">
@csrf
<label>{{ __('assistance.title') }} <input required name="title" type="text" value="{{ $item?->title }}"></label>
<label>{{ __('assistance.category') }} <input required name="category" type="text" value="{{ $item?->category }}"></label>
<label>{{ __('assistance.locale') }} <select name="locale">@foreach(['en','ceb','fil'] as $locale)<option @selected($item?->locale===$locale)>{{ $locale }}</option>@endforeach</select></label>
<label>{{ __('assistance.body') }} <textarea required name="body">{{ $item?->body }}</textarea></label>
<label>PDF <input name="attachment" type="file" accept="application/pdf"></label>
<button>{{ __('assistance.save') }}</button>
</form>
@endif
</article>
@endforeach
{{ $materials->links() }}
@endsection
