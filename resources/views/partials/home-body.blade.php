<x-home.hero-slider :featuredPosts="$featuredPosts" :welcome="$welcome" :courses="count($departments) > 0" />
<x-home.eservice-links />
<x-home.category-posts :mainCategories="$mainCategories" :sidebarCategories="$sidebarCategories" />
<x-home.departments :departments="$departments" :expanded="!empty($previewNews)" />
<x-home.director-welcome />
<x-home.social :activities="$activities" />
<section class="wrap-site college-film" aria-labelledby="film-title">
    <div>
        <h2 class="block-title" id="film-title">รู้จักเทคนิคแม่สอด</h2>
        <p>MTC Present</p>
    </div>
    <div class="video-frame">
        <x-home.video id="odsuzMewbFM" title="วิดีโอประชาสัมพันธ์วิทยาลัยเทคนิคแม่สอด"/>
    </div>
</section>
@php
    $lessons = [
        ['la3WI307sko', 'ช่างกลโรงงาน', 'หัวจับชิ้นงานเครื่องกลึง', 'พื้นฐานการใช้หัวจับชิ้นงานในวิชางานเครื่องมือกลเบื้องต้น', 'อ.วรวิทย์ ไววิทยานนท์'],
        ['dbrfNBhhWvE', 'คอมพิวเตอร์', 'การประกอบและถอดคอมพิวเตอร์ PC', 'เรียนรู้ขั้นตอนการประกอบอุปกรณ์และการดูแลรักษาคอมพิวเตอร์', 'อ.เกียรติศักดิ์ บุญยืน'],
        ['v_5YslnpIwE', 'อิเล็กทรอนิกส์', 'การใช้งานโปรแกรม Proteus เบื้องต้น', 'ฝึกเขียนแบบอิเล็กทรอนิกส์ด้วยคอมพิวเตอร์ทีละขั้นตอน', 'อ.พงศกร อินทรีย์'],
    ];
@endphp
<section class="wrap-site lessons" aria-labelledby="lesson-title">
    <h2 class="block-title" id="lesson-title">บทเรียนจากครูเทคนิคแม่สอด</h2>
    <p>MTC Start up FC.D.I.Y.</p>
    <div class="lesson-grid">
        @foreach($lessons as [$id, $subject, $title, $summary, $teacher])
            <article>
                <div class="video-frame"><x-home.video :id="$id" :title="$title"/></div>
                <span>{{ $subject }}</span>
                <h3>{{ $title }}</h3>
                <p>{{ $summary }}</p>
                <div class="teacher">{{ $teacher }}</div>
            </article>
        @endforeach
    </div>
</section>
