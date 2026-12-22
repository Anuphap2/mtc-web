<x-guest-layout>
    <link rel="stylesheet" href="{{ asset('admin.css') }}">
    <section class="signin">
        <img src="{{ asset('images/logo.webp') }}" width="76" alt="วิทยาลัยเทคนิคแม่สอด">
        <h1>เข้าสู่ระบบ</h1>
        <p>ระบบจัดการเว็บไซต์วิทยาลัยเทคนิคแม่สอด</p>
        <x-auth-session-status :status="session('status')" />
        @if($errors->any())<div class="notice error" role="alert">เข้าสู่ระบบไม่ได้ กรุณาตรวจสอบชื่อผู้ใช้และรหัสผ่าน</div>@endif
        <form class="entry" method="POST" action="{{ route('login') }}" x-data="{ show:false }">
            @csrf
            <label>ชื่อผู้ใช้<input id="username" name="username" value="{{ old('username') }}" required autofocus autocomplete="username"></label>
            <label>รหัสผ่าน<input id="password" name="password" type="password" :type="show?'text':'password'" required autocomplete="current-password"></label>
            <label class="tick"><input type="checkbox" x-model="show"> แสดงรหัสผ่าน</label>
            <button class="primary">เข้าสู่ระบบ</button>
        </form>
        <a href="{{ route('home') }}">กลับหน้าเว็บไซต์</a>
    </section>
</x-guest-layout>
