@props(['name','type'=>'text','autocomplete','value'=>'','new'=>false])
@php
    $password=$type==='password';
    $icons=['text'=>'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21a8 7 0 0 1 16 0','email'=>'M2 5h20v14H2zM2 5l10 8L22 5','password'=>'M5 10h14v11H5zM8 10V7a4 4 0 0 1 8 0v3M12 14v3','tel'=>'M6 2h12v20H6zM11 18h2'];
@endphp
<div class="field">
    <label for="{{$name}}">{{__(in_array($name,['phone','name'])?'common.'.$name:'auth.'.$name)}} @if($name==='phone')<small>({{__('auth.optional')}})</small>@endif</label>
    <div class="control">
        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="{{$icons[$type]}}"/></svg>
        <input id="{{$name}}" name="{{$name}}" type="{{$type}}" autocomplete="{{$autocomplete}}" aria-invalid="{{$errors->has($name)?'true':'false'}}" aria-describedby="{{$name}}-help"
        @required($name!=='phone')
        @if(!$password) value="{{is_string(old($name,$value))?old($name,$value):''}}" @endif
        @if($type==='email') autocapitalize="none" maxlength="255" @endif
        @if($new) minlength="15" @endif>
        @if($password)
            <button type="button" hidden aria-controls="{{$name}}" aria-label="{{__('auth.show')}}" data-show="{{__('auth.show')}}" data-hide="{{__('auth.hide')}}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12Q12-3 22 12Q12 27 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
        @endif
    </div>
    <div id="{{$name}}-help">
    @if($password)<small hidden class="caps">{{__('auth.caps')}}</small>@endif
    @if($new && $name==='password')
        <small>{{__('auth.requirements')}}</small>
        <meter hidden min="0" max="20" low="15" high="20" optimum="20" aria-label="{{__('auth.requirements')}}"></meter>
        <small data-valid="{{__('auth.valid')}}" data-long="{{__('auth.long')}}" aria-live="polite"></small>
    @elseif($new)
        <small data-match="{{__('auth.match')}}" data-mismatch="{{__('auth.mismatch')}}" aria-live="polite"></small>
    @endif
    @error($name)<small class="error">{{$message}}</small>@enderror
    </div>
</div>
