<x-admin-layout title="จัดการประเภทข่าว">
    <section class="desk">
        <div class="bar">
            <strong>พบ {{ $categories->total() }} ประเภท</strong>
            <a class="primary" href="{{ route('admin.categories.create') }}">＋ เพิ่มประเภทข่าว</a>
        </div>
        <form class="filters">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="ค้นหาชื่อประเภทข่าว" aria-label="ชื่อประเภทข่าว">
            <button>ค้นหา</button>
            <a href="{{ route('admin.categories.index') }}">ล้างคำค้น</a>
        </form>
        @forelse($categories as $category)
            <article>
                <div class="name">
                    <a href="{{ route('admin.categories.edit', $category) }}">{{ $category->name }}</a>
                </div>
                <a href="{{ route('admin.posts.index', ['category'=>$category->id]) }}">{{ $category->posts_count }} ข่าว ›</a>
                @include('admin.actions', ['resource'=>'categories', 'record'=>$category, 'locked'=>$category->posts_count])
            </article>
        @empty
            <p>ไม่พบประเภทข่าว ลองเปลี่ยนคำค้นหรือเพิ่มประเภทใหม่</p>
        @endforelse
        <p>หากต้องการลบประเภทที่มีข่าว ให้ย้ายข่าวไปประเภทอื่นก่อน</p>
        {{ $categories->links() }}
    </section>
</x-admin-layout>
