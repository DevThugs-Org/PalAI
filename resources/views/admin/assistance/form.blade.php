@extends('layouts.admin')
@php($title = __($program->exists?'admin.edit_program':'admin.new_program'))
@section('title', $title)
@section('content')
@php($list = \App\Services\ListReturn::url('admin.assistance.index'))
<x-admin.page-header :title="$title" :purpose="$program->name ?? __('admin.program_form')" :links="[__('assistance.programs')=>$list]"/>
@if($hasApplications)<x-admin.notice tone="warning" class="narrow"><p>{{ __('admin.warning_program') }}</p></x-admin.notice>@endif
@if($withdrawn>0)
    <p class="narrow"><a href="{{ route('admin.applications.index',['program'=>$program->id,'status'=>'withdrawn']) }}">{{ __('assistance.withdrawn') }} ({{ $withdrawn }})</a></p>
@endif
<form method="post" data-track class="card form narrow" action="{{ route('admin.assistance.save',$program->id) }}">
    @csrf
    @if($program->exists)
        <x-admin.version :item="$program" :fields="\App\Services\EditVersion::PROGRAM" :editing="true"/>
    @endif
    <fieldset>
        <legend>{{ __('admin.program_details') }}</legend>
        <x-admin.field name="name" maxlength="255" :label="__('assistance.name')" :value="$program->name" required/>
        <x-admin.field name="description" type="textarea" maxlength="10000" :label="__('assistance.description')" :value="$program->description" required/>
    </fieldset>
    <fieldset>
        <legend>{{ __('admin.who_can_apply') }}</legend>
        <x-admin.field name="eligibility" type="textarea" maxlength="10000" :label="__('assistance.eligibility')" :value="$program->eligibility" required/>
    </fieldset>
    <fieldset>
        <legend>{{ __('admin.application_period') }}</legend>
        <div class="pair">
            @foreach(['opens_on','closes_on'] as $field)
                <x-admin.field :name="$field" type="date" :label="__('assistance.'.$field)" :value="$program->$field?->toDateString()" required/>
            @endforeach
        </div>
    </fieldset>
    <div class="actions">
        <x-admin.button variant="primary">{{ __('common.save') }}</x-admin.button>
        <x-admin.button :href="$list">{{ __('admin.back') }}</x-admin.button>
    </div>
</form>
@endsection
