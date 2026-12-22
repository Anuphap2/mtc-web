<form class="desk entry" method="post" action="{{ $editing ? route('admin.categories.update',$category) : route('admin.categories.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif
    <label>ชื่อประเภทข่าว<input autofocus required name="name" maxlength="255" value="{{ old('name',$category->name ?? '') }}" placeholder="เช่น ข่าวประชาสัมพันธ์"></label>
    <small>{{ $editing ? 'ชื่อใหม่จะแสดงกับข่าวทุกเรื่องในประเภทนี้' : 'เมื่อบันทึกแล้ว จะเลือกประเภทนี้ได้ตอนเขียนข่าว' }}</small>
    <div class="save"><a href="{{ route('admin.categories.index') }}">ยกเลิก</a><button class="primary">{{ $editing ? 'บันทึกการเปลี่ยนแปลง' : 'เพิ่มประเภทข่าว' }}</button></div>
</form>
