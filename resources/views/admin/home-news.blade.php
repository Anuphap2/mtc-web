@php
    $rows = function ($key) use ($settings) {
        $value = old($key, $settings[$key]);
        if ($key === 'externalLinks' && empty($value) && !empty($settings[$key])) {
            $value = $settings[$key];
        }
        return array_values($value);
    };
    $initial = [
        'tab' => 'order', 'sectionOrder' => old('sectionOrder', $settings['sectionOrder']),
        'hiddenSections' => old('hiddenSections', $settings['hiddenSections']),
        'hero' => old('hero', $settings['hero']), 'heroPanel' => old('heroPanel', $settings['heroPanel']),
        'heroPanelMove' => old('heroPanelMove', $settings['heroPanelMove']), 'picks' => $picks,
        'sections' => $rows('sections'), 'departments' => $rows('departments'), 'externalLinks' => $rows('externalLinks'),
        'externalLinksEnabled' => old('externalLinksEnabled', $settings['externalLinksEnabled']), 'seq' => 0,
    ];
@endphp
<x-admin-layout title="จัดหน้าแรก">
    <div class="home-studio">
    <form method="post" enctype="multipart/form-data" class="desk entry homepage-editor" action="{{ route('admin.home-news.update') }}"
          x-data="@js($initial)" x-init="[...departments,...sections,...externalLinks].forEach(row => row.key = ++seq);
              ['sections','departments','externalLinks','externalLinksEnabled','picks','hero','heroPanel','heroPanelMove','sectionOrder','hiddenSections'].forEach(key => $watch(key, () => $dispatch('draft')));
              $nextTick(() => $dispatch('draft'))"
          @invalid.capture="tab = $event.target.closest('fieldset')?.id || tab" x-cloak>
        @csrf
        @method('PUT')
        <nav class="studio-tabs" aria-label="ส่วนที่ต้องการแก้ไข">
            @foreach(['order' => 'ลำดับหน้าแรก', 'banner' => 'ภาพต้อนรับ', 'news' => 'ข่าวหน้าแรก', 'courses' => 'สาขาวิชา', 'orgs' => 'หน่วยงานที่เกี่ยวข้อง'] as $id => $text)
                <button type="button" data-tab="{{ $id }}" @click="tab='{{ $id }}'" :aria-pressed="tab==='{{ $id }}'">{{ $text }}</button>
            @endforeach
        </nav>
        <fieldset id="order" x-show="tab==='order'">
            <h2>จัดลำดับส่วนต่าง ๆ บนหน้าแรก</h2>
            <small>เลื่อนรายการขึ้นหรือลงเพื่อเปลี่ยนตำแหน่ง กดยกเลิกการแสดงเพื่อซ่อนส่วนนั้นจากหน้าเว็บ</small>
            <template x-for="(part,i) in sectionOrder" :key="part">
                <div class="home-row order-row">
                    <input type="hidden" name="sectionOrder[]" :value="part">
                    <span class="order-name" x-text="({shortcuts:'บริการด่วน',news:'ข่าวสารและประกาศ',courses:'สาขาวิชา',director:'สารจากผู้อำนวยการ',social:'กิจกรรม Facebook',film:'วิดีโอแนะนำวิทยาลัย',lessons:'บทเรียนจากครู'})[part]"></span>
                    <label class="tick order-toggle">
                        <input type="checkbox" name="hiddenSections[]" :value="part" x-model="hiddenSections">
                        ซ่อนจากหน้าแรก
                    </label>
                    <div class="row-tools">
                        <button type="button" aria-label="เลื่อนส่วนขึ้น" title="เลื่อนขึ้น" :disabled="i===0" @click="sectionOrder.splice(i-1,0,sectionOrder.splice(i,1)[0])">↑</button>
                        <button type="button" aria-label="เลื่อนส่วนลง" title="เลื่อนลง" :disabled="i===sectionOrder.length-1" @click="sectionOrder.splice(i+1,0,sectionOrder.splice(i,1)[0])">↓</button>
                    </div>
                </div>
            </template>
        </fieldset>
        <fieldset id="banner" x-show="tab==='banner'">
        <h2>ภาพแรกที่ผู้เข้าชมจะเห็น</h2>
        <small>ใช้รูปปกข่าวเป็นพื้นหลัง โดยไม่แสดงวันที่หรือหัวข้อข่าว หากเลือกหลายรูป ผู้ชมกดลูกศรเพื่อเปลี่ยนภาพได้</small>
        <label>ชื่อที่แสดงใต้คำว่า “ยินดีต้อนรับสู่”
            <input name="welcome" maxlength="80" value="{{ old('welcome', $settings['welcome']) }}" placeholder="เว้นว่างเพื่อแสดงเฉพาะภาพ">
        </label>
        <div class="home-fields">
            <label>ช่องเด่นด้านขวาบนภาพต้อนรับ
                <select name="heroPanel" x-model="heroPanel">
                    <option value="none">ไม่แสดงช่องเด่น</option>
                    <option value="director">สารจากผู้อำนวยการ</option>
                    <option value="news">ข่าวหน้าแรก</option>
                    <option value="courses">สาขาวิชา</option>
                    <option value="shortcuts">บริการด่วน</option>
                    <option value="social">กิจกรรม Facebook</option>
                    <option value="film">วิดีโอแนะนำวิทยาลัย</option>
                    <option value="lessons">บทเรียนจากครู</option>
                </select>
            </label>
            <label class="tick" x-show="heroPanel!=='none'">
                <input type="checkbox" name="heroPanelMove" value="1" x-model="heroPanelMove">
                ซ่อนส่วนนี้จากตำแหน่งเดิมด้านล่าง
            </label>
        </div>
        <div class="home-fields">
            <label>ใช้ภาพจาก
                <select name="hero" x-model="hero">
                    <option value="featured">ข่าวเด่นที่มีรูป</option>
                    <option value="latest">ข่าวล่าสุดที่มีรูป</option>
                    <option value="manual">เลือกรูปจากข่าวเอง</option>
                    <option value="off">ซ่อนภาพต้อนรับ</option>
                </select>
            </label>
            <label x-show="hero==='latest'||hero==='featured'">จำนวนภาพ
                <select name="limit">
                    @for($i=1;$i<=10;$i++)
                        <option @selected(old('limit',$settings['limit']) == $i)>{{ $i }}</option>
                    @endfor
                </select>
            </label>
        </div>
        <div x-show="hero==='manual'">
            <div data-post-picker="{{ route('admin.menus.post-options', [], false) }}">
                <input type="search" aria-label="ค้นหาข่าว" placeholder="ค้นหาชื่อข่าว" maxlength="255" @keydown.enter.prevent>
                <select aria-label="เพิ่มภาพจากข่าว" disabled :disabled="hero!=='manual'||picks.length>=10"
                    @change="if ($el.value) {
                        const id = Number($el.value.split('/').pop());
                        if (!picks.some(p=>p.id===id)) picks.push({id,title:$el.selectedOptions[0].textContent});
                        $el.value='';
                    }">
                    <option value="">เลือกข่าวเพื่อเพิ่มภาพ (สูงสุด 10 ภาพ)</option>
                </select>
                <div class="bar">
                    <button type="button" data-previous hidden>‹ ก่อนหน้า</button>
                    <small role="status"></small>
                    <button type="button" data-next hidden>ถัดไป ›</button>
                    <button type="button" data-retry hidden>ลองใหม่</button>
                </div>
            </div>
            <template x-for="(row,i) in picks" :key="row.id">
                <div class="home-row">
                    <input type="hidden" name="picks[]" :value="row.id">
                    <span x-text="(i+1)+'. '+row.title"></span>
                    <div class="row-tools">
                <button type="button" aria-label="เลื่อนขึ้น" title="เลื่อนขึ้น" :disabled="i===0" @click="picks.splice(i-1,0,picks.splice(i,1)[0])">↑</button>
                <button type="button" aria-label="เลื่อนลง" title="เลื่อนลง" :disabled="i===picks.length-1" @click="picks.splice(i+1,0,picks.splice(i,1)[0])">↓</button>
                <button type="button" @click="picks.splice(i,1)">เอาออก</button>
            </div>
                </div>
            </template>
        </div>
        </fieldset>
        <fieldset id="news" x-show="tab==='news'">
        <h2>จัดหมวดข่าวบนหน้าแรก</h2>
        <small>เลือกประเภทข่าวได้ครั้งเดียวต่อประเภท ข่าวใหม่จะแสดงก่อนเสมอ เรียงจากบนลงล่างในแต่ละคอลัมน์</small>
        <template x-for="(row,i) in sections" :key="row.key">
            <div class="home-row">
                <div class="home-fields">
                    <label>ประเภทข่าว<select required :name="'sections['+i+'][category]'" x-model="row.category">
                        <option value="">เลือกประเภทข่าว</option>
                        @foreach($categories as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
                    </select></label>
                    <label>ตำแหน่ง<select :name="'sections['+i+'][area]'" x-model="row.area">
                        <option value="main">ส่วนหลัก</option><option value="side">ด้านข้าง</option>
                    </select></label>
                    <label>จำนวนข่าว<input type="number" required min="1" max="9" :name="'sections['+i+'][count]'" x-model="row.count"></label>
                </div>
                <div class="row-tools">
                <button type="button" aria-label="เลื่อนขึ้น" title="เลื่อนขึ้น" :disabled="i===0" @click="sections.splice(i-1,0,sections.splice(i,1)[0])">↑</button>
                <button type="button" aria-label="เลื่อนลง" title="เลื่อนลง" :disabled="i===sections.length-1" @click="sections.splice(i+1,0,sections.splice(i,1)[0])">↓</button>
                <button type="button" @click="sections.splice(i,1)">เอาออก</button>
            </div>
            </div>
        </template>
        <button type="button" :disabled="sections.length>=12" @click="sections.push({key:++seq,category:'',area:'main',count:3})">+ เพิ่มประเภทข่าวที่แสดง</button>
        <label>ภาพกิจกรรมข้าง Facebook<select name="social">
            <option value="">ใช้ภาพแบนเนอร์วิทยาลัย</option>
            @foreach($categories as $id => $name)
                <option value="{{ $id }}" @selected(old('social',$settings['social']) == $id)>{{ $name }}</option>
            @endforeach
        </select></label>
        </fieldset>
        <fieldset id="courses" x-show="tab==='courses'">
        <h2>รายชื่อสาขาที่เปิดสอน</h2>
        <small>กดชื่อสาขาเพื่อแก้ไข หากเอาออกทุกสาขา ส่วนนี้จะถูกซ่อน</small>
        <template x-for="(row,i) in departments" :key="row.key">
            <div class="home-row">
                <details :open="row.fresh" @invalid.capture="$el.open=true">
                    <summary><span x-text="(i+1)+'. '+(row.name||'สาขาใหม่')"></span></summary>
                    <label>ชื่อสาขา<input required maxlength="100" :name="'departments['+i+'][name]'" x-model="row.name"></label>
                    <label>คำอธิบาย<textarea maxlength="250" :name="'departments['+i+'][description]'" x-model="row.description"></textarea></label>
                    <label>ลิงก์ของสาขา (ถ้ามี)<input type="url" placeholder="https://..." maxlength="1000" :name="'departments['+i+'][url]'" x-model="row.url"></label>
                    <label>ใช้ไอคอนแบบเดียวกับ<select :name="'departments['+i+'][icon]'" x-model="row.icon">
                        @foreach(\App\Support\HomeNews::catalog() as $key => $dept)
                            <option value="{{ $key }}">{{ $dept['name'] }}</option>
                        @endforeach
                    </select></label>
                    <input type="hidden" :name="'departments['+i+'][image]'" :value="row.image || ''">
                    <div class="course-media-field">
                        <template x-if="row.image">
                            <img class="course-cover-preview" :src="'{{ asset('storage') }}/'+row.image" :alt="'รูปปก '+row.name">
                        </template>
                        <div>
                            <label>รูปปกสาขาวิชา (ถ้ามี)
                                <input type="file" accept="image/png,image/jpeg,image/webp" :name="'departments['+i+'][cover]'">
                            </label>
                            <small>หากไม่อัปโหลดจะแสดงไอคอนเดิม · JPG/PNG/WebP ไม่เกิน 2 MB (แนะนำ 16:9)</small>
                            <label class="tick" x-show="row.image">
                                <input type="checkbox" :name="'departments['+i+'][removeImage]'" value="1"> เอารูปปกออก
                            </label>
                        </div>
                    </div>
                    <input type="hidden" :name="'departments['+i+'][pdf]'" :value="row.pdf || ''">
                    <div class="course-pdf-field">
                        <label>ไฟล์เอกสาร PDF ของสาขา (ถ้ามี)
                            <input type="file" accept="application/pdf,.pdf" :name="'departments['+i+'][document]'">
                        </label>
                        <small>รองรับไฟล์ PDF ไม่เกิน 10 MB · หากมีทั้งลิงก์และ PDF การ์ดจะแสดงปุ่ม PDF แยกให้กดเปิดได้</small>
                        <template x-if="row.pdf">
                            <div class="course-pdf-current">
                                <a :href="'{{ asset('storage') }}/'+row.pdf" target="_blank" rel="noopener">เปิดไฟล์ PDF ปัจจุบัน ↗</a>
                                <label class="tick">
                                    <input type="checkbox" :name="'departments['+i+'][removePdf]'" value="1"> เอาไฟล์ PDF ออก
                                </label>
                            </div>
                        </template>
                    </div>
                </details>
                <div class="row-tools">
                <button type="button" aria-label="เลื่อนขึ้น" title="เลื่อนขึ้น" :disabled="i===0" @click="departments.splice(i-1,0,departments.splice(i,1)[0])">↑</button>
                <button type="button" aria-label="เลื่อนลง" title="เลื่อนลง" :disabled="i===departments.length-1" @click="departments.splice(i+1,0,departments.splice(i,1)[0])">↓</button>
                <button type="button" @click="departments.splice(i,1)">เอาออก</button>
            </div>
            </div>
        </template>
        <button type="button" :disabled="departments.length>=60" @click="departments.push({key:++seq,name:'',description:'',url:'',icon:0,image:'',pdf:'',fresh:true})">+ เพิ่มสาขาวิชา</button>
        </fieldset>
        <fieldset id="orgs" x-show="tab==='orgs'">
            <h2>หน่วยงานที่เกี่ยวข้อง</h2>
            <small>เพิ่มโลโก้และลิงก์ได้ รายการจะแสดงเป็นคอลัมน์ด้านข้างข่าวสารบนหน้าแรก</small>
            <label class="tick"><input type="checkbox" name="externalLinksEnabled" value="1" x-model="externalLinksEnabled"> แสดงรายการหน่วยงานบนหน้าแรก</label>
            <template x-for="(row,i) in externalLinks" :key="row.key">
                <div class="home-row agency-row">
                    <input type="hidden" :name="'externalLinks['+i+'][image]'" :value="row.image || ''">
                    <label>ชื่อหน่วยงาน
                        <input required maxlength="120" :name="'externalLinks['+i+'][name]'" x-model="row.name" placeholder="เช่น หน่วยงานที่เกี่ยวข้อง">
                    </label>
                    <label>ลิงก์เว็บไซต์
                        <input required type="url" maxlength="1000" :name="'externalLinks['+i+'][url]'" x-model="row.url" placeholder="https://...">
                    </label>
                    <div class="agency-logo-field">
                        <template x-if="row.image">
                            <img class="agency-logo-preview" :src="row.image.startsWith('images/') ? '{{ asset('') }}'+row.image : '{{ asset('storage') }}/'+row.image" :alt="'โลโก้ '+row.name">
                        </template>
                        <label>รูปหรือโลโก้หน่วยงาน (ถ้ามี)
                            <input type="file" accept="image/png,image/jpeg,image/webp" :name="'externalLinks['+i+'][logo]'">
                        </label>
                        <label class="tick" x-show="row.image">
                            <input type="checkbox" :name="'externalLinks['+i+'][removeImage]'" value="1"> เอารูปออก
                        </label>
                    </div>
                    <div class="row-tools">
                        <button type="button" aria-label="เลื่อนขึ้น" title="เลื่อนขึ้น" :disabled="i===0" @click="externalLinks.splice(i-1,0,externalLinks.splice(i,1)[0])">↑</button>
                        <button type="button" aria-label="เลื่อนลง" title="เลื่อนลง" :disabled="i===externalLinks.length-1" @click="externalLinks.splice(i+1,0,externalLinks.splice(i,1)[0])">↓</button>
                        <button type="button" @click="externalLinks.splice(i,1)">เอาออก</button>
                    </div>
                </div>
            </template>
            <button type="button" :disabled="externalLinks.length>=20" @click="externalLinks.push({key:++seq,name:'',url:'',image:''})">+ เพิ่มหน่วยงาน</button>
        </fieldset>
        <div class="bar home-actions">
            <button name="action" value="preview" formtarget="_blank">ดูเต็มหน้า ↗</button>
            <button class="primary" name="action" value="save" disabled>บันทึกและเผยแพร่</button>
        </div>
    </form>
    <section class="desk home-proof" aria-label="ตัวอย่างหน้าแรก">
        <div class="bar">
            <strong>ตัวอย่างหน้าแรก</strong>
            <div class="studio-tabs">
                <button type="button" data-width="1280" aria-pressed="true">คอมพิวเตอร์</button>
                <button type="button" data-width="390" aria-pressed="false">มือถือ</button>
            </div>
        </div>
        <div class="proof-screen">
            <iframe title="ตัวอย่างหน้าแรกก่อนบันทึก" sandbox="allow-same-origin"></iframe>
        </div>
        <small role="status">กำลังเตรียมตัวอย่าง…</small>
    </section>
    </div>
</x-admin-layout>
