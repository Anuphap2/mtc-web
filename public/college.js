(() => {
    document.documentElement.classList.add('site-enhanced');
    const find = document.querySelector('#site-search');
    const input = find.querySelector('input');
    const matches = find.querySelector('#matches');
    let timer, task;
    document.querySelector('.find-open')?.addEventListener('click', () => {
        find.showModal();
        input.focus();
    });
    document.querySelectorAll('[data-dismiss]').forEach(button => {
        button.onclick = () => button.closest('dialog').close();
    });
    document.querySelectorAll('.site-dialog, .zoom-box').forEach(dialog => {
        dialog.addEventListener('click', e => {
            const box = dialog.getBoundingClientRect();
            if (e.clientX < box.left || e.clientX > box.right || e.clientY < box.top || e.clientY > box.bottom) dialog.close();
        });
    });
    function cancel() {
        clearTimeout(timer);
        task?.abort();
    }
    find.addEventListener('close', cancel);
    find.addEventListener('focusin', e => {
        if (e.target === input && input.value.trim()) input.dispatchEvent(new Event('input'));
    });
    input.addEventListener('input', () => {
        cancel();
        matches.replaceChildren();
        const term = input.value.trim();
        if (!term) return;
        matches.textContent = 'กำลังค้นหา…';
        timer = setTimeout(async () => {
            const controller = task = new AbortController();
            try {
                const url = new URL(matches.dataset.url);
                url.searchParams.set('q', term);
                const response = await fetch(url, {signal:controller.signal, headers:{Accept:'application/json'}});
                if (!response.ok) throw Error();
                const rows = await response.json();
                if (controller.signal.aborted) return;
                matches.replaceChildren();
                if (!rows.length) matches.textContent = 'ไม่พบข้อมูล ลองใช้คำสั้นลงหรือเปลี่ยนคำค้น';
                for (const row of rows) {
                    const target = new URL(row.url, location.origin);
                    if (!['http:', 'https:'].includes(target.protocol)) continue;
                    const a = document.createElement('a');
                    a.href = target.href;
                    const group = document.createElement('small');
                    group.textContent = row.group;
                    a.append(group, row.title);
                    a.onclick = () => {
                        find.close();
                        if (target.pathname === location.pathname && target.hash === location.hash) {
                            requestAnimationFrame(showCourse);
                        }
                    };
                    matches.append(a);
                }
            } catch {
                if (!controller.signal.aborted) matches.textContent = 'โหลดผลลัพธ์ไม่ได้ กดค้นหาเพื่อดูข่าวทั้งหมดที่เกี่ยวข้อง';
            }
        }, 280);
    });
    find.addEventListener('submit', e => {
        if (!input.value.trim()) e.preventDefault();
    });
    document.querySelector('.mobile-dock [href="#menu"]').onclick = e => {
        e.preventDefault();
        document.querySelector('.site-more button').click();
    };
    const top = document.querySelector('#back-top');
    top.onclick = () => window.scrollTo({top:0});
    const meter = document.querySelector('#reading-meter');
    const reader = document.querySelector('.reader');
    function progress() {
        top.hidden = scrollY < 680;
        if (meter) meter.style.transform = 'scaleX(' + Math.min(1, scrollY / Math.max(1, reader.offsetTop + reader.offsetHeight - innerHeight)) + ')';
    }
    window.addEventListener('scroll',progress,{passive:true});
    progress();

    const courses = document.querySelector('.courses');
    const expand = document.querySelector('[data-expand]');
    const cards = [...document.querySelectorAll('[data-course]')];
    function toggleCourses(open) {
        courses.classList.toggle('expanded', open);
        expand.setAttribute('aria-expanded', open);
        expand.textContent = open ? 'แสดงน้อยลง' : 'ดูทั้งหมด ' + cards.length + ' สาขา';
    }
    if (expand) {
        toggleCourses(courses.classList.contains('expanded'));
        expand.onclick = () => toggleCourses(!courses.classList.contains('expanded'));
    }
    function showCourse() {
        if (!/^#course-\d+$/.test(location.hash) || !courses) return;
        const card = document.getElementById(location.hash.slice(1));
        if (!card) return;
        if (expand) toggleCourses(true);
        card.scrollIntoView({block:'center'});
        card.focus({preventScroll:true});
    }
    window.addEventListener('hashchange',showCourse);
    showCourse();

    const copy = document.querySelector('[data-copy]');
    if (copy) copy.onclick = async () => {
        try {
            await navigator.clipboard.writeText(copy.dataset.copy);
            copy.textContent = 'คัดลอกแล้ว';
            setTimeout(() => copy.textContent = 'คัดลอกลิงก์', 2000);
        } catch { window.prompt('คัดลอกลิงก์ข่าว',copy.dataset.copy); }
    };
    const pdf = document.querySelector('[data-pdf]');
    if (pdf) pdf.parentElement.ontoggle = () => {
        if (pdf.parentElement.open && !pdf.getAttribute('src')) pdf.src = pdf.dataset.pdf;
    };
    const zoom = document.querySelector('.zoom-box');
    document.querySelectorAll('.zoom-cover, .article-copy img').forEach(item => {
        if (item.closest('a')) return;
        if (item.tagName === 'IMG') {
            item.tabIndex = 0;
            item.setAttribute('role','button');
            item.setAttribute('aria-label','ขยายภาพ');
            item.onkeydown = e => {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); item.click(); }
            };
        }
        item.onclick = () => {
            const source = item.querySelector('img') || item;
            const image = zoom.querySelector('img');
            image.src = source.src;
            image.alt = source.alt;
            zoom.showModal();
        };
    });

    const observer = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
        for (const entry of entries) if (entry.isIntersecting) {
            entry.target.classList.add('in-view');
            observer.unobserve(entry.target);
        }
    },{rootMargin:'200px'}) : null;
    document.querySelectorAll('.welcome-note').forEach(section => observer ? observer.observe(section) : section.classList.add('in-view'));
    document.querySelectorAll('.image-shell img').forEach(image => {
        observer?.observe(image);
        const loaded = () => image.parentElement.classList.add('loaded');
        image.onload = loaded;
        image.onerror = () => {
            image.removeAttribute('srcset');
            image.onerror = null;
            image.src = '/images/nopic.webp';
            loaded();
        };
        if (image.complete) image.naturalWidth ? loaded() : image.onerror();
    });
})();
