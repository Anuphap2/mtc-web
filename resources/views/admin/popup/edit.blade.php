<x-admin-layout title="ป๊อปอัปหน้าแรก">
    @push('styles')
        <link rel="stylesheet" href="{{ asset('home-extras.css') }}">
    @endpush
    @php
        $initial = $popup;
        foreach (['headline','message','footer','button','alt','link','starts','ends'] as $key) {
            $initial[$key] = old($key, $popup[$key]) ?? '';
        }
        foreach (['enabled','grayscale','remove'] as $key) {
            $initial[$key] = (bool) old($key, $popup[$key] ?? false);
        }
        $initial['image'] = $initial['remove'] ? '' : \App\Support\HomePopup::src($popup['image']);
    @endphp
    <form method="POST" action="{{ route('admin.popup.update') }}" enctype="multipart/form-data"
          class="popup-studio" x-data="@js($initial)">
        @csrf
        @method('PUT')
        <section class="desk entry">
            <div class="popup-status">
                <div>สถานะบนเว็บไซต์ <strong>{{ $status }}</strong></div>
                <a href="{{ route('home') }}" target="_blank" rel="noopener">เปิดหน้าแรก ↗</a>
            </div>
            <input type="hidden" name="enabled" value="0">
            <label class="tick"><input type="checkbox" name="enabled" value="1" x-model="enabled"> เปิดแสดงเมื่อเข้าเว็บไซต์</label>
            <details class="schedule" @if($initial['starts'] || $initial['ends']) open @endif>
                <summary>ตั้งช่วงเวลาแสดง (ถ้าต้องการ)</summary>
                <div class="date-row">
                    <label>วันเริ่มแสดง<input type="date" name="starts" x-model="starts"></label>
                    <label>วันสุดท้าย<input type="date" name="ends" x-model="ends" :min="starts"></label>
                </div>
                <small>ใช้เวลาไทย แสดงถึงสิ้นวันสุดท้าย หากไม่กำหนดวันจะแสดงจนกว่าจะปิด</small>
            </details>
            <div class="popup-status">
                <h2>เนื้อหาประกาศ</h2>
                <button type="button" class="text-action" @click="
                    if (!confirm('ล้างแบบฟอร์มเพื่อเริ่มประกาศใหม่หรือไม่? หน้าเว็บจะยังเหมือนเดิมจนกว่าจะบันทึก')) return;
                    if (image.startsWith('blob:')) URL.revokeObjectURL(image);
                    image = headline = message = footer = alt = link = starts = ends = '';
                    button = 'เข้าสู่เว็บไซต์'; remove = true; grayscale = enabled = false; $refs.file.value = '';
                ">เริ่มประกาศใหม่</button>
            </div>
            <label>รูปประกาศหรือโปสเตอร์
                <input type="file" name="image" x-ref="file" accept=".jpg,.jpeg,.png,.webp,.gif"
                       @change="if ($el.files[0]) {
                            if (image.startsWith('blob:')) URL.revokeObjectURL(image);
                            image = URL.createObjectURL($el.files[0]); remove = false; alt = '';
                       }">
                <small>JPG, PNG, WebP หรือ GIF ไม่เกิน 5 MB ใช้แค่รูปอย่างเดียวได้</small>
            </label>
            <input type="hidden" name="remove" :value="remove ? 1 : 0">
            <input type="hidden" name="grayscale" value="0">
            <div x-show="image">
                <div class="popup-status">
                    <label class="tick"><input type="checkbox" name="grayscale" value="1" x-model="grayscale"> ใช้ภาพขาวดำ</label>
                    <button type="button" class="danger" @click="if (image.startsWith('blob:')) URL.revokeObjectURL(image); image = alt = ''; remove = true; $refs.file.value = ''">เอารูปออก</button>
                </div>
                <label>คำอธิบายรูปสำหรับผู้ใช้โปรแกรมอ่านหน้าจอ<input name="alt" x-model="alt" maxlength="255"></label>
            </div>
            <label>หัวข้อ<input name="headline" x-model="headline" maxlength="200" placeholder="เช่น เปิดรับสมัครนักศึกษาใหม่"></label>
            <label>รายละเอียด<textarea name="message" x-model="message" rows="5" maxlength="3000" placeholder="ขึ้นบรรทัดใหม่ได้ตามต้องการ"></textarea></label>
            <label>ข้อความท้ายประกาศ<input name="footer" x-model="footer" maxlength="255"></label>
            <label>ข้อความบนปุ่มปิด<input name="button" x-model="button" required maxlength="60"></label>
            <label>ลิงก์ดูรายละเอียด (ถ้ามี)<input name="link" type="url" x-model="link" maxlength="2048" placeholder="https://..."></label>
            <div class="save">
                <a href="{{ route('admin.popup.edit') }}">ยกเลิก</a>
                <button class="primary" x-text="enabled ? 'บันทึกและเปิดแสดง' : 'บันทึกแบบปิดการแสดง'">บันทึก</button>
            </div>
        </section>
        <section class="popup-proof">
            <div class="popup-status">
                <h2>ตัวอย่างก่อนบันทึก</h2>
                <button class="text-action" type="button" @click="$refs.full.showModal()">ดูขนาดจริง ↗</button>
            </div>
            <div class="popup-paper">
                @include('components.popup-card', ['preview'=>true])
            </div>
            <p>การแก้ไขจะมีผลเมื่อกดบันทึกเท่านั้น</p>
        </section>
        <dialog class="announcement" aria-label="ตัวอย่างก่อนบันทึก" x-ref="full" @click.self="$el.close()">
            @include('components.popup-card', ['preview'=>true])
        </dialog>
    </form>
</x-admin-layout>
