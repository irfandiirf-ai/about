/**
 * Admin Dashboard Interactive Controller
 */

(function () {
    'use strict';

    const root = document.documentElement;
    const themeToggle = document.getElementById('themeToggle');
    const mobileSidebarBtn = document.getElementById('mobileSidebarBtn');
    const adminSidebar = document.getElementById('adminSidebar');

    // Theme toggle synced with public site
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            try {
                localStorage.setItem('portfolio_theme', next);
            } catch (e) {}
        });
    }

    // Mobile sidebar toggle
    if (mobileSidebarBtn && adminSidebar) {
        mobileSidebarBtn.addEventListener('click', () => {
            adminSidebar.classList.toggle('is-open');
        });
    }

    // Custom project category toggle
    const categorySelect = document.getElementById('projectCategorySelect');
    const customCategoryGroup = document.getElementById('customCategoryGroup');
    if (categorySelect && customCategoryGroup) {
        categorySelect.addEventListener('change', () => {
            customCategoryGroup.hidden = categorySelect.value !== '__custom__';
        });
    }

    // Populate CRUD Form for Editing
    document.querySelectorAll('[data-edit-form]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const formId = btn.getAttribute('data-edit-form');
            const editTitle = btn.getAttribute('data-edit-title') || 'Edit Record';
            const rawPayload = btn.getAttribute('data-payload');
            if (!formId || !rawPayload) return;

            const form = document.getElementById(formId);
            if (!form) return;

            let data = {};
            try {
                data = JSON.parse(rawPayload);
            } catch (e) {
                return;
            }

            // Update card heading & show Cancel Edit button
            const titleEl = document.getElementById(formId + 'Title');
            if (titleEl) titleEl.textContent = editTitle;

            const resetBtn = document.getElementById('resetFormBtn');
            if (resetBtn) resetBtn.hidden = false;

            // Populate matching fields
            Object.keys(data).forEach((key) => {
                const field = form.elements.namedItem(key);
                if (!field) return;

                if (field.type === 'checkbox') {
                    field.checked = Number(data[key]) === 1;
                } else if (field.tagName === 'SELECT' && key === 'category') {
                    const optionExists = Array.from(field.options).some((opt) => opt.value === data[key]);
                    if (optionExists) {
                        field.value = data[key];
                        if (customCategoryGroup) customCategoryGroup.hidden = true;
                    } else {
                        field.value = '__custom__';
                        if (customCategoryGroup) customCategoryGroup.hidden = false;
                        const customField = form.elements.namedItem('custom_category');
                        if (customField) customField.value = data[key];
                    }
                } else if (field.type !== 'file') {
                    field.value = data[key] ?? '';
                }
            });

            const formCard = document.getElementById('formCard');
            if (formCard) {
                formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    // Global reset helper
    window.resetCrudForm = function (formId, defaultTitle) {
        const form = document.getElementById(formId);
        if (!form) return;
        form.reset();
        const idField = form.elements.namedItem('id');
        if (idField) idField.value = '0';

        const titleEl = document.getElementById(formId + 'Title');
        if (titleEl && defaultTitle) titleEl.textContent = defaultTitle;

        const resetBtn = document.getElementById('resetFormBtn');
        if (resetBtn) resetBtn.hidden = true;

        if (customCategoryGroup) customCategoryGroup.hidden = true;
    };

    // Varied slow border animation per admin card/button
    const hbgAnims = ['hbgOrbit', 'hbgDiagonal', 'hbgSweep'];
    document
        .querySelectorAll('.glass-card, .glass-surface, .btn, .icon-glass-btn, .admin-list-item, .login-card')
        .forEach((el, idx) => {
            el.style.setProperty('--hbg-anim', hbgAnims[(idx * 5 + idx) % hbgAnims.length]);
            el.style.setProperty('--hbg-dur', (10.5 + ((idx * 3.3) % 8.5)).toFixed(2) + 's');
            el.style.setProperty('--hbg-delay', (-1 * ((idx * 2.7 + 0.9) % 14)).toFixed(2) + 's');
            el.style.setProperty('--hbg-dir', idx % 2 === 0 ? 'normal' : 'reverse');
        });
})();
