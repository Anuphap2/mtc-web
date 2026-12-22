<x-admin-layout title="จัดการข่าวสาร">
    <section class="desk" x-data="{ selected: [] }">
        <div class="bar">
            <strong>พบ {{ $posts->total() }} ข่าว</strong>
            <a class="primary" href="{{ route('admin.posts.create') }}">＋ เขียนข่าว</a>
        </div>
        <form class="filters" method="get">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="ค้นหาหัวข้อข่าว" aria-label="หัวข้อข่าว">
            <select name="category" aria-label="ประเภทข่าว">
                <option value="">ทุกประเภท</option>
                @foreach($categories as $id => $name)
                    <option value="{{ $id }}" @selected(request('category') == $id)>{{ $name }}</option>
                @endforeach
            </select>
            <select name="featured" aria-label="การแสดงผล">
                <option value="">ข่าวทั้งหมด</option>
                <option value="1" @selected(request('featured') === '1')>ข่าวเด่น</option>
                <option value="0" @selected(request('featured') === '0')>ข่าวทั่วไป</option>
            </select>
            <button>ค้นหา</button>
            <a href="{{ route('admin.posts.index') }}">ล้างตัวกรอง</a>
        </form>
        @if($posts->count())
            <form id="bulk" method="POST" class="bar" action="{{ route('admin.posts.bulkDestroy') }}"
                  @submit="if (!confirm('ลบข่าวที่เลือก ' + selected.length + ' รายการถาวรหรือไม่?')) $event.preventDefault()">
                @csrf
                @method('DELETE')
                <label><input type="checkbox" :checked="selected.length === {{ $posts->count() }}"
                    @change="selected = $event.target.checked ? @js($posts->pluck('id')->map(fn($id) => (string) $id)) : []"> เลือกทั้งหน้านี้</label>
                <button class="danger" x-cloak x-show="selected.length" :disabled="!selected.length">ลบที่เลือก (<span x-text="selected.length"></span>)</button>
            </form>
        @endif
        @forelse($posts as $post)
            <article>
                <input type="checkbox" name="ids[]" form="bulk" value="{{ $post->id }}" x-model="selected" aria-label="เลือก {{ $post->title }}">
                @if($post->image_path)
                    <img loading="lazy" src="{{ asset('storage/'.$post->image_path) }}" width="76" height="54" alt="">
                @endif
                <div class="name">
                    <a href="{{ route('admin.posts.edit', $post) }}">{{ $post->title }}</a>
                    <small>
                        @if($post->is_featured)<mark>★ ข่าวเด่น</mark> @endif
                        {{ $categories[$post->category_id] ?? 'ไม่มีประเภท' }} · {{ $post->created_at?->format('d/m/Y H:i') }}
                    </small>
                </div>
                @include('admin.actions', ['resource'=>'posts', 'record'=>$post])
            </article>
        @empty
            <p>ไม่พบข่าว ลองเปลี่ยนคำค้นหาหรือล้างตัวกรอง</p>
        @endforelse
        {{ $posts->links() }}
    </section>
</x-admin-layout>
