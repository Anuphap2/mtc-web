<form class="desk entry" method="post" action="{{ $editing ? route('admin.users.update',$user) : route('admin.users.store') }}" x-data="{ show:false }">
    @csrf
    @if($editing) @method('PUT') @endif
    <h2>ข้อมูลผู้ใช้</h2>
    <label>ชื่อที่แสดง<input required name="name" maxlength="255" value="{{ old('name', $user->name ?? '') }}" placeholder="ชื่อและนามสกุล"></label>
    <label>ชื่อที่ใช้เข้าสู่ระบบ<input required name="username" maxlength="255" autocomplete="off" value="{{ old('username', $user->username ?? '') }}"></label>
    <label>อีเมล (ถ้ามี)<input type="email" name="email" value="{{ old('email', $user->email ?? '') }}"></label>
    <h2>{{ $editing ? 'เปลี่ยนรหัสผ่าน' : 'ตั้งรหัสผ่าน' }}</h2>
    @if($editing)<small>เว้นทั้งสองช่องว่างไว้หากใช้รหัสผ่านเดิม</small>@endif
    <label>รหัสผ่านใหม่<input name="password" type="password" :type="show?'text':'password'" minlength="8" autocomplete="new-password" @required(!$editing)></label>
    <label>ยืนยันรหัสผ่านใหม่<input name="password_confirmation" type="password" :type="show?'text':'password'" autocomplete="new-password" @required(!$editing)></label>
    <label class="tick"><input type="checkbox" x-model="show"> แสดงรหัสผ่าน</label>
    <div class="save"><a href="{{ route('admin.users.index') }}">ยกเลิก</a><button class="primary">{{ $editing ? 'บันทึกการเปลี่ยนแปลง' : 'เพิ่มผู้ใช้' }}</button></div>
</form>
