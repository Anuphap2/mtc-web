<div class="tools">
    <a href="{{ route("admin.$resource.edit", $record) }}">แก้ไข</a>
    @unless($locked ?? false)
        <form action="{{ route("admin.$resource.destroy", $record) }}" method="POST"
              data-label="{{ $record->name ?? $record->title }}"
              onsubmit="return confirm('ลบ «' + this.dataset.label + '» หรือไม่? การลบนี้ย้อนกลับไม่ได้')">
            @csrf
            @method('DELETE')
            <button class="danger">ลบ</button>
        </form>
    @endunless
</div>
