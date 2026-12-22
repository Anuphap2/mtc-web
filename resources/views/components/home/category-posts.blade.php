@props(['mainCategories', 'sidebarCategories'])

@php
    $externalLinks = [
        ['name' => 'สำนักงานคณะกรรมการการอาชีวศึกษา', 'url' => 'https://vec.go.th/'],
        ['name' => 'กองบริหารงานบุคคล (HR-VEC)', 'url' => 'https://hr.vec.go.th/'],
        ['name' => 'สถาบันการอาชีวศึกษา (IPA)', 'url' => 'https://ipa.vec.go.th/'],
        ['name' => 'ศูนย์ความปลอดภัย (V-COP)', 'url' => 'https://v-cop.go.th/'],
    ];
    $groups = $mainCategories->concat($sidebarCategories);
@endphp
<section class="wrap-site bulletin" id="home-news" x-data="{ tab: 0 }">
    @if($groups->isNotEmpty())
        <div class="section-head">
            <h2>ข่าวสารและประกาศ</h2>
            <a href="{{ route('posts.index') }}">ดูข่าวทั้งหมด ↗</a>
        </div>
        <div class="filters-site" role="group" aria-label="กรองข่าว">
            <button @click="tab=0" :aria-pressed="tab===0">ทั้งหมด</button>
            @foreach($groups as $group)
                <button @click="tab={{ $group->id }}" :aria-pressed="tab==={{ $group->id }}">{{ match ($group->name) {
                    'ประกาศวิทยาลัยเทคนิคแม่สอด' => 'ประกาศ',
                    'กิจกรรมและประชาสัมพันธ์' => 'กิจกรรม',
                    default => $group->name,
                } }}</button>
            @endforeach
        </div>
        <div class="bulletin-layout" :class="{filtered:tab!==0}">
            @foreach([$mainCategories, $sidebarCategories] as $area)
                @if($area->isNotEmpty())
                    <div class="{{ $loop->first ? 'main-stories' : 'side-stories' }}" x-show="!tab || @js($area->pluck('id')->values()).includes(tab)">
                        @foreach($area as $group)
                            <section x-show="!tab || tab==={{ $group->id }}">
                                <h3 class="group-name"><a href="{{ route('category.show',$group) }}">{{ $group->name }} ↗</a></h3>
                                <div class="headline-list">
                                    @foreach($group->posts as $story)
                                        @include('components.post-card', ['compact' => !$loop->first || $area === $sidebarCategories])
                                    @endforeach
                                </div>
                            </section>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </div>
    @endif
    <details class="org-links">
        <summary>หน่วยงานที่เกี่ยวข้อง</summary>
        @foreach($externalLinks as $link)<a href="{{ $link['url'] }}" target="_blank" rel="noopener">{{ $link['name'] }} ↗</a>@endforeach
    </details>
</section>
