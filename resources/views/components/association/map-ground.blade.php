@props(['map'])
<defs><pattern id="ap-paddy" width="32" height="32" patternUnits="userSpaceOnUse"><path d="M32 0H0v32" fill="none" stroke="#d5dfc9" stroke-width="1"/></pattern></defs>
<rect width="{{ $map['width'] }}" height="{{ $map['height'] }}" fill="#eaf0e0"/><rect width="{{ $map['width'] }}" height="{{ $map['height'] }}" fill="url(#ap-paddy)"/>
<g class="ap-map-furniture" aria-hidden="true"><path d="M{{ $map['width'] - 24 }} 34V14m-5 6 5-6 5 6"/><text x="{{ $map['width'] - 24 }}" y="47" text-anchor="middle">N</text>
<path d="M14 {{ $map['height'] - 19 }}v5h{{ $map['bar'] }}v-5"/><text x="{{ 20 + $map['bar'] }}" y="{{ $map['height'] - 12 }}">{{ $map['distance'] }}</text></g>
