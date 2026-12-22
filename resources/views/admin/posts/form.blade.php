<form class="compose" method="post" action="{{ $editing ? route('admin.posts.update',$post) : route('admin.posts.store') }}"
      enctype="multipart/form-data" onsubmit="return window.syncQuillContent ? syncQuillContent() : !document.querySelector('#content').hidden">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="desk entry story">
        <label>หัวข้อข่าว<input name="title" required maxlength="255" value="{{ old('title',$post->title ?? '') }}" placeholder="พิมพ์หัวข้อข่าว"></label>
        <div>
            <h2>เนื้อหาข่าว</h2>
            <div id="editor">{!! old('content',$post->content ?? '') !!}</div>
            <p hidden id="fallback">โหลดเครื่องมือจัดรูปแบบไม่ได้ ช่องนี้แสดงต้นฉบับ HTML</p>
            <textarea hidden name="content" id="content" rows="14" aria-label="เนื้อหาข่าว">{{ old('content',$post->content ?? '') }}</textarea>
            <small>วางลิงก์ YouTube, Facebook หรือโฟลเดอร์ Google Drive ลงในเนื้อหาได้</small>
        </div>
    </div>
    <div class="desk entry settings">
        <h2>การเผยแพร่</h2>
        <label>ประเภทข่าว
            <select name="category_id" required>
                <option value="">เลือกประเภทข่าว</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id',$post->category_id ?? request('category')) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </label>
        <input type="hidden" name="is_featured" value="0">
        <label class="tick"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured',$post->is_featured ?? false))> แสดงในสไลด์ข่าวเด่นหน้าแรก</label>
        <label>ภาพปกข่าว
            <img id="cover" alt="ภาพปก" @if(!empty($post->image_path)) src="{{ asset('storage/'.$post->image_path) }}" @else hidden @endif>
            <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,.gif" data-photo="cover">
            <small>JPG, PNG, WebP หรือ GIF ไม่เกิน 10 MB</small>
        </label>
        <label>เอกสารแนบ PDF<input type="file" name="pdf" accept=".pdf"><small>ไม่เกิน 10 MB</small></label>
        @if(!empty($post->pdf_path))
            <a target="_blank" rel="noopener" href="{{ asset('storage/'.$post->pdf_path) }}">ดูเอกสารปัจจุบัน ↗</a>
            <label class="tick"><input type="checkbox" name="remove_pdf" value="1"> เอา PDF ออกจากข่าวนี้</label>
        @endif
        @if($editing)<a target="_blank" rel="noopener" href="{{ route('post.show',$post) }}">ดูข่าวที่เผยแพร่อยู่ ↗</a>@endif
        <div class="save"><a href="{{ route('admin.posts.index') }}">ยกเลิก</a><button class="primary">{{ $editing ? 'บันทึกการแก้ไข' : 'เผยแพร่ข่าว' }}</button></div>
    </div>
</form>
@include('admin.posts.editor')
