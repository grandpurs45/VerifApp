(() => {
    const tabs = Array.from(document.querySelectorAll('[data-showcase]'));
    const select = tab => {
        tabs.forEach(item => {
            const active = item === tab;
            item.setAttribute('aria-selected', String(active)); item.tabIndex = active ? 0 : -1;
            document.getElementById(item.getAttribute('aria-controls')).hidden = !active;
        });
    };
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => select(tab));
        tab.addEventListener('keydown', event => {
            let next;
            if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
            if (event.key === 'ArrowLeft') next = (index + tabs.length - 1) % tabs.length;
            if (event.key === 'Home') next = 0;
            if (event.key === 'End') next = tabs.length - 1;
            if (next !== undefined) { event.preventDefault(); select(tabs[next]); tabs[next].focus(); }
        });
    });
    const dialog = document.getElementById('project-preview');
    document.querySelectorAll('[data-preview]').forEach(button => button.addEventListener('click', () => {
        const source = button.querySelector('img');
        const image = document.getElementById('preview-image');
        image.src = source.src; image.alt = source.alt;
        document.getElementById('preview-title').textContent = button.closest('figure').querySelector('h3').textContent;
        dialog.showModal();
    }));
    document.querySelector('[data-close-preview]')?.addEventListener('click', () => dialog.close());
    dialog?.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
    document.querySelectorAll('.project-mobile-nav a').forEach(link => link.addEventListener('click', () => { link.closest('details').open = false; }));
})();
