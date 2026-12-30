@props(['name'])
<span class="ap-avatar" aria-hidden="true">{{ collect(explode(' ', trim(preg_replace('/\[[^\]]*\]/', '', $name))))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}</span>
