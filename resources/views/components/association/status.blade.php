@props(['value', 'kind'=>'membership'])
<span class="ap-badge ap-badge-{{ $value }}">{{ $kind==='farm' ? __('farming.'.$value) : (in_array($value, ['scheduled', 'none', 'open', 'upcoming']) ? __('portal.state_'.$value) : __('common.status.'.$value)) }}</span>
