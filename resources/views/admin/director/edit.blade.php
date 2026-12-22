<x-admin-layout title="สารจากผู้อำนวยการ">
    <form class="desk entry" action="{{ route('admin.director.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <h2>ข้อมูลบนหน้าแรก</h2>
        <div class="portrait">
            <img id="portrait" alt="รูปผู้อำนวยการ" src="{{ !empty($director->image) ? asset('storage/'.$director->image) : asset('images/images.jpg') }}">
            <label>เปลี่ยนรูปภาพ<input type="file" name="image" data-photo="portrait" accept="image/*"><small>รูปภาพขนาดไม่เกิน 2 MB</small></label>
        </div>
        <label>ชื่อและนามสกุล<input name="name" required maxlength="255" value="{{ old('name', $director->name ?? '') }}"></label>
        <label>ตำแหน่ง<input name="position" maxlength="255" value="{{ old('position', $director->position ?? '') }}"></label>
        <label>ข้อความต้อนรับ<textarea name="message" rows="6">{{ old('message', $director->message ?? '') }}</textarea></label>
        <div class="save"><a href="{{ route('admin.dashboard') }}">ยกเลิก</a><button class="primary">บันทึกการเปลี่ยนแปลง</button></div>
    </form>
</x-admin-layout>
