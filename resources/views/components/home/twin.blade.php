<section id="digital-twin">
<div class="eyebrow">Digital Twin · {{__('home.concept')}}</div>
<h2>{{__('home.twin')}}</h2>
<div class="split">
<div>
<div class="map">
<x-home.picture name="field"/>
<svg viewBox="0 0 320 200" aria-hidden="true">
<path data-lot="0" d="M20 50 156 20 184 150 50 180Z"/>
<path data-lot="1" d="M166 19 268 32 304 144 195 148Z"/>
<text x="95" y="105">A</text><text x="224" y="92">B</text><text x="290" y="24">↑ N</text>
</svg>
</div>
<p>{{__('home.assume')}}</p>
</div>
<div>
<div class="choices" hidden>
@foreach(__('home.plots') as $i=>$plot)<button data-plot="{{$i}}">{{$plot}} · {{$i?'0.5':'1'}} ha</button>@endforeach
</div>
<div class="choices" hidden>
@foreach(__('home.cases') as $i=>$value)<button data-case="{{$i}}">{{$value}}</button>@endforeach
</div>
<noscript>{{__('home.plots.0')}} · 1 ha · {{__('home.cases.0')}}</noscript>
<dl aria-live="polite" aria-atomic="true">
@foreach(['4,000 kg','₱80,000','₱45,000','₱35,000'] as $i=>$value)
<div><dt>{{__('home.stats.'.$i)}}</dt><dd>{{$value}}</dd></div>
@endforeach
</dl>
</div>
</div>
</section>
