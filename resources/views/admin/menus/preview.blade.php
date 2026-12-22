<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <title>ตัวอย่างแถบเมนู</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('navigation.css') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Kanit:wght@400;500;600;700&display=swap">
    <style>
        body {font-family:Kanit,sans-serif;background:#edf3f6}
        [data-draft] {color:#074f42;background:#ffed9b;box-shadow:0 0 0 4px #ffed9b;border-radius:3px}
        .site-panel {transition:none!important}
    </style>
</head>
<body>
    @include('components.site-header')
    <script>
        document.addEventListener('click', event => {
            if (event.target.closest('a')) event.preventDefault();
        });
        window.showDraft = function (name) {
            document.querySelectorAll('[data-draft]').forEach(label => {
                label.textContent = name.trim() || 'ชื่อเมนูใหม่';
            });
            window.fitMenu();
            const desktop = document.querySelector('.site-links [data-draft]');
            const row = desktop?.closest('.site-links > *');
            const compact = !row?.offsetWidth;
            const panel = document.querySelector('.site-panel');
            if (compact && !panel.offsetWidth) document.querySelector('.site-more button').click();
            if (!compact && panel.offsetWidth) panel.querySelector('button').click();
            const label = compact ? panel.querySelector('[data-draft]') : desktop;
            if (!label) return;
            const root = label.closest('nav > div');
            const button = root?.querySelector(':scope > button');
            if (button && button.nextElementSibling.style.display === 'none') button.click();
            const details = label.closest('details');
            if (details) details.open = true;
            setTimeout(() => {
                for (let el = label.parentElement; el && el !== document.body; el = el.parentElement) {
                    if (el.scrollHeight > el.clientHeight && getComputedStyle(el).overflowY === 'auto') {
                        el.scrollTop += label.getBoundingClientRect().top - el.getBoundingClientRect().top - 60;
                    }
                }
            }, 300);
        };
    </script>
</body>
</html>
