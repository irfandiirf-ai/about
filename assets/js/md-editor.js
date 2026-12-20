/**
 * Blog article editor: formatting toolbar, keyboard shortcuts, list
 * continuation, image upload (button, paste, drag & drop), live preview
 * and full-screen mode. It writes Markdown into the textarea, which the
 * server renders with render_markdown().
 */
(function () {
    'use strict';

    const root = document.getElementById('mdEditor');
    if (!root) return;

    const ta = root.querySelector('textarea');
    const preview = document.getElementById('mdPreview');
    const stats = document.getElementById('mdStats');
    const uploadStatus = document.getElementById('mdUploadStatus');
    const fileInput = document.getElementById('mdImageInput');
    const styleSelect = root.querySelector('[data-md-style]');
    const csrf = root.getAttribute('data-csrf') || '';
    const endpoint = window.location.pathname;
    let mode = 'write';
    let previewTimer = null;
    let dirty = false;

    /* ---------- text helpers ---------- */

    // Replace a range while keeping the browser's native undo history.
    function replaceRange(start, end, text, selStart, selEnd) {
        ta.focus();
        ta.setSelectionRange(start, end);
        let ok = false;
        try {
            ok = document.execCommand('insertText', false, text);
        } catch (e) {
            ok = false;
        }
        if (!ok || ta.value.substring(start, start + text.length) !== text) {
            ta.setRangeText(text, start, end, 'end');
        }
        const s = selStart !== undefined ? selStart : start + text.length;
        const en = selEnd !== undefined ? selEnd : s;
        ta.setSelectionRange(s, en);
        ta.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function lineBounds(pos) {
        const v = ta.value;
        const start = v.lastIndexOf('\n', pos - 1) + 1;
        let end = v.indexOf('\n', pos);
        if (end === -1) end = v.length;
        return { start, end };
    }

    // Lines covered by the current selection.
    function selectedLines() {
        const v = ta.value;
        const start = lineBounds(ta.selectionStart).start;
        let endPos = ta.selectionEnd;
        if (endPos > ta.selectionStart && v[endPos - 1] === '\n') endPos--;
        const end = lineBounds(endPos).end;
        return { start, end, lines: v.substring(start, end).split('\n') };
    }

    /* ---------- formatting actions ---------- */

    function toggleWrap(before, after, placeholder) {
        after = after === undefined ? before : after;
        const v = ta.value;
        let s = ta.selectionStart;
        let e = ta.selectionEnd;

        // Keep surrounding spaces outside the markers ("**word** " not "**word **")
        while (e > s && /\s/.test(v[e - 1])) e--;
        while (s < e && /\s/.test(v[s])) s++;
        const sel = v.substring(s, e);

        // Already wrapped: markers just outside the selection
        if (v.substring(s - before.length, s) === before && v.substring(e, e + after.length) === after) {
            replaceRange(s - before.length, e + after.length, sel, s - before.length, e - before.length);
            return;
        }
        // Already wrapped: markers inside the selection
        if (sel.length >= before.length + after.length && sel.startsWith(before) && sel.endsWith(after)) {
            const inner = sel.slice(before.length, sel.length - after.length);
            replaceRange(s, e, inner, s, s + inner.length);
            return;
        }
        const text = sel || placeholder;
        replaceRange(s, e, before + text + after, s + before.length, s + before.length + text.length);
    }

    const listPatterns = {
        ul: /^(\s*)[-*+]\s+(?!\[[ xX]\]\s)/,
        ol: /^(\s*)\d+[.)]\s+/,
        task: /^(\s*)[-*+]\s+\[[ xX]\]\s+/,
        quote: /^(\s*)>\s?/,
    };
    const anyPrefix = /^(\s*)([-*+]\s+\[[ xX]\]\s+|[-*+]\s+|\d+[.)]\s+|>\s?|#{1,6}\s+)/;

    function toggleLinePrefix(kind) {
        const { start, end, lines } = selectedLines();
        const pattern = listPatterns[kind];
        const nonEmpty = lines.filter((l) => l.trim() !== '');
        const allHave = nonEmpty.length > 0 && nonEmpty.every((l) => pattern.test(l));
        let n = 0;
        const out = lines.map((line) => {
            if (line.trim() === '' && lines.length > 1) return line;
            if (allHave) return line.replace(pattern, '$1');
            const body = line.replace(anyPrefix, '$1');
            const indent = (body.match(/^\s*/) || [''])[0];
            const text = body.slice(indent.length);
            n++;
            const prefix = kind === 'ul' ? '- ' : kind === 'ol' ? n + '. ' : kind === 'task' ? '- [ ] ' : '> ';
            return indent + prefix + text;
        });
        const text = out.join('\n');
        replaceRange(start, end, text, start + text.length);
    }

    function setBlockStyle(style) {
        const { start, end, lines } = selectedLines();
        const marks = { p: '', h2: '## ', h3: '### ', h4: '#### ' };
        const out = lines.map((line) => {
            if (line.trim() === '') return line;
            return marks[style] + line.replace(/^\s*#{1,6}\s+/, '').replace(/^-> (.*) <-$/, '$1');
        });
        const text = out.join('\n');
        replaceRange(start, end, text, start + text.length);
    }

    function toggleCenter() {
        const { start, end, lines } = selectedLines();
        const centered = /^->\s?(.*?)\s?<-$/;
        const allCentered = lines.filter((l) => l.trim()).every((l) => centered.test(l.trim()));
        const out = lines.map((line) => {
            if (line.trim() === '') return line;
            if (allCentered) return line.trim().replace(centered, '$1');
            return '-> ' + line.trim() + ' <-';
        });
        const text = out.join('\n');
        replaceRange(start, end, text, start + text.length);
    }

    // Insert a block on its own, separated by blank lines.
    function insertBlock(block, selectFrom, selectLen) {
        const v = ta.value;
        const s = ta.selectionStart;
        const e = ta.selectionEnd;
        const beforeText = v.substring(0, s);
        const afterText = v.substring(e);
        let pre = '';
        if (beforeText.length && !beforeText.endsWith('\n\n')) pre = beforeText.endsWith('\n') ? '\n' : '\n\n';
        let post = '';
        if (!afterText.startsWith('\n\n')) post = afterText.startsWith('\n') ? '\n' : (afterText.length ? '\n\n' : '\n');
        const text = pre + block + post;
        if (selectFrom !== undefined) {
            const a = s + pre.length + selectFrom;
            replaceRange(s, e, text, a, a + selectLen);
        } else {
            replaceRange(s, e, text, s + pre.length + block.length);
        }
    }

    function insertLink() {
        const s = ta.selectionStart;
        const e = ta.selectionEnd;
        const sel = ta.value.substring(s, e).trim();
        const url = window.prompt('Link address (URL):', /^https?:\/\//.test(sel) ? sel : 'https://');
        if (!url || url === 'https://') return;
        const label = sel && !/^https?:\/\//.test(sel) ? sel : 'link text';
        const text = '[' + label + '](' + url.trim() + ')';
        replaceRange(s, e, text, s + 1, s + 1 + label.length);
    }

    function insertYouTube() {
        const url = window.prompt('YouTube video link:', 'https://www.youtube.com/watch?v=');
        if (!url || !/youtu\.?be/.test(url)) return;
        insertBlock(url.trim());
    }

    function insertTable() {
        const block = '| Column 1 | Column 2 | Column 3 |\n| --- | --- | --- |\n| Text | Text | Text |\n| Text | Text | Text |';
        insertBlock(block, 2, 8);
    }

    function insertCodeBlock() {
        const s = ta.selectionStart;
        const e = ta.selectionEnd;
        const sel = ta.value.substring(s, e);
        const body = sel || 'your code here';
        const block = '```\n' + body + '\n```';
        insertBlock(block, 4, body.length);
    }

    /* ---------- image upload ---------- */

    function setUploadStatus(text, isError) {
        uploadStatus.textContent = text;
        uploadStatus.classList.toggle('is-error', !!isError);
    }

    async function uploadImage(file) {
        if (!file || !/^image\//.test(file.type)) return;
        if (file.size > 20 * 1024 * 1024) {
            setUploadStatus('Image is larger than 20 MB.', true);
            return;
        }
        const caption = (file.name || 'image').replace(/\.[^.]+$/, '').replace(/[-_]+/g, ' ').replace(/[\[\]]/g, '');
        const marker = '![Uploading ' + caption + '…]()';
        insertBlock(marker);
        setUploadStatus('Uploading image…');

        const body = new FormData();
        body.append('form_type', 'post_image_upload');
        body.append('csrf_token', csrf);
        body.append('image', file);
        try {
            const res = await fetch(endpoint, { method: 'POST', body, credentials: 'same-origin' });
            const data = await res.json();
            if (!res.ok || !data.url) throw new Error(data.error || 'Upload failed.');
            const idx = ta.value.indexOf(marker);
            const finalText = '![' + caption + '](' + data.url + ')';
            if (idx !== -1) {
                replaceRange(idx, idx + marker.length, finalText, idx + 2, idx + 2 + caption.length);
            }
            setUploadStatus('Image added. Edit the text in [ ] to change its caption.');
        } catch (err) {
            const idx = ta.value.indexOf(marker);
            if (idx !== -1) replaceRange(idx, idx + marker.length, '', idx);
            setUploadStatus(err.message || 'Upload failed.', true);
        }
    }

    fileInput.addEventListener('change', () => {
        Array.from(fileInput.files || []).forEach(uploadImage);
        fileInput.value = '';
    });

    ta.addEventListener('paste', (ev) => {
        const files = Array.from((ev.clipboardData && ev.clipboardData.files) || []).filter((f) => /^image\//.test(f.type));
        if (files.length) {
            ev.preventDefault();
            files.forEach(uploadImage);
        }
    });

    ta.addEventListener('dragover', (ev) => {
        if (ev.dataTransfer && Array.from(ev.dataTransfer.types || []).includes('Files')) {
            ev.preventDefault();
            root.classList.add('is-dragging');
        }
    });
    ta.addEventListener('dragleave', () => root.classList.remove('is-dragging'));
    ta.addEventListener('drop', (ev) => {
        root.classList.remove('is-dragging');
        const files = Array.from((ev.dataTransfer && ev.dataTransfer.files) || []).filter((f) => /^image\//.test(f.type));
        if (files.length) {
            ev.preventDefault();
            ta.focus();
            files.forEach(uploadImage);
        }
    });

    /* ---------- dispatch ---------- */

    const actions = {
        undo: () => { ta.focus(); document.execCommand('undo'); },
        redo: () => { ta.focus(); document.execCommand('redo'); },
        bold: () => toggleWrap('**', '**', 'bold text'),
        italic: () => toggleWrap('*', '*', 'italic text'),
        underline: () => toggleWrap('++', '++', 'underlined text'),
        strike: () => toggleWrap('~~', '~~', 'struck text'),
        highlight: () => toggleWrap('==', '==', 'highlighted text'),
        code: () => toggleWrap('`', '`', 'code'),
        ul: () => toggleLinePrefix('ul'),
        ol: () => toggleLinePrefix('ol'),
        task: () => toggleLinePrefix('task'),
        quote: () => toggleLinePrefix('quote'),
        center: toggleCenter,
        link: insertLink,
        image: () => fileInput.click(),
        youtube: insertYouTube,
        table: insertTable,
        codeblock: insertCodeBlock,
        hr: () => insertBlock('---'),
        fullscreen: toggleFullscreen,
    };

    root.querySelectorAll('[data-md]').forEach((btn) => {
        btn.addEventListener('mousedown', (ev) => ev.preventDefault()); // keep the selection
        btn.addEventListener('click', () => {
            const fn = actions[btn.getAttribute('data-md')];
            if (fn) fn();
        });
    });

    styleSelect.addEventListener('change', () => {
        setBlockStyle(styleSelect.value);
        syncStyleSelect();
    });

    function syncStyleSelect() {
        const { start, end } = lineBounds(ta.selectionStart);
        const line = ta.value.substring(start, end);
        const m = line.match(/^(#{1,6})\s/);
        styleSelect.value = m ? (m[1].length <= 2 ? 'h2' : m[1].length === 3 ? 'h3' : 'h4') : 'p';
    }
    ['keyup', 'click', 'select'].forEach((evt) => ta.addEventListener(evt, syncStyleSelect));

    /* ---------- keyboard ---------- */

    ta.addEventListener('keydown', (ev) => {
        const mod = ev.ctrlKey || ev.metaKey;
        if (mod && !ev.altKey) {
            const k = ev.key.toLowerCase();
            const map = ev.shiftKey ? { x: 'strike', h: 'highlight' } : { b: 'bold', i: 'italic', u: 'underline', k: 'link', e: 'code' };
            if (map[k]) {
                ev.preventDefault();
                actions[map[k]]();
                return;
            }
        }

        if (ev.key === 'Escape' && root.classList.contains('is-fullscreen')) {
            toggleFullscreen();
            return;
        }

        // Enter continues lists and quotes; Enter on an empty item ends the list
        if (ev.key === 'Enter' && !ev.shiftKey && !mod && ta.selectionStart === ta.selectionEnd) {
            const pos = ta.selectionStart;
            const { start } = lineBounds(pos);
            const line = ta.value.substring(start, pos);
            const m = line.match(/^(\s*)([-*+] \[[ xX]\] |[-*+] |(\d+)([.)]) |> )(.*)$/);
            if (!m) return;
            ev.preventDefault();
            if (m[5].trim() === '' && ta.value.substring(pos, lineBounds(pos).end).trim() === '') {
                replaceRange(start, pos, '', start);
                return;
            }
            let marker = m[2];
            if (m[3]) marker = (parseInt(m[3], 10) + 1) + m[4] + ' ';
            else if (/\[[xX]\]/.test(marker)) marker = marker.replace(/\[[xX]\]/, '[ ]');
            replaceRange(pos, pos, '\n' + m[1] + marker);
            return;
        }

        // Tab indents list items
        if (ev.key === 'Tab' && !mod) {
            const { start, end } = lineBounds(ta.selectionStart);
            const line = ta.value.substring(start, end);
            if (/^\s*([-*+]|\d+[.)])\s/.test(line)) {
                ev.preventDefault();
                const pos = ta.selectionStart;
                if (ev.shiftKey) {
                    const cut = line.match(/^ {1,2}/);
                    if (cut) replaceRange(start, start + cut[0].length, '', Math.max(start, pos - cut[0].length));
                } else {
                    replaceRange(start, start, '  ', pos + 2);
                }
            }
        }
    });

    /* ---------- stats, preview, modes ---------- */

    function updateStats() {
        const words = (ta.value.match(/[\p{L}\p{N}][\p{L}\p{N}'’-]*/gu) || []).length;
        const mins = Math.max(1, Math.ceil(words / 200));
        stats.textContent = words + (words === 1 ? ' word' : ' words') + ' · ' + mins + ' min read';
    }

    async function renderPreview() {
        const body = new FormData();
        body.append('form_type', 'post_preview');
        body.append('csrf_token', csrf);
        body.append('content', ta.value);
        try {
            const res = await fetch(endpoint, { method: 'POST', body, credentials: 'same-origin' });
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || 'Preview failed.');
            preview.innerHTML = data.html || '<p class="md-preview-empty">Nothing to preview yet.</p>';
        } catch (err) {
            preview.innerHTML = '';
            const p = document.createElement('p');
            p.className = 'md-preview-empty';
            p.textContent = err.message || 'Preview failed.';
            preview.appendChild(p);
        }
    }

    function schedulePreview() {
        if (mode === 'write') return;
        clearTimeout(previewTimer);
        previewTimer = setTimeout(renderPreview, 350);
    }

    function setMode(next) {
        mode = next;
        root.setAttribute('data-mode', next);
        root.querySelectorAll('[data-md-mode]').forEach((b) => {
            const on = b.getAttribute('data-md-mode') === next;
            b.classList.toggle('is-active', on);
            b.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        preview.hidden = next === 'write';
        ta.hidden = next === 'preview';
        root.querySelectorAll('.md-toolbar [data-md], .md-style-select').forEach((el) => {
            if (el.getAttribute('data-md') !== 'fullscreen') el.disabled = next === 'preview';
        });
        if (next !== 'write') renderPreview();
        if (next !== 'preview') ta.focus();
    }

    root.querySelectorAll('[data-md-mode]').forEach((b) => {
        b.addEventListener('click', () => setMode(b.getAttribute('data-md-mode')));
    });

    function toggleFullscreen() {
        const on = root.classList.toggle('is-fullscreen');
        document.body.classList.toggle('md-fullscreen-open', on);
        if (on && mode === 'write' && window.innerWidth > 900) setMode('split');
        ta.focus();
    }

    ta.addEventListener('input', () => {
        dirty = true;
        updateStats();
        schedulePreview();
    });

    // Warn before leaving with unsaved changes
    const form = ta.form;
    if (form) {
        form.addEventListener('input', () => { dirty = true; });
        form.addEventListener('submit', () => { dirty = false; });
    }
    window.addEventListener('beforeunload', (ev) => {
        if (dirty) {
            ev.preventDefault();
            ev.returnValue = '';
        }
    });

    const helpToggle = document.getElementById('mdHelpToggle');
    const help = document.getElementById('mdHelp');
    helpToggle.addEventListener('click', () => {
        help.hidden = !help.hidden;
        helpToggle.setAttribute('aria-expanded', help.hidden ? 'false' : 'true');
    });

    root.setAttribute('data-mode', 'write');
    updateStats();
})();
