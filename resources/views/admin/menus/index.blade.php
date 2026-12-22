<x-admin-layout title="จัดการเมนู">
    <section class="desk" x-data="{ q: '' }">
        <div class="bar">
            <strong>{{ $menus->count() }} เมนูหลัก</strong>
            <a class="primary" href="{{ route('admin.menus.create') }}">＋ เพิ่มเมนูหลัก</a>
        </div>
        <div class="filters">
            <input type="search" x-model.debounce.150ms="q" placeholder="ค้นหาชื่อเมนูหรือ URL" aria-label="ค้นหาเมนู">
            <button @click="q = ''">ล้างคำค้น</button>
        </div>
        <p>เรียงตามเลขลำดับจากน้อยไปมาก เลือกแก้ไขเพื่อเปลี่ยนลำดับหรือย้ายเมนูย่อย</p>
        @foreach($menus as $menu)
            <section class="tree"
                     x-show="$el.textContent.toLowerCase().includes(q.trim().toLowerCase())">
                <article>
                    <b>{{ $menu->order }}</b>
                    <div class="name">{{ $menu->name }}<small>{{ $menu->url }}</small></div>
                    <a href="{{ route('admin.menus.create', ['parent_id'=>$menu->id]) }}">＋ เพิ่มเมนูย่อย</a>
                    @include('admin.actions', ['resource'=>'menus', 'record'=>$menu, 'locked'=>$menu->children->isNotEmpty()])
                </article>
                @foreach($menu->children as $child)
                    <article class="branch">
                        <b>{{ $child->order }}</b>
                        <div class="name">{{ $child->name }}<small>{{ $child->url }}</small></div>
                        <a href="{{ route('admin.menus.create', ['parent_id'=>$child->id]) }}">＋ เพิ่มเมนูย่อย</a>
                        @include('admin.actions', ['resource'=>'menus', 'record'=>$child, 'locked'=>$child->children->isNotEmpty()])
                    </article>
                    @foreach($child->children as $leaf)
                        <article class="branch" style="margin-left: 3rem">
                            <b>{{ $leaf->order }}</b>
                            <div class="name">{{ $leaf->name }}<small>{{ $leaf->url }}</small></div>
                            @include('admin.actions', ['resource'=>'menus', 'record'=>$leaf])
                        </article>
                    @endforeach
                @endforeach
            </section>
        @endforeach
        <p class="empty">ไม่พบเมนู ลองล้างคำค้นหรือเพิ่มเมนูหลัก</p>
    </section>
</x-admin-layout>
