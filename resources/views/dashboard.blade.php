<x-admin-layout title="ภาพรวม">
    @php
        $latest = \App\Models\Post::with('category:id,name')->latest('updated_at')->orderByDesc('id')
            ->limit(6)->get(['id','category_id','title','updated_at','image_path','is_featured']);
        $stats = \App\Models\Post::selectRaw('count(*) as total, sum(is_featured) as featured')->first();
    @endphp
    <section class="welcome">
        <div><h2>สวัสดี {{ auth()->user()->name }}</h2><p>จัดการข่าวและข้อมูลของวิทยาลัยเทคนิคแม่สอด</p></div>
        <a class="primary" href="{{ route('admin.posts.create') }}">＋ เขียนข่าว</a>
    </section>
    <nav class="totals" aria-label="สรุปข้อมูล">
        @foreach([
            ['ข่าวทั้งหมด',$stats->total,route('admin.posts.index')],
            ['ข่าวเด่น',$stats->featured ?? 0,route('admin.posts.index',['featured'=>1])],
            ['ประเภทข่าว',\App\Models\Category::count(),route('admin.categories.index')],
            ['เมนูเว็บไซต์',\App\Models\Menu::count(),route('admin.menus.index')]
        ] as [$label,$count,$link])
            <a href="{{ $link }}">{{ $label }}<strong>{{ number_format($count) }}</strong></a>
        @endforeach
    </nav>
    <div class="home-grid">
        <section class="desk">
            <div class="bar"><h2>ข่าวที่แก้ไขล่าสุด</h2><a href="{{ route('admin.posts.index') }}">ดูทั้งหมด ›</a></div>
            @forelse($latest as $post)
                <a class="recent" href="{{ route('admin.posts.edit',$post) }}">
                    <img alt="" loading="lazy" src="{{ $post->image_path ? asset('storage/'.$post->image_path) : asset('images/nopic.webp') }}">
                    <div>{{ $post->title }}<small>{{ $post->category?->name }} · {{ $post->updated_at?->format('d/m/Y H:i') }}</small></div>
                    <span>แก้ไข</span>
                </a>
            @empty
                <p>เริ่มลงข่าวแรกด้วยปุ่มเขียนข่าวด้านบน</p>
            @endforelse
        </section>
        <section class="desk quick">
            <h2>งานที่ทำบ่อย</h2>
            <a href="{{ route('admin.menus.create') }}">เพิ่มเมนูบนเว็บไซต์</a>
            <a href="{{ route('admin.categories.create') }}">เพิ่มประเภทข่าว</a>
            <a href="{{ route('admin.home-news.edit') }}">จัดแบนเนอร์ ข่าว และสาขาวิชา</a>
            <a href="{{ route('admin.popup.edit') }}">เปลี่ยนป๊อปอัปหน้าแรก</a>
            <a href="{{ route('admin.director.edit') }}">แก้ไขสารจากผู้อำนวยการ</a>
            <a href="{{ route('admin.users.create') }}">เพิ่มผู้ใช้งาน</a>
        </section>
    </div>
</x-admin-layout>
