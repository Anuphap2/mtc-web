@props(['mainCategories', 'sidebarCategories', 'externalLinks' => []])

@php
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
            @if($mainCategories->isNotEmpty())
                <div class="main-stories" x-show="!tab || @js($mainCategories->pluck('id')->values()).includes(tab)">
                    @foreach($mainCategories as $group)
                        <section x-show="!tab || tab==={{ $group->id }}">
                            <h3 class="group-name"><a href="{{ route('category.show',$group) }}">{{ $group->name }} ↗</a></h3>
                            <div class="headline-list">
                                @foreach($group->posts as $story)
                                    @include('components.post-card', ['compact' => !$loop->first])
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
            @endif
            @if($sidebarCategories->isNotEmpty() || count($externalLinks))
                <aside class="side-stories" x-show="!tab || @js($sidebarCategories->pluck('id')->values()).includes(tab)">
                    @foreach($sidebarCategories as $group)
                        <section x-show="!tab || tab==={{ $group->id }}">
                            <h3 class="group-name"><a href="{{ route('category.show',$group) }}">{{ $group->name }} ↗</a></h3>
                            <div class="headline-list">
                                @foreach($group->posts as $story)
                                    @include('components.post-card', ['compact' => true])
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                    @if(count($externalLinks))
                        <section class="org-links" aria-labelledby="org-links-title">
                            <h3 class="group-name" id="org-links-title">หน่วยงานที่เกี่ยวข้อง</h3>
                            <div class="headline-list org-link-list">
                                @foreach($externalLinks as $link)
                                    <a class="small-story org-link-card" href="{{ $link['url'] }}" target="_blank" rel="noopener">
                                        @if(!empty($link['imageData']))
                                            <span class="image-shell"><img src="{{ $link['imageData'] }}" alt="" loading="lazy"></span>
                                        @elseif(!empty($link['image']))
                                            <span class="image-shell"><img src="{{ str_starts_with($link['image'], 'images/') ? asset($link['image']) : asset('storage/'.$link['image']) }}" alt="" loading="lazy"></span>
                                        @else
                                            <span class="org-link-mark" aria-hidden="true">↗</span>
                                        @endif
                                        <span class="org-link-name">{{ $link['name'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endif
                </aside>
            @endif
        </div>
    @endif
    @if($groups->isEmpty() && count($externalLinks))
        <aside class="side-stories org-links-only">
            <h2 class="group-name">หน่วยงานที่เกี่ยวข้อง</h2>
            <div class="headline-list org-link-list">
                @foreach($externalLinks as $link)
                    <a class="small-story org-link-card" href="{{ $link['url'] }}" target="_blank" rel="noopener">
                        @if(!empty($link['imageData']))
                            <span class="image-shell"><img src="{{ $link['imageData'] }}" alt="" loading="lazy"></span>
                        @elseif(!empty($link['image']))
                            <span class="image-shell"><img src="{{ str_starts_with($link['image'], 'images/') ? asset($link['image']) : asset('storage/'.$link['image']) }}" alt="" loading="lazy"></span>
                        @else
                            <span class="org-link-mark" aria-hidden="true">↗</span>
                        @endif
                        <span class="org-link-name">{{ $link['name'] }}</span>
                    </a>
                @endforeach
            </div>
        </aside>
    @endif
</section>
