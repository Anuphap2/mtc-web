(() => {
    document.querySelectorAll('[data-photo]').forEach(input => {
        const img = document.getElementById(input.dataset.photo);
        const initial = img.getAttribute('src');
        input.addEventListener('change', () => {
            if (img.src.startsWith('blob:')) URL.revokeObjectURL(img.src);
            const file = input.files[0];
            img.hidden = !file && !initial;
            if (file || initial) img.src = file ? URL.createObjectURL(file) : initial;
        });
    });
    const root = document.querySelector('[data-registry]');
    if (!root) return;
    const form = root.querySelector('#find');
    const result = root.querySelector('[data-results]');
    const count = root.querySelector('[data-count]');
    let timer, controller;
    async function show(url, replace = false) {
        clearTimeout(timer);
        controller?.abort();
        const task = controller = new AbortController();
        root.setAttribute('aria-busy', 'true');
        result.inert = true;
        try {
            const response = await fetch(url, {signal: task.signal});
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (task.signal.aborted) return;
            if (!response.ok || !doc.querySelector('[data-results]')) return location.assign(url);
            result.replaceChildren(...doc.querySelector('[data-results]').childNodes);
            count.textContent = doc.querySelector('[data-count]').textContent;
            history[replace ? 'replaceState' : 'pushState'](null, '', url);
            if (root.getBoundingClientRect().top < 0) root.scrollIntoView();
        } catch (error) {
            if (!task.signal.aborted) location.assign(url);
        } finally {
            if (controller === task) {
                result.inert = false;
                root.removeAttribute('aria-busy');
            }
        }
    }
    function search(replace) {
        const url = new URL(form.action || location.href);
        url.search = new URLSearchParams(new FormData(form));
        show(url, replace);
    }
    form.addEventListener('submit', e => { e.preventDefault(); search(false); });
    form.addEventListener('input', e => {
        if (e.target.type !== 'search' || e.isComposing) return;
        clearTimeout(timer);
        controller?.abort();
        timer = setTimeout(() => search(true), 350);
    });
    root.addEventListener('click', e => {
        const link = e.target.closest('a[data-fetch]');
        if (!link || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
        e.preventDefault();
        show(link.href);
    });
    root.addEventListener('change', e => {
        if (e.target.matches('[data-order]')) return show(e.target.value);
        if (e.target.matches('select')) return search(false);
        const all = root.querySelector('[data-all]');
        if (!all) return;
        const boxes = [...root.querySelectorAll('input[form=bulk]')];
        if (e.target === all) boxes.forEach(box => box.checked = all.checked);
        const n = boxes.filter(box => box.checked).length;
        all.indeterminate = n > 0 && n < boxes.length;
        all.checked = n > 0 && n === boxes.length;
        const button = root.querySelector('#bulk button');
        button.hidden = !n;
        button.textContent = 'ลบที่เลือก (' + n + ')';
    });
    root.addEventListener('submit', e => {
        if (e.target.id !== 'bulk') return;
        const n = root.querySelectorAll('input[form=bulk]:checked').length;
        if (!n || !confirm('ลบข่าวที่เลือก ' + n + ' รายการถาวรหรือไม่?')) e.preventDefault();
    });
    window.addEventListener('popstate', () => location.reload());
})();

// Keep the current selection and only one page of search results in the DOM.
document.querySelectorAll('[data-post-picker]').forEach(picker => {
    const select = picker.querySelector('select');
    const input = picker.querySelector('input');
    const status = picker.querySelector('[role=status]');
    const next = picker.querySelector('[data-next]');
    const previous = picker.querySelector('[data-previous]');
    const retry = picker.querySelector('[data-retry]');
    let task, timer;
    async function load(cursor) {
        task?.abort();
        const request = task = new AbortController();
        const url = new URL(picker.dataset.postPicker, location.origin);
        if (cursor) url.searchParams.set('cursor', cursor);
        url.searchParams.set('q', input.value.trim());
        next.hidden = previous.hidden = retry.hidden = true;
        status.textContent = 'กำลังค้นหา…';
        try {
            const response = await fetch(url, {signal: request.signal, headers: {Accept:'application/json'}});
            if (!response.ok) throw new Error();
            const result = await response.json();
            if (request.signal.aborted) return;
            const current = select.selectedOptions[0];
            const options = [select.options[0]];
            if (current?.value) options.push(current);
            for (const {id, title} of result.items) {
                const path = '/post/' + id;
                if (current?.value === path) continue;
                const option = new Option(title, path);
                const chars = Array.from(title);
                option.dataset.label = chars.length > 36 ? chars.slice(0,36).join('') + '…' : title;
                options.push(option);
            }
            select.replaceChildren(...options);
            select.value = current?.value || '';
            status.textContent = result.items.length ? 'เลือกข่าวจากรายการด้านบน' : 'ไม่พบข่าว ลองเปลี่ยนคำค้น';
            for (const [button, token] of [[previous,result.previous],[next,result.next]]) {
                button.hidden = !token;
                button.onclick = () => load(token);
            }
        } catch (error) {
            if (request.signal.aborted) return;
            status.textContent = 'โหลดรายการข่าวไม่ได้';
            retry.hidden = false;
        }
    }
    retry.onclick = () => load();
    input.addEventListener('input', () => {
        task?.abort();
        clearTimeout(timer);
        select.value = '';
        select.dispatchEvent(new Event('change', {bubbles:true}));
        select.options.length = 1;
        previous.hidden = next.hidden = true;
        timer = setTimeout(() => load(), 300);
    });
    function start() {
        if (!select.disabled && !task) load();
    }
    new MutationObserver(start).observe(select, {attributes:true, attributeFilter:['disabled']});
    start();
});

// Render a draft with the public Blade template. Never send a save action from here.
document.querySelectorAll('.home-studio').forEach(studio => {
    const form = studio.querySelector('form');
    const save = form.querySelector('[value=save]');
    const screen = studio.querySelector('.proof-screen');
    const frame = screen.querySelector('iframe');
    const status = studio.querySelector('.home-proof [role=status]');
    let width = 1280, tab = 'banner', timer, task, ready = false;

    function focusSection() {
        const doc = frame.contentDocument;
        if (!doc) return;
        const section = doc.getElementById('home-' + tab);
        const open = [...form.querySelectorAll('details')].findIndex(el => el.open);
        const course = section?.querySelectorAll('[data-course]')[open];
        doc.documentElement.scrollTop = course ? course.offsetTop - 96 : section?.offsetTop || 0;
    }
    function resize() {
        const scale = Math.min(1, screen.clientWidth / width);
        if (!scale) return;
        frame.style.width = width + 'px';
        frame.style.height = screen.clientHeight / scale + 'px';
        frame.style.transform = 'scale(' + scale + ')';
        frame.style.left = (screen.clientWidth - width * scale) / 2 + 'px';
        requestAnimationFrame(focusSection);
    }
    new ResizeObserver(resize).observe(screen);
    studio.querySelectorAll('[data-width]').forEach(button => button.onclick = () => {
        width = Number(button.dataset.width);
        studio.querySelectorAll('[data-width]').forEach(b => b.setAttribute('aria-pressed', String(b === button)));
        resize();
    });
    form.querySelectorAll('[data-tab]').forEach(button => button.onclick = () => {
        tab = button.dataset.tab;
        focusSection();
    });

    function schedule() {
        task?.abort();
        clearTimeout(timer);
        save.disabled = true;
        ready = false;
        status.classList.remove('problem');
        status.textContent = 'กำลังปรับตัวอย่าง…';
        timer = setTimeout(render, 450);
    }
    async function render() {
        const request = task = new AbortController();
        const data = new FormData(form);
        data.set('action', 'preview');
        try {
            const response = await fetch(form.getAttribute('action'), {
                method: 'POST', body: data, signal: request.signal,
                headers: {Accept: 'application/json'}
            });
            if (response.status === 422) {
                const errors = (await response.json()).errors;
                throw new Error(Object.values(errors)[0][0]);
            }
            if (!response.ok || response.redirected) throw new Error('โหลดตัวอย่างไม่ได้ กรุณารีเฟรชหน้า');
            const html = await response.text();
            if (request.signal.aborted) return;
            const doc = new DOMParser().parseFromString(html, 'text/html');
            if (!doc.querySelector('#home-news')) throw new Error('ไม่พบหน้าเว็บตัวอย่าง');
            doc.querySelectorAll('script,iframe,template').forEach(el => el.remove());
            doc.querySelectorAll('a').forEach(el => el.removeAttribute('href'));
            doc.querySelector('#home-courses [x-show]')?.style.removeProperty('display');
            doc.querySelectorAll('#home-courses button').forEach(el => el.remove());
            doc.querySelectorAll('.campus > img').forEach((image, index) => {
                if (index) image.style.display = 'none';
            });
            frame.onload = () => {
                if (request.signal.aborted) return;
                const preview = frame.contentDocument;
                const photos = preview.querySelectorAll('.campus > img');
                let index = 0;
                preview.querySelectorAll('.campus-nav button').forEach((button, direction) => {
                    button.onclick = () => {
                        photos[index].style.display = 'none';
                        index = (index + (direction ? 1 : -1) + photos.length) % photos.length;
                        photos[index].style.display = 'block';
                        preview.querySelector('.campus-nav [x-text]').textContent = index + 1;
                    };
                });
                focusSection();
                ready = true;
                save.disabled = false;
                status.textContent = 'ตัวอย่างเท่านั้น · กดบันทึกและเผยแพร่เพื่อเปลี่ยนหน้าเว็บ';
            };
            frame.srcdoc = '<!doctype html>' + doc.documentElement.outerHTML;
        } catch (error) {
            if (request.signal.aborted) return;
            status.classList.add('problem');
            status.textContent = error.message + ' · ตัวอย่างยังไม่อัปเดต';
        }
    }
    form.addEventListener('toggle', event => {
        if (event.target.matches('details[open]')) {
            form.querySelectorAll('details[open]').forEach(other => {
                if (other !== event.target) other.open = false;
            });
            focusSection();
        }
    }, true);
    form.addEventListener('draft', schedule);
    form.addEventListener('input', event => {
        if (!event.target.closest('[data-post-picker]')) schedule();
    });
    form.addEventListener('change', event => {
        if (event.target.matches('input[type="file"]')) schedule();
    });
    form.addEventListener('submit', event => {
        if (event.submitter !== save) return;
        if (!ready || !confirm('เผยแพร่หน้าแรกตามตัวอย่างนี้ทันทีหรือไม่?')) event.preventDefault();
    });
    schedule();
});
