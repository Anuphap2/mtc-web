<x-admin-layout title="บัญชีของฉัน">
    @if(in_array(session('status'), ['profile-updated','password-updated']))
        <div class="notice success" role="status">บันทึกการเปลี่ยนแปลงแล้ว</div>
    @endif
    <div class="account-grid">
        <form class="desk entry" method="post" action="{{ route('profile.update') }}">
            @csrf
            @method('PATCH')
            <h2>ข้อมูลส่วนตัว</h2>
            <small>ชื่อที่ใช้เข้าสู่ระบบ {{ $user->username }}</small>
            <label>ชื่อที่แสดง<input name="name" value="{{ old('name',$user->name) }}" required autocomplete="name"></label>
            <label>อีเมล<input name="email" type="email" value="{{ old('email',$user->email) }}" required autocomplete="email"></label>
            <button class="primary">บันทึกข้อมูล</button>
        </form>
        <form class="desk entry" method="post" action="{{ route('password.update') }}">
            @csrf
            @method('PUT')
            <h2>เปลี่ยนรหัสผ่าน</h2>
            @if($errors->updatePassword->any())<div role="alert" class="notice error">{{ $errors->updatePassword->first() }}</div>@endif
            <label>รหัสผ่านปัจจุบัน<input type="password" name="current_password" autocomplete="current-password" required></label>
            <label>รหัสผ่านใหม่<input type="password" name="password" autocomplete="new-password" required></label>
            <label>ยืนยันรหัสผ่านใหม่<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
            <button class="primary">เปลี่ยนรหัสผ่าน</button>
        </form>
    </div>
    <details class="account-delete" @if($errors->userDeletion->any()) open @endif>
        <summary>ลบบัญชีของฉัน</summary>
        <form class="entry" action="{{ route('profile.destroy') }}" method="post" onsubmit="return confirm('ลบบัญชีของคุณถาวรหรือไม่?')">
            @csrf
            @method('DELETE')
            @if($errors->userDeletion->any())<div role="alert">{{ $errors->userDeletion->first() }}</div>@endif
            <label>ยืนยันรหัสผ่านเพื่อลบบัญชีถาวร<input type="password" name="password" autocomplete="current-password" required></label>
            <button>ยืนยันการลบบัญชี</button>
        </form>
    </details>
</x-admin-layout>
