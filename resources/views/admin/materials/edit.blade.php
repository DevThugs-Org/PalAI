@extends('layouts.admin')
@php
    $status = $material->status->value;
    $draft = $status === 'draft';
    $heading = $material->exists ? ($draft ? __('admin.edit_material') : $material->title) : __('admin.new_material');
    $list = \App\Services\ListReturn::url('admin.materials.index');
@endphp
@section('title',$heading)
@section('content')
<x-admin.page-header :title="$heading" :purpose="$draft ? $material->title : null" :links="[__('admin.materials')=>$list]">
    <x-slot:badge><x-admin.badge :status="$status"/></x-slot:badge>
    <ol class="steps" aria-label="{{ __('admin.progress') }}">
        @foreach(['draft','published','archived'] as $step)<li @if($step===$status) aria-current="step" @endif><span>{{ __('assistance.'.$step) }}</span></li>@endforeach
    </ol>
</x-admin.page-header>
@if($draft)
    <form method="post" data-track enctype="multipart/form-data" class="stack" action="{{ route('admin.materials.save',$material->id) }}">
        @csrf
        @if($material->exists)
            <x-admin.version :item="$material" :fields="\App\Services\EditVersion::MATERIAL" :editing="true"/>
        @endif
        <div class="split">
            <div class="card">
                <x-admin.field name="title" :label="__('assistance.title')" maxlength="255" :value="$material->title" required/>
                <x-admin.field name="body" type="textarea" rows="16" :label="__('assistance.body')" maxlength="15000" :value="$material->body" required/>
            </div>
            <div class="card">
                <x-admin.field type="select" name="locale" :label="__('assistance.locale')" :options="$languages" :value="$material->locale ?? app()->getLocale()" required/>
                <x-admin.field name="category" :label="__('assistance.category')" list="categories" maxlength="80" :value="$material->category" required/>
                <datalist id="categories">
                    @foreach($categories as $category)<option value="{{ $category }}"></option>@endforeach
                </datalist>
                @if($material->file_path)
                    <div class="section">
                        <div class="file-row">
                            <strong>PDF</strong>
                            <a href="{{ route('admin.materials.download',$material) }}">{{ __('admin.download_pdf') }}</a>
                            <label class="check">
                                <input type="checkbox" id="f-remove_attachment" name="remove_attachment" value="1" data-saved="0" @checked(old('remove_attachment')==='1') aria-describedby="remove-help">
                                {{ __('admin.remove_pdf') }}
                            </label>
                        </div>
                        <p id="remove-help" class="hint">{{ __('admin.replace_pdf') }} @error('remove_attachment')<span class="error">{{ $message }}</span>@enderror</p>
                    </div>
                @endif
                <x-admin.field name="attachment" type="file" :label="$material->file_path ? __('admin.replace_label') : 'PDF'" accept="application/pdf" :hint="__('admin.pdf_hint')"/>
            </div>
        </div>
        <div class="actions">
            <x-admin.button variant="primary">{{ __('admin.save_draft') }}</x-admin.button>
            <x-admin.button :href="$list">{{ __('admin.back') }}</x-admin.button>
        </div>
    </form>
@else
    <x-admin.card :title="__('admin.preview')" :description="$material->category.' · '.$languages[$material->locale].' · '.($material->updated_at?->format('d M Y') ?? '—')">
        <div class="prose">{{ $material->body }}</div>
        @if($material->file_path)
            <div class="file-row"><strong>PDF</strong><x-admin.button class="apart" size="sm" icon="download" :href="route('admin.materials.download',$material)">{{ __('admin.download_pdf') }}</x-admin.button></div>
        @endif
    </x-admin.card>
@endif
@if($material->exists)
    @php
        [$next,$action,$note] = match($status) {
            'draft'=>['published','admin.publish_saved','admin.saved_only'],
            'published'=>['archived','assistance.archive','admin.archive'],
            'archived'=>['draft','assistance.reopen','admin.reopen_note'],
        };
    @endphp
    <x-admin.card :title="__($draft?'admin.publishing':'admin.availability')">
        @if($draft)<p data-unsaved hidden class="error">{{ __('admin.unsaved') }}</p>@endif
        <form method="post" class="row" action="{{ route('admin.materials.transition',[$material,$next]) }}">
            @csrf
            <p class="muted">{{ __($note) }}</p>
            <div><x-admin.button :variant="$next==='archived'?'danger':'clear'" :data-confirm="$next==='archived'?__('admin.archive'):null" :data-discards="$draft?__('admin.discard'):null">{{ __($action) }}</x-admin.button></div>
        </form>
    </x-admin.card>
@endif
@endsection
