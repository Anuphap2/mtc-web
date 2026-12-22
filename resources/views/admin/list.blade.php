@php
    $news = $resource === 'posts';
    $types = $resource === 'categories';
    $columns = $news ? ['title'=>'หัวข้อข่าว', 'is_featured'=>'การแสดงผล', 'created_at'=>'วันที่ลงข่าว']
        : ($types ? ['name'=>'ชื่อประเภท', 'posts_count'=>'จำนวนข่าว']
                  : ['name'=>'ชื่อผู้ใช้ในระบบ', 'username'=>'ชื่อเข้าสู่ระบบ', 'created_at'=>'วันที่เพิ่ม']);
    $sort = request('sort', $news ? 'created_at' : 'name');
    $dir = request('dir', $news ? 'desc' : 'asc');
@endphp
<section class="desk registry" data-registry>
    <div class="bar">
        <strong data-count aria-live="polite">พบ {{ number_format($records->total()) }} รายการ</strong>
        <a class="primary" href="{{ route('admin.'.$resource.'.create') }}">＋ {{ $createLabel }}</a>
    </div>
    <form id="find" class="filters" method="get" role="search">
        <input type="search" name="q" value="{{ request('q') }}" aria-label="{{ $placeholder }}" placeholder="{{ $placeholder }}">
        @if($news)
            <select name="category" aria-label="ประเภทข่าว">
                <option value="">ทุกประเภทข่าว</option>
                @foreach($categories as $id=>$name)
                    <option value="{{ $id }}" @selected(request('category') == $id)>{{ $name }}</option>
                @endforeach
            </select>
            <select name="featured" aria-label="การแสดงผล">
                <option value="">ทุกข่าว</option>
                <option value="1" @selected(request('featured') === '1')>ข่าวเด่น</option>
                <option value="0" @selected(request('featured') === '0')>ข่าวทั่วไป</option>
            </select>
        @endif
        <button>ค้นหา</button>
        <a href="{{ url()->current() }}">ล้างตัวกรอง</a>
    </form>
    <div data-results>
        <input type="hidden" name="sort" value="{{ $sort }}" form="find">
        <input type="hidden" name="dir" value="{{ $dir }}" form="find">
        <div class="list-options">
            <label>แสดง
                <select name="size" aria-label="จำนวนต่อหน้า" form="find">
                    @foreach([15,30,50] as $size)
                        <option @selected($records->perPage()===$size)>{{ $size }}</option>
                    @endforeach
                </select> ต่อหน้า
            </label>
            <select aria-label="เรียงรายการ" class="mobile-sort" data-order>
                @foreach($columns as $key=>$text)
                    @foreach(['asc'=>'↑','desc'=>'↓'] as $direction=>$arrow)
                        <option value="{{ request()->fullUrlWithQuery(['sort'=>$key,'dir'=>$direction,'page'=>1]) }}"
                                @selected($key===$sort && $direction===$dir)>{{ $text }} {{ $arrow }}</option>
                    @endforeach
                @endforeach
            </select>
            @if($news)
                <form id="bulk" method="post" action="{{ route('admin.posts.bulkDestroy') }}">
                    @csrf
                    @method('DELETE')
                    <label><input type="checkbox" data-all> เลือกทั้งหน้า</label>
                    <button class="danger" hidden>ลบที่เลือก</button>
                </form>
            @endif
        </div>
        <table class="records">
            <thead><tr>
                @foreach($columns as $key=>$text)
                    <th aria-sort="{{ $sort !== $key ? 'none' : ($dir==='asc' ? 'ascending':'descending') }}">
                        <a data-fetch href="{{ request()->fullUrlWithQuery(['sort'=>$key,'dir'=>$sort===$key && $dir==='asc' ? 'desc':'asc','page'=>1]) }}">
                            {{ $text }} {{ $sort !== $key ? '↕' : ($dir==='asc' ? '↑' : '↓') }}
                        </a>
                    </th>
                @endforeach
                <th>จัดการ</th>
            </tr></thead>
            <tbody>
            @forelse($records as $record)
                <tr>
                    <td>
                        <div class="item">
                            @if($news)
                                <input type="checkbox" name="ids[]" form="bulk" value="{{ $record->id }}" aria-label="เลือก {{ $record->title }}">
                                @if($record->image_path)
                                    <img loading="lazy" src="{{ asset('storage/'.$record->image_path) }}" alt="">
                                @endif
                            @endif
                            <div class="name">
                                <a href="{{ route('admin.'.$resource.'.edit', $record) }}">{{ $record->title ?? $record->name }}</a>
                                @if($news)
                                    <small>{{ $categories[$record->category_id] ?? 'ไม่ระบุประเภท' }} {{ $record->pdf_path ? ' · PDF' : '' }}</small>
                                @elseif(!$types)
                                    <small>{{ $record->id === auth()->id() ? 'บัญชีของคุณ' : $record->email }}</small>
                                @endif
                            </div>
                        </div>
                    </td>
                    @if($types)
                        <td><a href="{{ route('admin.posts.index', ['category'=>$record->id]) }}">{{ $record->posts_count }} ข่าว ›</a></td>
                    @else
                        <td>
                            @if($news)
                                @if($record->is_featured)<mark>★ ข่าวเด่น</mark>@else ข่าวทั่วไป @endif
                            @else
                                {{ $record->username }}
                            @endif
                        </td>
                        <td>{{ $record->created_at?->format('d/m/Y') ?? '—' }}</td>
                    @endif
                    <td>
                        @include('admin.actions', ['locked'=>$types ? $record->posts_count > 0 : (!$news && $record->id === auth()->id())])
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ count($columns)+1 }}">ไม่พบรายการ <a href="{{ url()->current() }}">ดูรายการทั้งหมด</a></td></tr>
            @endforelse
            </tbody>
        </table>
        <nav class="pages" aria-label="เปลี่ยนหน้า">
            <span>{{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} จาก {{ $records->total() }}</span>
            @if($records->lastPage()>1)
                @if(!$records->onFirstPage())<a data-fetch href="{{ $records->previousPageUrl() }}">ก่อนหน้า</a>@endif
                @php
                    $last = $records->lastPage();
                    $current = min($last, $records->currentPage());
                    $pages = array_unique([1, max(1, $current - 1), $current, min($last, $current + 1), $last]);
                    $previous = 0;
                @endphp
                @foreach($pages as $i)
                    @if($i > $previous + 1)<span>…</span>@endif
                    <a data-fetch href="{{ $records->url($i) }}" @if($i===$records->currentPage()) aria-current="page" @endif>{{ $i }}</a>
                    @php $previous = $i; @endphp
                @endforeach
                @if($records->hasMorePages())<a data-fetch href="{{ $records->nextPageUrl() }}">ถัดไป</a>@endif
            @endif
        </nav>
        @if($types)<p>หากต้องการลบประเภทที่มีข่าว ให้ย้ายข่าวไปประเภทอื่นก่อน</p>@endif
    </div>
</section>
