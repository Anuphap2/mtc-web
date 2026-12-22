<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="font-kanit">

<head>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=mtc-1">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'วิทยาลัยเทคนิคแม่สอด' }}</title>
    <meta name="description"
        content="วิทยาลัยเทคนิคแม่สอด แหล่งรวมข่าวสาร กิจกรรม และข้อมูลการศึกษา สำหรับนักเรียนและประชาชน">
    <meta name="keywords" content="วิทยาลัย, แม่สอด, การศึกษา, ข่าวสาร, กิจกรรม">
    <meta name="robots" content="index, follow">

    <!-- Open Graph -->
    <meta property="og:title" content="วิทยาลัยเทคนิคแม่สอด">
    <meta property="og:description" content="ข่าวสาร กิจกรรม และข้อมูลการศึกษา">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/logo.png') }}">

    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js" defer></script>

    {{-- Swiper --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

    <style>
        body {
            font-family: 'Kanit', 'Figtree', sans-serif;
        }

        /* [ปรับปรุง] เพิ่มสไตล์สำหรับ .swiper-pagination ที่ใช้งานบ่อย */
        .swiper-pagination-bullet-active {
            background-color: #00A96E !important;
            /* สี tech-green */
        }
    </style>

    <link rel="stylesheet" href="{{ asset('navigation.css') }}">
    @stack('styles')
</head>

<body class="bg-gray-50 text-gray-700">
    <div class="min-h-screen flex flex-col">

        @include('components.site-header')

        {{-- Main Content --}}
        <main class="flex-grow">
            {{ $slot }}
        </main>

        {{-- Footer --}}
        <footer class="bg-tech-slate-dark text-gray-300 mt-8">
            <div class="container mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12">

                {{-- Footer Content --}}
                <div class="grid grid-cols-1 md:grid-cols-4 gap-8">

                    {{-- ข้อมูลติดต่อ --}}
                    <div>
                        <h5 class="text-lg font-semibold text-white mb-3">ข้อมูลติดต่อ</h5>
                        <p class="text-sm"><i class="fas fa-map-marker-alt mr-1"></i> หมู่ที่ 10 ถนนสายแม่สอด-แม่ปะใต้
                            ตำบลแม่ปะ, Maesod, Tak 63110</p>
                        <p class="text-sm mt-1"><i class="fas fa-phone mr-1"></i> โทรศัพท์: 055-532-644</p>
                        <p class="text-sm mt-1"><i class="fas fa-fax mr-1"></i> โทรสาร: 055-532-644</p>
                        {{-- <p class="text-sm mt-1"><i class="fas fa-envelope mr-1"></i> อีเมล: example@email.com</p> --}}
                    </div>

                    {{-- ลิงค์หน่วยงานภายนอก --}}
                    <div>
                        <h5 class="text-lg font-semibold text-white mb-3">ลิงค์หน่วยงานภายนอก</h5>
                        <ul class="space-y-2 text-sm">
                            <li><a href="http://www.vec.go.th/" target="_blank"
                                    class="hover:text-white hover:underline">สำนักงานคณะกรรมการการอาชีวศึกษา</a></li>
                            <li><a href="http://www.vec.go.th/boga/%E0%B8%AB%E0%B8%99%E0%B9%89%E0%B8%B2%E0%B9%81%E0%B8%A3%E0%B8%81.aspx"
                                    target="_blank" class="hover:text-white hover:underline">สำนักอำนวยการ</a></li>
                            <li><a href="http://bpcd.vec.go.th/" target="_blank"
                                    class="hover:text-white hover:underline">สำนักพัฒนาสมรรถนะครูและบุคลากรอาชีวศึกษา</a>
                            </li>
                            <li><a href="https://www.studentloan.or.th/" target="_blank"
                                    class="hover:text-white hover:underline">กองทุนกู้ยืมเพื่อการศึกษา</a></li>
                        </ul>
                    </div>

                    {{-- ระบบงานออนไลน์ --}}
                    <div>
                        <h5 class="text-lg font-semibold text-white mb-3">ระบบงานออนไลน์</h5>
                        <ul class="space-y-2 text-sm">
                            <li>
                                <a href="https://admission.dbtmaesod.com/" target="_blank" rel="noopener noreferrer"
                                    class="hover:text-white hover:underline">
                                    ระบบรับสมัครนักเรียนนักศึกษา
                                </a>
                            </li>
                            <li>
                                <a href="https://v-cop.go.th/" target="_blank" rel="noopener noreferrer"
                                    class="hover:text-white hover:underline">
                                    ระบบฐานข้อมูลอาชีวศึกษา (V-COP)
                                </a>
                            </li>
                            <li>
                                <a href="https://maesod.appedr.com/edr/login.do" target="_blank"
                                    rel="noopener noreferrer"
                                    class="hover:text-white hover:underline">
                                    ระบบติดตามผู้เรียนสำหรับครูและเจ้าหน้าที่
                                </a>
                            </li>
                            <li>
                                <a href="https://maesod.appedr.com/edr/login.do" target="_blank"
                                    rel="noopener noreferrer"
                                    class="hover:text-white hover:underline">
                                    ระบบติดตามผู้เรียนสำหรับนักเรียน/นักศึกษา
                                </a>
                            </li>
                            <li>
                                <a href="https://maesod.appedr.com/edr/login.do" target="_blank"
                                    rel="noopener noreferrer"
                                    class="hover:text-white hover:underline">
                                    ระบบติดตามผู้เรียนสำหรับผู้ปกครอง
                                </a>
                            </li>
                        </ul>
                    </div>

                    {{-- อาชีวศึกษาจังหวัดตาก --}}
                    <div>
                        <h5 class="text-lg font-semibold text-white mb-3">อาชีวศึกษาจังหวัดตาก</h5>
                        <ul class="space-y-2 text-sm">
                            <li><a href="http://www.maesod.ac.th" target="_blank"
                                    class="hover:text-white hover:underline">วิทยาลัยเทคนิคแม่สอด</a></li>
                            <li><a href="http://www.taktc.ac.th/" target="_blank"
                                    class="hover:text-white hover:underline">วิทยาลัยเทคนิคตาก</a></li>
                            <li><a href="http://www.bantak.ac.th/" target="_blank"
                                    class="hover:text-white hover:underline">วิทยาลัยการอาชีพบ้านตาก</a></li>
                            <li><a href="http://www.kasettak.ac.th/" target="_blank"
                                    class="hover:text-white hover:underline">วิทยาลัยเกษตรและเทคโนโลยีตาก</a></li>
                        </ul>
                    </div>

                </div> {{-- End Footer Content --}}

                <hr class="border-gray-700 my-8">

                <div class="text-center text-sm">&copy; 2568 วิทยาลัยเทคนิคแม่สอด | สงวนลิขสิทธิ์ทุกประการ</div>

            </div>
        </footer>

    </div>


    {{-- Swiper JS --}}
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    @stack('scripts')
</body>

</html>
