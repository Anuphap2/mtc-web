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
