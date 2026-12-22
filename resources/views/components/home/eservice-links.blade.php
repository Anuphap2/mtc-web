@php
    $services = [
        ['สมัครเรียน','https://admission.dbtmaesod.com/', 'M2 8l10-5 10 5-10 5zM5 10v6q7 6 14 0v-6M22 8v9'],
        ['EDR','https://maesod.appedr.com/edr/login.do','M2 4h20v13H2zM8 21h8M12 17v4M7 9h10M7 12h5'],
        ['อีเมล','mailto:maesodtak03@hotmail.co.th','M2 5h20v14H2zM2 6l10 7 10-7'],
        ['V-COP','https://v-cop.go.th/','M3 4h18v16H3zM7 15v-3m5 3V8m5 7v-5'],
        ['ติดต่อวิทยาลัย','#contact','M5 3h4l2 5-3 2q2 4 6 6l2-3 5 2v4q0 2-3 2C10 20 4 14 3 6q0-3 2-3Z'],
    ];
@endphp
<nav class="shortcuts wrap-site" id="home-services" aria-label="บริการอิเล็กทรอนิกส์">
    @foreach($services as [$name,$url,$path])
        <a href="{{ $url }}" @if(str_starts_with($url,'https:')) target="_blank" rel="noopener" @endif>
            <svg width="26" height="26" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
            {{ $name }}
        </a>
    @endforeach
</nav>
