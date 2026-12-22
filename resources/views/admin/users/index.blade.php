<x-admin-layout title="ผู้ใช้งาน">
    @include('admin.list', [
        'resource' => 'users',
        'records' => $users,
        'createLabel' => 'เพิ่มผู้ใช้',
        'placeholder' => 'ค้นหาชื่อ ชื่อผู้ใช้ หรืออีเมล',
    ])
</x-admin-layout>
