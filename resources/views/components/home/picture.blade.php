@props(['name','priority'=>false])
<picture>
<source type="image/avif" srcset="/images/home/{{$name}}-540.avif 540w, /images/home/{{$name}}-1250.avif 1250w" sizes="(max-width: 900px) 100vw, 620px">
<img src="/images/home/{{$name}}-1250.webp" srcset="/images/home/{{$name}}-540.webp 540w, /images/home/{{$name}}-1250.webp 1250w" sizes="(max-width: 900px) 100vw, 620px" alt="" @if($priority) fetchpriority="high" @else loading="lazy" @endif>
</picture>
