@props(['departments','expanded'=>false])
@php
    // Keys follow the existing icon choices saved for each department.
    $symbols = [
        'M3 4h18v13H3zM8 21h8M12 17v4M6 13l4-4 3 2 5-5',
        'M5 2h14v20H5zM8 6h8M8 11h1m3 0h1m3 0h1M8 15h1m3 0h1m3 0h1M8 19h1m3 0h5',
        'M3 9h6l11-5v16L9 15H3zM8 15l2 6H6l-2-6M9 9v6',
        'M2 5h12v12H8m-4 0H2V5m12 4h5l3 5v3h-2m-4 0h-2M8 18a2 2 0 1 1-4 0 2 2 0 1 1 4 0M20 18a2 2 0 1 1-4 0 2 2 0 1 1 4 0',
        'M2 19h20M4 16a8 8 0 0 1 16 0zM12 8V5m-2 0h4',
        'M3 10l3-6h12l3 6v8H3zM3 10h18M6 14h2m8 0h2M5 18v3m14-3v3',
        'M14 2L4 14h7l-1 8 10-12h-7z',
        'M12 2l9 5v10l-9 5-9-5V7zM16 12a4 4 0 1 1-8 0 4 4 0 1 1 8 0',
        'M3 19v-6a9 9 0 0 1 18 0v6zM12 15l5-6M6 13h1m5-6v1',
        'M4 8h12v3l5-2v10l-5-2v2H8l-4-4zM7 5h6m-3 0v3M1 10v5',
        'M5 5h14v14H5zM9 9h6v6H9zM9 2v3m6-3v3M9 19v3m6-3v3M2 9h3m-3 6h3m14-6h3m-3 6h3',
        'M2 12h5l3-9 4 18 3-9h5',
        'M2 21h20M4 21V9l8-6 8 6v12m-11 0V11h6v10',
        'M8 3a4 4 0 0 0 8 0l6 4-3 5-2-1v10H7V11l-2 1-3-5z',
    ];
@endphp
@if(count($departments))
<section id="home-courses" class="course-band">
    <div class="wrap-site">
        <div class="section-head">
            <h2>สาขาวิชา</h2>
            @if(count($departments) > 4 && !$expanded)
                <button type="button" data-expand aria-controls="course-list" aria-expanded="false">ดูทั้งหมด {{ count($departments) }} สาขา</button>
            @endif
        </div>
        <ul id="course-list" class="courses {{ $expanded ? 'expanded' : '' }}">
            @foreach($departments as $i => $dept)
                @php
                    $coverSrc = $dept['imageData'] ?? (!empty($dept['image']) ? asset('storage/'.$dept['image']) : null);
                    $pdfUrl = !empty($dept['pdf']) ? asset('storage/'.$dept['pdf']) : null;
                    $hasUrl = !empty($dept['url']);
                    $primaryHref = $hasUrl ? $dept['url'] : $pdfUrl;
                    $showPdfBadge = ($hasUrl && ($pdfUrl || !empty($dept['hasPdfPreview']))) || (!$hasUrl && ($pdfUrl || !empty($dept['hasPdfPreview'])));
                @endphp
                <li data-course id="course-{{ $i }}" tabindex="-1" class="{{ $coverSrc ? 'has-cover' : '' }}">
                    <span class="course-art{{ $coverSrc ? ' course-cover' : '' }}">
                        @if($coverSrc)
                            <img src="{{ $coverSrc }}" alt="" loading="lazy" decoding="async">
                        @else
                            <svg aria-hidden="true" width="70" height="70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.1" stroke-linecap="round" stroke-linejoin="round">
                                <path d="{{ $symbols[$dept['icon']] ?? $symbols[0] }}"/>
                            </svg>
                        @endif
                    </span>
                    <h3>
                        @if($primaryHref)
                            <a href="{{ $primaryHref }}" target="_blank" rel="noopener">{{ $dept['name'] }}</a>
                        @else
                            {{ $dept['name'] }}
                        @endif
                    </h3>
                    @if(!empty($dept['description']))<p>{{ $dept['description'] }}</p>@endif
                    @if($showPdfBadge)
                        <div class="course-meta">
                            @if($hasUrl && $pdfUrl)
                                <a class="course-pdf-link" href="{{ $pdfUrl }}" target="_blank" rel="noopener">
                                    <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M10 13H8"/><path d="M16 17H8"/><path d="M16 13h-2"/>
                                    </svg>
                                    <span>PDF</span>
                                </a>
                            @else
                                <span class="course-pdf-link">
                                    <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M10 13H8"/><path d="M16 17H8"/><path d="M16 13h-2"/>
                                    </svg>
                                    <span>PDF</span>
                                </span>
                            @endif
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endif
