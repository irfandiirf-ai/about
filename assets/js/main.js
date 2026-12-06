/**
 * Irfandi Abdillah — Multi-Page Portfolio
 * Adaptive Notch Nav · 3D Scroll-Stacking Project Deck · Scroll Reveal · Live Timelines
 */

(function () {
    'use strict';

    const root = document.documentElement;
    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const scrollProgressBar = document.getElementById('scrollProgressBar');
    const toastEl = document.getElementById('toastNotification');
    let toastTimer = null;

    const clamp01 = (v) => Math.min(1, Math.max(0, v));

    function showToast(message) {
        if (!toastEl) return;
        toastEl.textContent = message;
        toastEl.hidden = false;
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toastEl.hidden = true;
        }, 2400);
    }

    /* ----------------------------------------------------------------------
       1. Theme Mode (Desktop Right Notch & Mobile Island Triggers)
       ---------------------------------------------------------------------- */
    const themeTriggers = document.querySelectorAll('.theme-toggle-trigger, #themeToggle');
    themeTriggers.forEach((btn) => {
        btn.addEventListener('click', () => {
            const current = root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            const next = current === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            try {
                localStorage.setItem('portfolio_theme', next);
            } catch (e) {}
            showToast(next === 'dark' ? 'Dark theme' : 'Light theme');
        });
    });

    /* ----------------------------------------------------------------------
       2. Adaptive Notch Desktop Spring Active Pill (Cross-Page layoutId Feel)
       ---------------------------------------------------------------------- */
    const notchDesktopNav = document.getElementById('notchDesktopNav');
    const notchActivePill = document.getElementById('notchActivePill');

    if (notchDesktopNav && notchActivePill) {
        const items = Array.from(notchDesktopNav.querySelectorAll('.notch-item'));
        const activeItem = notchDesktopNav.querySelector('.notch-item.is-active') || items[0];

        function placePill(targetEl, immediate = false) {
            if (!targetEl) return;
            const left = targetEl.offsetLeft;
            const width = targetEl.offsetWidth;

            if (immediate) {
                notchActivePill.style.transition = 'none';
            }
            notchActivePill.style.width = `${width}px`;
            notchActivePill.style.transform = `translate3d(${left}px, 0, 0)`;
            notchActivePill.style.opacity = '1';

            if (immediate) {
                void notchActivePill.offsetWidth;
                notchActivePill.style.transition = '';
            }
        }

        if (activeItem) {
            let animatedFromPrev = false;
            try {
                const rawPrev = sessionStorage.getItem('notch_prev_pill');
                if (rawPrev && !prefersReducedMotion) {
                    const prev = JSON.parse(rawPrev);
                    sessionStorage.removeItem('notch_prev_pill');
                    if (typeof prev.left === 'number' && typeof prev.width === 'number') {
                        notchActivePill.style.transition = 'none';
                        notchActivePill.style.width = `${prev.width}px`;
                        notchActivePill.style.transform = `translate3d(${prev.left}px, 0, 0)`;
                        notchActivePill.style.opacity = '1';
                        void notchActivePill.offsetWidth;
                        notchActivePill.style.transition = '';
                        requestAnimationFrame(() => placePill(activeItem, false));
                        animatedFromPrev = true;
                    }
                }
            } catch (e) {}

            if (!animatedFromPrev) {
                placePill(activeItem, true);
            }
        }

        items.forEach((item) => {
            item.addEventListener('click', () => {
                if (activeItem) {
                    try {
                        sessionStorage.setItem(
                            'notch_prev_pill',
                            JSON.stringify({
                                left: activeItem.offsetLeft,
                                width: activeItem.offsetWidth,
                            })
                        );
                    } catch (e) {}
                }
            });
        });

        window.addEventListener('resize', () => {
            if (activeItem) placePill(activeItem, true);
        });
    }

    /* ----------------------------------------------------------------------
       3. Adaptive Notch Tablet & Mobile Island Dropdown Drawer
       ---------------------------------------------------------------------- */
    const compactIsland = document.getElementById('notchCompactIsland');
    const dropdownTrigger = document.getElementById('notchDropdownTrigger');
    const notchBackdrop = document.getElementById('notchBackdrop');

    function setNotchDropdown(open) {
        if (!compactIsland || !dropdownTrigger) return;
        compactIsland.classList.toggle('is-open', open);
        dropdownTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (notchBackdrop) {
            notchBackdrop.classList.toggle('is-open', open);
        }
    }

    if (compactIsland && dropdownTrigger) {
        dropdownTrigger.addEventListener('click', () => {
            const isOpen = compactIsland.classList.contains('is-open');
            setNotchDropdown(!isOpen);
        });

        if (notchBackdrop) {
            notchBackdrop.addEventListener('click', () => setNotchDropdown(false));
        }

        document.addEventListener('mousedown', (e) => {
            if (compactIsland.classList.contains('is-open') && !compactIsland.contains(e.target)) {
                setNotchDropdown(false);
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                setNotchDropdown(false);
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1280) {
                setNotchDropdown(false);
            }
        });
    }

    /* ----------------------------------------------------------------------
       4. Viewport Scroll Reveal Animations
       ---------------------------------------------------------------------- */
    const scrollElements = document.querySelectorAll('[data-scroll], .reveal-up, .reveal-left, .reveal-right');

    if (!prefersReducedMotion && 'IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                    } else if (entry.boundingClientRect.top > window.innerHeight * 0.96) {
                        entry.target.classList.remove('is-visible');
                    }
                });
            },
            {
                threshold: 0.1,
                rootMargin: '0px 0px -36px 0px',
            }
        );

        scrollElements.forEach((el) => revealObserver.observe(el));
    } else {
        scrollElements.forEach((el) => el.classList.add('is-visible'));
    }

    /* ----------------------------------------------------------------------
       5. 3D Scroll-Stacking Project Deck (Critically-Damped Spring Physics)
          Matches scroll-stacking-cards.tsx:
          stiffness: 380, damping: 48, mass: 0.35, ENTER: 0.72
       ---------------------------------------------------------------------- */
    const deckSections = Array.from(document.querySelectorAll('[data-project-deck]'));
    const ENTER = 0.72;
    const STIFFNESS = 380;
    const DAMPING = 48;
    const MASS = 0.35;

    const easeOutCubic = (t) => 1 - Math.pow(1 - t, 3);

    const deckStates = deckSections.map((section) => {
        const cards = Array.from(section.querySelectorAll('[data-deck-card]')).map((el) => ({
            el,
            dimEl: el.querySelector('.deck-card-dim'),
        }));

        const measureTarget = () => {
            const rect = section.getBoundingClientRect();
            const scrollable = Math.max(1, section.offsetHeight - window.innerHeight);
            return clamp01(-rect.top / scrollable);
        };

        const initial = measureTarget();
        return {
            section,
            cards,
            count: cards.length,
            target: initial,
            current: initial,
            velocity: 0,
            measureTarget,
        };
    });

    function applyDeckTransforms(deck, v) {
        const { cards, count } = deck;
        if (count === 0) return;

        const span = Math.max(1, count - 1);
        const arrivedList = new Array(count);
        for (let j = 0; j < count; j++) {
            arrivedList[j] = j <= 0 ? 1 : easeOutCubic(clamp01((v * span - (j - 1)) / ENTER));
        }

        for (let i = 0; i < count; i++) {
            const arr = arrivedList[i];
            let n = 0;
            for (let j = i + 1; j < count; j++) {
                n += arrivedList[j];
            }
            const ab = Math.min(3, n);
            const { el, dimEl } = cards[i];

            if (prefersReducedMotion) {
                const stillY = arr >= 0.5 ? 0 : 110;
                el.style.transform = `translate3d(0, ${stillY}svh, 0)`;
                el.style.filter = 'none';
                el.style.pointerEvents = arr >= 0.5 ? 'auto' : 'none';
                if (dimEl) dimEl.style.opacity = '0';
            } else {
                const y = (1 - arr) * 108 - ab * 5;
                const rotateX = -(1 - arr) * 30 + ab * 5;
                const scale = 0.9 + 0.1 * arr - ab * 0.05;
                const blur = Math.pow(1 - arr, 2) * 12 + ab * 1.1;
                const dim = ab * 0.15;

                el.style.transform = `translate3d(0, ${y.toFixed(3)}svh, 0) rotateX(${rotateX.toFixed(3)}deg) scale(${scale.toFixed(4)})`;
                el.style.filter = blur > 0.04 ? `blur(${blur.toFixed(2)}px)` : 'none';
                el.style.pointerEvents = arr > 0.08 ? 'auto' : 'none';
                if (dimEl) {
                    dimEl.style.opacity = dim.toFixed(3);
                }
            }
        }
    }

    let deckRafId = null;
    let lastDeckTime = 0;

    function tickDecks(now) {
        const rawDt = lastDeckTime ? (now - lastDeckTime) / 1000 : 1 / 60;
        lastDeckTime = now;
        const totalDt = Math.min(0.05, Math.max(0.001, rawDt));
        // Sub-step physics at <= 8ms for unconditional spring stability
        const steps = Math.max(1, Math.ceil(totalDt / 0.008));
        const subDt = totalDt / steps;

        let needsMoreFrames = false;

        deckStates.forEach((deck) => {
            deck.target = deck.measureTarget();

            if (prefersReducedMotion) {
                deck.current = deck.target;
                deck.velocity = 0;
                applyDeckTransforms(deck, deck.current);
                return;
            }

            for (let s = 0; s < steps; s++) {
                const displacement = deck.current - deck.target;
                const springForce = -STIFFNESS * displacement;
                const dampingForce = -DAMPING * deck.velocity;
                const accel = (springForce + dampingForce) / MASS;
                deck.velocity += accel * subDt;
                deck.current += deck.velocity * subDt;
            }

            deck.current = clamp01(deck.current);

            if (Math.abs(deck.target - deck.current) < 0.00015 && Math.abs(deck.velocity) < 0.0005) {
                deck.current = deck.target;
                deck.velocity = 0;
            } else {
                needsMoreFrames = true;
            }

            applyDeckTransforms(deck, deck.current);
        });

        if (needsMoreFrames) {
            deckRafId = requestAnimationFrame(tickDecks);
        } else {
            deckRafId = null;
            lastDeckTime = 0;
        }
    }

    function wakeDecks() {
        if (deckStates.length === 0) return;
        if (!deckRafId) {
            deckRafId = requestAnimationFrame(tickDecks);
        }
    }

    // Initial synchronous render so first card stands crisp immediately
    deckStates.forEach((deck) => applyDeckTransforms(deck, deck.current));

    /* ----------------------------------------------------------------------
       6. Continuous Scroll Engine (Progress Bar, Parallax & Live Timelines)
       ---------------------------------------------------------------------- */
    const parallaxNodes = Array.from(document.querySelectorAll('[data-parallax]'));
    const timelines = Array.from(document.querySelectorAll('[data-timeline]'));
    let scrollTicking = false;

    function updateContinuousScroll() {
        scrollTicking = false;
        const scrollTop = window.scrollY || document.documentElement.scrollTop;
        const viewportH = window.innerHeight;
        const docHeight = document.documentElement.scrollHeight - viewportH;

        document.body.classList.toggle('is-scrolled', scrollTop > 20);

        if (scrollProgressBar) {
            const pct = docHeight > 0 ? Math.min(100, Math.max(0, (scrollTop / docHeight) * 100)) : 0;
            scrollProgressBar.style.width = `${pct}%`;
        }

        if (prefersReducedMotion) return;

        parallaxNodes.forEach((node) => {
            const factor = parseFloat(node.getAttribute('data-parallax') || '0');
            if (!Number.isNaN(factor)) {
                node.style.transform = `translate3d(0, ${scrollTop * factor}px, 0)`;
            }
        });

        const triggerPoint = viewportH * 0.68;
        timelines.forEach((track) => {
            const rect = track.getBoundingClientRect();
            const fillEl = track.querySelector('.timeline-line-fill');
            const items = track.querySelectorAll('.timeline-item');
            const totalHeight = Math.max(1, rect.height - 20);
            const progressed = Math.min(totalHeight, Math.max(0, triggerPoint - rect.top));
            const pct = (progressed / totalHeight) * 100;

            if (fillEl) {
                fillEl.style.height = `${pct}%`;
            }

            items.forEach((item) => {
                const itemRect = item.getBoundingClientRect();
                item.classList.toggle('is-active-node', itemRect.top < triggerPoint);
            });
        });
    }

    function onScroll() {
        wakeDecks();
        if (!scrollTicking) {
            scrollTicking = true;
            requestAnimationFrame(updateContinuousScroll);
        }
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
    updateContinuousScroll();

    /* ----------------------------------------------------------------------
       7. Sliding Category Filter Tabs
       ---------------------------------------------------------------------- */
    const filterTabsContainer = document.getElementById('projectFilterTabs');
    const pillIndicator = document.getElementById('slidingPillIndicator');
    const projectsGrid = document.getElementById('projectsGrid');

    function updatePillPosition(activeBtn) {
        if (!pillIndicator || !activeBtn || window.innerWidth <= 640) return;
        const offsetLeft = activeBtn.offsetLeft;
        const width = activeBtn.offsetWidth;
        pillIndicator.style.width = `${width}px`;
        pillIndicator.style.transform = `translate3d(${offsetLeft - 4.8}px, 0, 0)`;
    }

    if (filterTabsContainer && projectsGrid) {
        const tabs = Array.from(filterTabsContainer.querySelectorAll('.filter-tab'));
        const cards = Array.from(projectsGrid.querySelectorAll('.project-card'));

        const initialActive = filterTabsContainer.querySelector('.filter-tab.active');
        if (initialActive) {
            requestAnimationFrame(() => updatePillPosition(initialActive));
        }

        window.addEventListener('resize', () => {
            const currentActive = filterTabsContainer.querySelector('.filter-tab.active');
            if (currentActive) updatePillPosition(currentActive);
        });

        tabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                const selectedCategory = tab.getAttribute('data-filter') || 'all';

                tabs.forEach((t) => {
                    const isSelected = t === tab;
                    t.classList.toggle('active', isSelected);
                    t.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                });

                updatePillPosition(tab);

                let visibleIndex = 0;
                cards.forEach((card) => {
                    const cardCategory = card.getAttribute('data-category') || '';
                    const match = selectedCategory === 'all' || cardCategory === selectedCategory;

                    card.classList.remove('slide-in-anim');
                    if (match) {
                        card.classList.remove('is-hidden');
                        card.classList.add('is-visible');
                        card.style.animationDelay = `${visibleIndex * 50}ms`;
                        void card.offsetWidth;
                        card.classList.add('slide-in-anim');
                        visibleIndex++;
                    } else {
                        card.classList.add('is-hidden');
                    }
                });
            });
        });
    }

    /* ----------------------------------------------------------------------
       8. Copy to Clipboard
       ---------------------------------------------------------------------- */
    document.querySelectorAll('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const value = btn.getAttribute('data-copy') || '';
            if (!value) return;

            try {
                await navigator.clipboard.writeText(value);
                showToast('Copied to clipboard');
            } catch (err) {
                const tempInput = document.createElement('textarea');
                tempInput.value = value;
                document.body.appendChild(tempInput);
                tempInput.select();
                document.execCommand('copy');
                document.body.removeChild(tempInput);
                showToast('Copied to clipboard');
            }
        });
    });

    /* ----------------------------------------------------------------------
       9. Contact Form AJAX
       ---------------------------------------------------------------------- */
    const contactForm = document.getElementById('contactForm');
    const contactAlert = document.getElementById('contactAlert');
    const contactSubmitBtn = document.getElementById('contactSubmitBtn');

    if (contactForm && contactAlert && contactSubmitBtn) {
        contactForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            contactAlert.hidden = true;
            contactSubmitBtn.disabled = true;

            const formData = new FormData(contactForm);
            const payload = Object.fromEntries(formData.entries());

            try {
                const res = await fetch('api/contact.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();

                contactAlert.hidden = false;
                if (res.ok && data.ok) {
                    contactAlert.className = 'form-alert is-success';
                    contactAlert.textContent = data.message;
                    contactForm.reset();
                    showToast('Message sent');
                } else {
                    contactAlert.className = 'form-alert is-error';
                    contactAlert.textContent = data.message || 'Could not send message.';
                }
            } catch (err) {
                contactAlert.hidden = false;
                contactAlert.className = 'form-alert is-error';
                contactAlert.textContent = 'Connection error. Please email directly.';
            } finally {
                contactSubmitBtn.disabled = false;
            }
        });
    }

    /* ----------------------------------------------------------------------
       10. Live Font Switcher Popover (5 Alternative Font Pairings)
       ---------------------------------------------------------------------- */
    const fontTriggers = document.querySelectorAll('.font-picker-trigger');
    const fontPopover = document.getElementById('fontPickerPopover');
    const fontOptionBtns = document.querySelectorAll('[data-font-choice]');

    function syncActiveFontUI() {
        const currentFont = root.getAttribute('data-font') || 'editorial';
        fontOptionBtns.forEach((btn) => {
            btn.classList.toggle('is-active', btn.getAttribute('data-font-choice') === currentFont);
        });
    }

    if (fontTriggers.length > 0 && fontPopover) {
        syncActiveFontUI();

        fontTriggers.forEach((trigger) => {
            trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                const willOpen = fontPopover.hidden;
                fontPopover.hidden = !willOpen;
                if (willOpen) syncActiveFontUI();
            });
        });

        fontOptionBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const chosen = btn.getAttribute('data-font-choice') || 'editorial';
                const labelEl = btn.querySelector('strong');
                root.setAttribute('data-font', chosen);
                try {
                    localStorage.setItem('portfolio_font', chosen);
                } catch (e) {}
                syncActiveFontUI();
                fontPopover.hidden = true;

                // Re-measure sliding pills after font metrics update
                requestAnimationFrame(() => window.dispatchEvent(new Event('resize')));

                if (labelEl) {
                    showToast('Font: ' + labelEl.textContent);
                }
            });
        });

        document.addEventListener('mousedown', (e) => {
            if (!fontPopover.hidden && !fontPopover.contains(e.target) && !e.target.closest('.font-picker-trigger')) {
                fontPopover.hidden = true;
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !fontPopover.hidden) {
                fontPopover.hidden = true;
            }
        });
    }

    /* ----------------------------------------------------------------------
       11. Full-Page PDF Canvas Renderer (No Scrollbar, No Browser Chrome)
       ---------------------------------------------------------------------- */
    const PDFJS_CDN = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
    const PDFJS_WORKER = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    let pdfJsPromise = null;

    const loadPdfJs = () => {
        if (window.pdfjsLib) {
            return Promise.resolve(window.pdfjsLib);
        }
        if (pdfJsPromise) {
            return pdfJsPromise;
        }
        pdfJsPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = PDFJS_CDN;
            script.async = true;
            script.onload = () => {
                if (window.pdfjsLib) {
                    window.pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS_WORKER;
                    resolve(window.pdfjsLib);
                } else {
                    reject(new Error('pdfjsLib unavailable'));
                }
            };
            script.onerror = reject;
            document.head.appendChild(script);
        });
        return pdfJsPromise;
    };

    const pdfCanvases = Array.from(document.querySelectorAll('canvas[data-pdf-src]'));
    if (pdfCanvases.length > 0) {
        loadPdfJs()
            .then(async (pdfjsLib) => {
                const dpr = Math.min(window.devicePixelRatio || 1, 2);

                await Promise.all(
                    pdfCanvases.map(async (canvas) => {
                        const url = canvas.getAttribute('data-pdf-src');
                        if (!url) return;

                        try {
                            const pdf = await pdfjsLib.getDocument(url).promise;
                            const page = await pdf.getPage(1);
                            const baseViewport = page.getViewport({ scale: 1 });
                            const targetWidth = Math.max(canvas.clientWidth || 640, 480);
                            const scale = (targetWidth / baseViewport.width) * dpr;
                            const viewport = page.getViewport({ scale });

                            canvas.width = Math.floor(viewport.width);
                            canvas.height = Math.floor(viewport.height);

                            const ctx = canvas.getContext('2d', { alpha: false });
                            if (!ctx) return;

                            ctx.fillStyle = '#ffffff';
                            ctx.fillRect(0, 0, canvas.width, canvas.height);

                            await page.render({
                                canvasContext: ctx,
                                viewport,
                            }).promise;
                        } catch (err) {
                            // Keep blank white canvas if a single file fails
                        }
                    })
                );
            })
            .catch(() => {
                // Fallback if offline: replace canvas with clean non-scrollable embed
                pdfCanvases.forEach((canvas) => {
                    const url = canvas.getAttribute('data-pdf-src');
                    if (!url || !canvas.parentNode) return;
                    const obj = document.createElement('iframe');
                    obj.src = url + '#toolbar=0&navpanes=0&scrollbar=0&view=Fit';
                    obj.className = canvas.className;
                    obj.style.border = '0';
                    obj.style.aspectRatio = '1.414 / 1';
                    canvas.parentNode.replaceChild(obj, canvas);
                });
            });
    }

    /* ----------------------------------------------------------------------
       11b. In-Page PDF Preview Modal (with "x" Close Button)
       ---------------------------------------------------------------------- */
    const pdfModal = document.getElementById('pdfPreviewModal');
    const pdfModalTitle = document.getElementById('pdfModalTitle');
    const pdfModalMeta = document.getElementById('pdfModalMeta');
    const pdfModalExternal = document.getElementById('pdfModalExternal');
    const pdfModalClose = document.getElementById('pdfModalClose');
    const pdfModalStatus = document.getElementById('pdfModalStatus');
    const pdfModalPages = document.getElementById('pdfModalPages');

    if (pdfModal && pdfModalPages) {
        let activeRenderId = 0;

        const closePdfModal = () => {
            activeRenderId += 1;
            pdfModal.hidden = true;
            document.body.style.overflow = '';
            pdfModalPages.innerHTML = '';
        };

        const openPdfModal = async (url, title) => {
            if (!url) return;
            const renderId = ++activeRenderId;

            if (pdfModalTitle) pdfModalTitle.textContent = title || 'PDF Preview';
            if (pdfModalMeta) pdfModalMeta.textContent = '';
            if (pdfModalExternal) pdfModalExternal.href = url;
            if (pdfModalStatus) {
                pdfModalStatus.textContent = 'Loading PDF preview...';
                pdfModalStatus.hidden = false;
            }
            pdfModalPages.innerHTML = '';
            pdfModal.hidden = false;
            document.body.style.overflow = 'hidden';

            try {
                const pdfjsLib = await loadPdfJs();
                if (renderId !== activeRenderId) return;

                const pdf = await pdfjsLib.getDocument(url).promise;
                if (renderId !== activeRenderId) return;

                const totalPages = pdf.numPages || 1;
                if (pdfModalMeta) {
                    pdfModalMeta.textContent = totalPages === 1 ? '1 page' : `${totalPages} pages`;
                }
                if (pdfModalStatus) pdfModalStatus.hidden = true;

                const dpr = Math.min(window.devicePixelRatio || 1, 2);
                const containerWidth = Math.max((pdfModalPages.clientWidth || 820) - 8, 320);

                for (let pageNum = 1; pageNum <= totalPages; pageNum++) {
                    if (renderId !== activeRenderId) return;
                    const page = await pdf.getPage(pageNum);
                    const baseViewport = page.getViewport({ scale: 1 });
                    const scale = (containerWidth / baseViewport.width) * dpr;
                    const viewport = page.getViewport({ scale });

                    const canvas = document.createElement('canvas');
                    canvas.className = 'pdf-modal-canvas';
                    canvas.width = Math.floor(viewport.width);
                    canvas.height = Math.floor(viewport.height);
                    pdfModalPages.appendChild(canvas);

                    const ctx = canvas.getContext('2d', { alpha: false });
                    if (!ctx) continue;
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, canvas.width, canvas.height);

                    await page.render({ canvasContext: ctx, viewport }).promise;
                }
            } catch (err) {
                if (renderId !== activeRenderId) return;
                if (pdfModalStatus) pdfModalStatus.hidden = true;
                const iframe = document.createElement('iframe');
                iframe.src = url + '#toolbar=0&navpanes=0';
                iframe.className = 'pdf-modal-fallback';
                iframe.title = title || 'PDF Preview';
                pdfModalPages.appendChild(iframe);
            }
        };

        document.addEventListener('click', (e) => {
            const trigger = e.target.closest('a[data-pdf-preview]');
            if (!trigger) return;
            const href = trigger.getAttribute('href');
            if (!href) return;
            e.preventDefault();
            const title = trigger.getAttribute('data-pdf-title') || trigger.textContent.trim();
            openPdfModal(href, title);
        });

        if (pdfModalClose) {
            pdfModalClose.addEventListener('click', closePdfModal);
        }

        pdfModal.addEventListener('click', (e) => {
            if (e.target === pdfModal) {
                closePdfModal();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !pdfModal.hidden) {
                closePdfModal();
            }
        });
    }

    /* ----------------------------------------------------------------------
       11c. Product Packaging Gallery Switcher & Image Lightbox
       ---------------------------------------------------------------------- */
    const lightboxModal = document.getElementById('imageLightboxModal');
    const lightboxImg = document.getElementById('imageLightboxImg');
    const lightboxTitle = document.getElementById('imageLightboxTitle');
    const lightboxClose = document.getElementById('imageLightboxClose');

    const closeLightbox = () => {
        if (!lightboxModal) return;
        lightboxModal.hidden = true;
        if (lightboxImg) lightboxImg.src = '';
        document.body.style.overflow = '';
    };

    document.addEventListener('click', (e) => {
        const thumbBtn = e.target.closest('[data-packaging-thumb]');
        if (thumbBtn) {
            const card = thumbBtn.closest('.project-packaging-card');
            const newSrc = thumbBtn.getAttribute('data-packaging-thumb');
            if (card && newSrc) {
                const stageImg = card.querySelector('.packaging-stage-img');
                const stageTrigger = card.querySelector('.packaging-stage-trigger');
                if (stageImg) stageImg.src = newSrc;
                if (stageTrigger) stageTrigger.setAttribute('data-lightbox-src', newSrc);
                card.querySelectorAll('.packaging-thumb-btn').forEach((b) => b.classList.remove('is-active'));
                thumbBtn.classList.add('is-active');
            }
            return;
        }

        const zoomTrigger = e.target.closest('[data-lightbox-src]');
        if (zoomTrigger && lightboxModal && lightboxImg) {
            const src = zoomTrigger.getAttribute('data-lightbox-src');
            if (!src) return;
            const title = zoomTrigger.getAttribute('data-lightbox-title') || 'Product Photo';
            lightboxImg.src = src;
            lightboxImg.alt = title;
            if (lightboxTitle) lightboxTitle.textContent = title;
            lightboxModal.hidden = false;
            document.body.style.overflow = 'hidden';
        }
    });

    if (lightboxClose) {
        lightboxClose.addEventListener('click', closeLightbox);
    }
    if (lightboxModal) {
        lightboxModal.addEventListener('click', (e) => {
            if (e.target === lightboxModal) closeLightbox();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !lightboxModal.hidden) closeLightbox();
        });
    }

    /* ----------------------------------------------------------------------
       12. Varied Slow Border Orbit Timing Per Element
       ---------------------------------------------------------------------- */
    if (!prefersReducedMotion) {
        const hbgAnims = ['hbgOrbit', 'hbgDiagonal', 'hbgSweep'];
        const hbgEls = document.querySelectorAll(
            '.glass-card, .glass-surface, .btn, .platform-chip-link, .skill-chip, .copy-mini-btn, .icon-glass-btn, .slider-nav-btn, .deck-card-shell, .portrait-box, .ledger-icon-box, .cert-credential-box'
        );
        hbgEls.forEach((el, idx) => {
            const anim = hbgAnims[(idx * 7 + (idx % 3)) % hbgAnims.length];
            const dur = (10.5 + ((idx * 3.7) % 8.5)).toFixed(2) + 's';
            const delay = (-1 * ((idx * 2.9 + 1.1) % 15)).toFixed(2) + 's';
            const dir = idx % 2 === 0 ? 'normal' : 'reverse';
            el.style.setProperty('--hbg-anim', anim);
            el.style.setProperty('--hbg-dur', dur);
            el.style.setProperty('--hbg-delay', delay);
            el.style.setProperty('--hbg-dir', dir);
        });
    }
})();
