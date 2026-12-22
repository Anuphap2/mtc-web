<x-admin-layout title="ประเภทข่าว">
    @include('admin.list', [
        'resource' => 'categories',
        'records' => $categories,
        'createLabel' => 'เพิ่มประเภทข่าว',
        'placeholder' => 'ค้นหาชื่อประเภทข่าว',
    ])
</x-admin-layout>
