@php($heading = $categories[$categoryId] ?? 'ข่าวสารทั้งหมด')
<x-public-layout :heading="$heading.' | วิทยาลัยเทคนิคแม่สอด'">
    <section class="wrap-site archive">
        <nav class="crumb"><a href="{{ route('home') }}">หน้าแรก</a> / <a href="{{ route('posts.index') }}">ข่าวสาร</a></nav>
        <h1>{{ $heading }}</h1>
        <form class="archive-filter" action="{{ route('posts.index') }}">
            <label>ค้นหาข่าวและเอกสาร<input type="search" name="q" maxlength="100" placeholder="ชื่อข่าวหรือข้อความ" value="{{ $term }}"></label>
            <label>ประเภทข่าว<select name="category">
                <option value="">ทุกประเภท</option>
                @foreach($categories as $id => $name)<option value="{{ $id }}" @selected($categoryId == $id)>{{ $name }}</option>@endforeach
            </select></label>
            <label>เดือน<select name="month">
                <option value="">ทุกเดือน</option>
                @foreach(range(1,12) as $m)<option value="{{ $m }}" @selected($month == $m)>{{ now()->startOfYear()->month($m)->locale('th')->translatedFormat('F') }}</option>@endforeach
            </select></label>
            <label>ปีที่เผยแพร่<select name="year">
                <option value="">ทุกปี</option>
                @foreach($years as $y)<option value="{{ $y }}" @selected($year == $y)>{{ $y+543 }}</option>@endforeach
            </select></label>
            <button class="site-button">ค้นหา</button>
        </form>
        <div class="section-head"><span>พบ {{ number_format($posts->total()) }} รายการ</span><a href="{{ route('posts.index') }}">ล้างตัวกรอง</a></div>
        <div class="story-grid">
            @forelse($posts as $post)
                @include('components.post-card', ['story' => $post, 'priority' => $loop->first])
            @empty
                <p>ไม่พบข่าว ลองเปลี่ยนคำค้นหรือเลือกช่วงเวลาอื่น</p>
            @endforelse
        </div>
        @if($posts->hasPages())
            <nav class="page-buttons" aria-label="หน้าข่าว">
                @if($posts->previousPageUrl())<a href="{{ $posts->previousPageUrl() }}">‹ ก่อนหน้า</a>@endif
                <span>หน้า {{ $posts->currentPage() }} จาก {{ $posts->lastPage() }}</span>
                @if($posts->nextPageUrl())<a href="{{ $posts->nextPageUrl() }}">ถัดไป ›</a>@endif
            </nav>
        @endif
    </section>
</x-public-layout>
