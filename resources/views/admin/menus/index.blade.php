<x-admin-layout title="จัดการเมนู">
    <section class="desk" x-data="{ q: '', expanded: false }">
        <div class="bar">
            <strong>{{ $menus->count() }} เมนูหลัก</strong>
            <a class="primary" href="{{ route('admin.menus.create') }}">＋ เพิ่มเมนูหลัก</a>
        </div>
        <div class="filters">
            <input type="search" x-model.debounce.150ms="q" placeholder="ค้นหาชื่อเมนูหรือลิงก์" aria-label="ค้นหาเมนู">
            <button type="button" @click="expanded = !expanded" x-text="expanded ? 'ย่อทุกกลุ่ม' : 'เปิดทุกกลุ่ม'"></button>
            <button @click="q = ''">ล้างคำค้น</button>
        </div>
        <p>เมนูหลักแสดงที่แถบด้านบนของเว็บไซต์ กด “เพิ่มตัวเลือก” ข้างชื่อเมนูที่ต้องการจัดกลุ่ม หรือ “แก้ไข” เพื่อย้ายตำแหน่ง</p>
        @foreach($menus as $menu)
            <section class="tree" x-data="{ opened: false }" x-effect="opened = expanded"
                     x-show="$el.textContent.toLowerCase().includes(q.trim().toLowerCase())">
                <article>
                    <b>{{ $loop->iteration }}</b>
                    @if($menu->children->isNotEmpty())
                        <button type="button" class="disclose" :aria-expanded="opened || !!q" @click="opened = !opened" :disabled="!!q">
                            {{ $menu->children->count() }} ตัวเลือก <span x-text="opened || q ? '▴' : '▾'"></span>
                        </button>
                    @endif
                    <div class="name">{{ $menu->name }}<small>{{ $menu->url === '#' ? 'กดเพื่อแสดงตัวเลือก' : $menu->url }}</small></div>
                    <a href="{{ route('admin.menus.create', ['parent_id'=>$menu->id]) }}">＋ เพิ่มตัวเลือก</a>
                    @include('admin.actions', ['resource'=>'menus', 'record'=>$menu, 'locked'=>$menu->children->isNotEmpty()])
                </article>
                <div x-show="opened || q" x-cloak>
                @foreach($menu->children as $child)
                    <article class="branch">
                        <b>{{ $loop->iteration }}</b>
                        <div class="name">{{ $child->name }}<small>{{ $child->url === '#' ? 'กดเพื่อแสดงตัวเลือก' : $child->url }}</small></div>
                        <a href="{{ route('admin.menus.create', ['parent_id'=>$child->id]) }}">＋ เพิ่มตัวเลือก</a>
                        @include('admin.actions', ['resource'=>'menus', 'record'=>$child, 'locked'=>$child->children->isNotEmpty()])
                    </article>
                    @foreach($child->children as $leaf)
                        <article class="branch" style="margin-left: 3rem">
                            <b>{{ $loop->iteration }}</b>
                            <div class="name">{{ $leaf->name }}<small>{{ $leaf->url === '#' ? 'กดเพื่อแสดงตัวเลือก' : $leaf->url }}</small></div>
                            @include('admin.actions', ['resource'=>'menus', 'record'=>$leaf])
                        </article>
                    @endforeach
                @endforeach
                </div>
            </section>
        @endforeach
        <p class="empty">ไม่พบเมนู ลองล้างคำค้นหรือเพิ่มเมนูหลัก</p>
    </section>
</x-admin-layout>
