@php
    $editing = $menu->exists;
    $parent = (string) old('parent_id', $menu->parent_id ?? request('parent_id'));
    $value = old('url', $menu->url ?? '');
    $pages = ['/' => 'หน้าหลัก', '/posts' => 'ข่าวทั้งหมด'];
    foreach ($categories as $id => $name) {
        $pages["/category/$id"] = "ประเภทข่าว · $name";
    }
    $kind = isset($pages[$value]) ? 'page' : ($value === '#' ? 'group' : ($value === '' ? 'page' : 'link'));
    if ($selectedTitle !== null) {
        $kind = 'post';
    }
    $initial = [
        'name' => old('name', $menu->name ?? ''),
        'custom' => $editing || filled(old('name')),
        'suggestion' => '',
        'parent' => $parent,
        'position' => old('position', $editing ? 'keep' : 'last'),
        'kind' => old('kind', $kind),
        'link' => $kind === 'link' ? $value : '',
        'page' => $kind === 'page' ? $value : '',
        'post' => $kind === 'post' ? $value : '',
        'postLabel' => Str::limit($selectedTitle ?? '', 36, '…'),
        'phone' => false,
        'expanded' => false,
        'nested' => $parentMenus->whereNotNull('parent_id')->pluck('id')->map(fn ($id) => (string) $id)->values(),
    ];
@endphp
<x-admin-layout :title="$editing ? 'แก้ไขเมนู' : 'เพิ่มเมนู'">
    <form class="desk menu-editor" method="post" x-data="@js($initial)"
          x-effect="
            suggestion = kind === 'post' ? postLabel :
                (kind === 'page' && page ? $refs.pages.selectedOptions[0]?.dataset.label || '' : '');
            if (!custom) name = suggestion;
          "
          action="{{ $editing ? route('admin.menus.update', $menu) : route('admin.menus.store') }}">
        @csrf
        @if($editing)
            @method('PUT')
        @endif
        @foreach($errors->all() as $error)
            <p role="alert" class="danger">{{ $error }}</p>
        @endforeach
        <fieldset>
            <legend>กดเมนูนี้แล้วเปิดอะไร?</legend>
            <div class="menu-kinds">
                @foreach(['page'=>'หน้าในเว็บ', 'post'=>'ข่าวหนึ่งเรื่อง', 'link'=>'ลิงก์อื่น', 'group'=>'กดแล้วแสดงหลายตัวเลือก'] as $key=>$label)
                    <label @if($key === 'group') x-show="!nested.includes(parent) || kind === 'group'" @endif><input type="radio" name="kind" x-model="kind" value="{{ $key }}"> {{ $label }}</label>
                @endforeach
            </div>
            <select x-ref="pages" aria-label="เลือกหน้าในเว็บไซต์" x-show="kind === 'page'" x-model="page" name="url" :disabled="kind !== 'page'" required>
                <option value="">เลือกหน้าหรือประเภทข่าว</option>
                @foreach($pages as $path=>$label)
                    <option value="{{ $path }}" data-label="{{ Str::after($label, 'ประเภทข่าว · ') }}">{{ $label }}</option>
                @endforeach
            </select>
            <div x-show="kind === 'post'" x-cloak data-post-picker="{{ route('admin.menus.post-options', [], false) }}">
                <input type="search" aria-label="ค้นหาข่าว" maxlength="255" placeholder="ค้นหาจากหัวข้อข่าว" @keydown.enter.prevent>
                <select name="url" aria-label="เลือกข่าว" x-model="post" disabled :disabled="kind !== 'post'" required
                        @change="postLabel = $el.selectedOptions[0]?.dataset.label || ''">
                    <option value="">เลือกข่าวที่ต้องการเปิด</option>
                    @if($selectedTitle !== null)
                        <option value="{{ $value }}" data-label="{{ $initial['postLabel'] }}">{{ $selectedTitle }}</option>
                    @endif
                </select>
                <div class="bar">
                    <button type="button" data-previous hidden>‹ ก่อนหน้า</button>
                    <small role="status"></small>
                    <button type="button" data-next hidden>ถัดไป ›</button>
                    <button type="button" data-retry hidden>ลองใหม่</button>
                </div>
            </div>
            <div x-show="kind === 'link'" x-cloak>
                <input name="url" aria-label="ลิงก์ปลายทาง" x-model="link" :disabled="kind !== 'link'" required maxlength="255" placeholder="https://...">
                <p>คัดลอกที่อยู่จากเบราว์เซอร์มาวาง เช่น https://www.maesod.ac.th/</p>
            </div>
            <input type="hidden" name="url" value="#" :disabled="kind !== 'group'">
            <p x-show="kind === 'group'" x-cloak>เช่น กด “บริการ” แล้วเห็น “ระบบอีเมล” และ “ขอเอกสาร” ให้ตั้งชื่อปุ่มใหญ่ก่อน แล้วเพิ่มตัวเลือกทีละรายการ</p>
        </fieldset>
        <fieldset x-show="kind === 'group' || kind === 'link' || suggestion || custom" x-cloak>
            <legend><label for="menu-name">ข้อความบนปุ่มเมนู</label></legend>
            <input id="menu-name" name="name" x-model="name" @input="custom = true" maxlength="255" required
                   :disabled="!custom && !suggestion && (kind === 'page' || kind === 'post')"
                   :placeholder="kind === 'group' ? 'เช่น บริการนักเรียน' : 'เช่น สมัครเรียน'">
            <p x-show="suggestion">เติมชื่อให้แล้ว แก้ให้สั้นลงได้โดยไม่เปลี่ยนชื่อหน้าเดิม
                <button type="button" style="color:#076452;text-decoration:underline" x-show="custom && name !== suggestion"
                        @click="custom = false; name = suggestion">ใช้ชื่อที่แนะนำ</button>
            </p>
            <p x-show="!suggestion" x-text="kind === 'group' ? 'ใช้ชื่อที่ครอบคลุมตัวเลือกข้างใน เช่น บริการนักเรียน' : 'ใช้คำสั้น ๆ ที่บอกว่ากดแล้วไปไหน เช่น สมัครเรียน หรือ ติดต่อเรา'"></p>
        </fieldset>
        <fieldset>
            <legend>วางเมนูไว้ตรงไหน?</legend>
            <div class="menu-place">
                <label>แสดงที่
                    <select name="parent_id" x-model="parent" x-ref="parentList" @change="position = 'last'">
                        <option value="">แถบด้านบน (เมนูหลัก)</option>
                        @foreach($parentMenus as $item)
                            <option value="{{ $item->id }}" @if($item->parent_id) :disabled="kind === 'group'" @endif>{{ $item->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>ตำแหน่งในกลุ่ม
                    <select name="position" x-model="position">
                        @if($editing)
                            <option value="keep" :disabled="parent !== @js((string) $menu->parent_id)">คงตำแหน่งเดิม</option>
                        @endif
                        <option value="last">ไว้ท้ายสุด</option>
                        <option value="first">ไว้แรกสุด</option>
                        @foreach($positions as $item)
                            @if($item->id !== $menu->id)
                                <option value="{{ $item->id }}" x-show="parent === '{{ $item->parent_id }}'"
                                        :disabled="parent !== '{{ $item->parent_id }}'">ต่อจาก {{ $item->name }}</option>
                            @endif
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="menu-preview">
                <small>ตัวอย่างตำแหน่ง</small>
                แถบด้านบน ›
                <span x-show="parent" x-text="parent ? $refs.parentList.selectedOptions[0]?.textContent + ' › ' : ''"></span>
                <strong x-text="name.trim() || 'ชื่อเมนูใหม่'"></strong>
            </div>
        </fieldset>
        <section class="menu-live" :class="{ expanded }" @keydown.escape.window="expanded = false" aria-label="ตัวอย่างเมนู">
            <div class="bar">
                <strong>ตัวอย่างบนเว็บไซต์</strong>
                <div>
                    <button type="button" :aria-pressed="String(!phone)" @click="phone = false">คอมพิวเตอร์</button>
                    <button type="button" :aria-pressed="String(phone)" @click="phone = true">มือถือ</button>
                    <button type="button" @click="expanded = !expanded" x-text="expanded ? 'ย่อกลับ' : 'ขยายตัวอย่าง'"></button>
                </div>
            </div>
            <div class="menu-stage" x-init="phone = innerWidth < 700; new ResizeObserver(() => sizeMenuPreview($refs.preview, phone)).observe($el)">
                <iframe x-ref="preview" title="ทดลองเปิดเมนูเว็บไซต์"
                        :src="'{{ route('admin.menus.preview', [], false) }}?editing={{ $menu->id }}&parent=' + parent + '&position=' + position + '&group=' + Number(kind === 'group')"
                        @load="sizeMenuPreview($el, phone); $el.contentWindow.showDraft?.(name)"
                        x-effect="const label = name; sizeMenuPreview($el, phone); $el.contentWindow.showDraft?.(label)"></iframe>
            </div>
            <p>สีเหลืองแสดงปุ่มที่กำลังแก้ ลองกดเปิดเมนูได้โดยไม่เปลี่ยนหน้า</p>
        </section>
        <div class="bar">
            <a href="{{ route('admin.menus.index') }}">ยกเลิก</a>
            <button class="primary">@if($editing) บันทึกการเปลี่ยนแปลง @else <span x-text="kind === 'group' ? 'บันทึกแล้วเพิ่มตัวเลือกแรก' : 'เพิ่มเมนู'"></span> @endif</button>
        </div>
    </form>
    @push('scripts')
        <script>
            function sizeMenuPreview(frame, phone) {
                const stage = frame.parentElement;
                const width = phone ? 390 : 1480;
                const scale = Math.min(1, stage.clientWidth / width);
                const height = stage.closest('.expanded') ? Math.max(200, innerHeight - 190) : (phone ? 380 : 220);
                stage.style.height = height + 'px';
                frame.style.width = width + 'px';
                frame.style.height = Math.ceil(height / scale) + 'px';
                frame.style.transform = 'scale(' + scale + ')';
            }
        </script>
    @endpush
</x-admin-layout>
