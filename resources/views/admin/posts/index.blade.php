<x-admin-layout title="ข่าวสาร">
    @include('admin.list', [
        'resource' => 'posts',
        'records' => $posts,
        'createLabel' => 'เขียนข่าว',
        'placeholder' => 'ค้นหาหัวข้อข่าว',
    ])
</x-admin-layout>
