/**
 * Blog article editor.
 *
 * Visual mode is a word-processor style editor (contenteditable): bold text
 * looks bold, headings look like headings, and no Markdown symbols are shown.
 * On save the content is converted to Markdown and stored in the textarea,
 * which the server renders with render_markdown(). Markdown mode edits that
 * source directly.
 */
(function () {
    'use strict';

    const root = document.getElementById('mdEditor');
    if (!root) return;

    const ta = document.getElementById('postContent');
    const ed = document.getElementById('wysiwyg');
    const stats = document.getElementById('mdStats');
    const uploadStatus = document.getElementById('mdUploadStatus');
    const fileInput = document.getElementById('mdImageInput');
    const styleSelect = root.querySelector('[data-md-style]');
    const helpToggle = document.getElementById('mdHelpToggle');
    const help = document.getElementById('mdHelp');
    const csrf = root.getAttribute('data-csrf') || '';
    const endpoint = window.location.pathname;
    const form = ta.form;
    let mode = 'visual';
    let dirty = false;
    let savedRange = null;

    /* ======================================================================
       Helpers
       ====================================================================== */

    function exec(cmd, value) {
        return document.execCommand(cmd, false, value === undefined ? null : value);
    }

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));
    }

    function selectionInEditor() {
        const sel = window.getSelection();
        if (!sel || !sel.rangeCount) return null;
        const node = sel.anchorNode;
        return node && ed.contains(node) ? sel : null;
    }

    function closest(node, selector) {
        if (!node) return null;
        const el = node.nodeType === 1 ? node : node.parentElement;
        const found = el ? el.closest(selector) : null;
        return found && ed.contains(found) ? found : null;
    }

    function currentBlock() {
        const sel = selectionInEditor();
        if (!sel) return null;
        return closest(sel.anchorNode, 'p, h1, h2, h3, h4, h5, h6, li, blockquote, pre, figcaption, td, th, div:not(#wysiwyg)');
    }

    function saveRange() {
        const sel = selectionInEditor();
        savedRange = sel ? sel.getRangeAt(0).cloneRange() : null;
    }

    function restoreRange() {
        ed.focus();
        const sel = window.getSelection();
        if (savedRange) {
            sel.removeAllRanges();
            sel.addRange(savedRange);
        } else if (!selectionInEditor()) {
            const r = document.createRange();
            r.selectNodeContents(ed);
            r.collapse(false);
            sel.removeAllRanges();
            sel.addRange(r);
        }
    }

    function placeCaretIn(el, atEnd) {
        const r = document.createRange();
        r.selectNodeContents(el);
        r.collapse(!atEnd);
        const sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(r);
    }

    function changed() {
        dirty = true;
        updateEmptyState();
        updateStats();
    }

    /* ======================================================================
       HTML -> Markdown
       ====================================================================== */

    const BLOCK_TAGS = new Set(['P', 'DIV', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'UL', 'OL', 'LI', 'BLOCKQUOTE',
        'PRE', 'HR', 'TABLE', 'FIGURE', 'SECTION', 'ARTICLE', 'HEADER', 'FOOTER', 'ASIDE']);

    function isBlock(n) {
        return n.nodeType === 1 && BLOCK_TAGS.has(n.tagName);
    }

    function escText(t) {
        return t
            .replace(/\u00a0/g, ' ')
            .replace(/\u200b/g, '')
            .replace(/([\\`*_[\]|])/g, '\\$1')
            .replace(/~~/g, '\\~\\~')
            .replace(/==/g, '\\=\\=')
            .replace(/\+\+/g, '\\+\\+');
    }

    function escAlt(t) {
        return String(t || '').replace(/\s+/g, ' ').trim().replace(/([\\[\]])/g, '\\$1');
    }

    // Wrap inline content in markers, keeping surrounding spaces outside them
    function wrap(marker, inner) {
        const lead = (inner.match(/^\s*/) || [''])[0];
        const trail = (inner.match(/\s*$/) || [''])[0];
        const core = inner.trim();
        if (!core) return inner;
        return lead + marker + core + marker + trail;
    }

    function inl(node) {
        let out = '';
        node.childNodes.forEach((c) => { out += inlNode(c); });
        return out;
    }

    function safeHref(href) {
        href = (href || '').trim();
        if (!/^(https?:\/\/|mailto:|\/|#|uploads\/)/i.test(href)) return '';
        return href.replace(/\s/g, '%20').replace(/\(/g, '%28').replace(/\)/g, '%29');
    }

    function inlNode(c) {
        if (c.nodeType === 3) return escText(c.nodeValue.replace(/[\n\r\t]+/g, ' '));
        if (c.nodeType !== 1) return '';
        if (c.classList.contains('ed-ui')) return '';
        const tag = c.tagName;
        switch (tag) {
            case 'BR':
                return '\n';
            case 'B':
            case 'STRONG':
                return wrap('**', inl(c));
            case 'I':
            case 'EM':
                return wrap('*', inl(c));
            case 'U':
            case 'INS':
                return wrap('++', inl(c));
            case 'S':
            case 'STRIKE':
            case 'DEL':
                return wrap('~~', inl(c));
            case 'MARK':
                return wrap('==', inl(c));
            case 'CODE': {
                const tx = c.textContent.replace(/\u00a0/g, ' ').replace(/\u200b/g, '').replace(/`/g, "'");
                return tx.trim() ? '`' + tx + '`' : tx;
            }
            case 'A': {
                const href = safeHref(c.getAttribute('href'));
                const txt = inl(c).trim();
                if (!href) return inl(c);
                return '[' + (txt || escText(href)) + '](' + href + ')';
            }
            case 'IMG': {
                const src = safeHref(c.getAttribute('src'));
                return src ? '![' + escAlt(c.getAttribute('alt')) + '](' + src + ')' : '';
            }
            case 'SPAN': {
                let s = inl(c);
                const st = c.style;
                if (st.fontWeight === 'bold' || parseInt(st.fontWeight, 10) >= 600) s = wrap('**', s);
                if (st.fontStyle === 'italic') s = wrap('*', s);
                if (/line-through/.test(st.textDecoration)) s = wrap('~~', s);
                if (/underline/.test(st.textDecoration)) s = wrap('++', s);
                return s;
            }
            default:
                return isBlock(c) ? ' ' + inl(c) + ' ' : inl(c);
        }
    }

    function escLineStart(line) {
        return line
            .replace(/^(\s*)(#|>|&gt;)/, '$1\\$2')
            .replace(/^(\s*)([-+])(?=\s|-|>|$)/, '$1\\$2')
            .replace(/^(\s*)(\d+)([.)])(?=\s)/, '$1$2\\$3');
    }

    function isCentered(el) {
        return !!el && el.nodeType === 1 && (el.classList.contains('text-center')
            || el.style.textAlign === 'center' || el.getAttribute('align') === 'center');
    }

    function pushPara(text, el, out) {
        text = text.replace(/[ \t]+\n/g, '\n').replace(/\n[ \t]+/g, '\n').replace(/[ \t]{2,}/g, ' ').trim();
        if (!text) return;
        text = text.split('\n').map(escLineStart).join('\n');
        if (isCentered(el)) text = '-> ' + text.replace(/\n+/g, ' ') + ' <-';
        out.push(text);
    }

    function blocks(container) {
        const out = [];
        let buf = [];
        const flush = () => {
            if (!buf.length) return;
            pushPara(buf.map(inlNode).join(''), container === ed ? null : container, out);
            buf = [];
        };
        container.childNodes.forEach((n) => {
            if (n.nodeType === 1 && n.classList.contains('ed-ui')) return;
            if (isBlock(n)) {
                flush();
                block(n, out);
            } else {
                buf.push(n);
            }
        });
        flush();
        return out;
    }

    function block(n, out) {
        const tag = n.tagName;
        if (n.classList.contains('blog-embed')) {
            if (n.dataset.yt) out.push('https://youtu.be/' + n.dataset.yt);
            return;
        }
        if (n.classList.contains('blog-table-wrap')) {
            const t = n.querySelector('table');
            if (t) table(t, out);
            return;
        }
        switch (tag) {
            case 'H1':
            case 'H2':
            case 'H3':
            case 'H4':
            case 'H5':
            case 'H6': {
                const level = tag === 'H1' || tag === 'H2' ? '## ' : tag === 'H3' ? '### ' : '#### ';
                const text = inl(n).replace(/\s*\n\s*/g, ' ').trim();
                if (text) out.push(level + text);
                return;
            }
            case 'UL':
            case 'OL':
                list(n, out);
                return;
            case 'BLOCKQUOTE': {
                const inner = blocks(n);
                if (inner.length) {
                    out.push(inner.join('\n\n').split('\n').map((l) => (l ? '> ' + l : '>')).join('\n'));
                }
                return;
            }
            case 'PRE': {
                const code = preText(n).replace(/\u00a0/g, ' ').replace(/\u200b/g, '').replace(/\n+$/, '');
                if (code.trim()) out.push('```\n' + code.replace(/^```/gm, "'''") + '\n```');
                return;
            }
            case 'HR':
                out.push('---');
                return;
            case 'TABLE':
                table(n, out);
                return;
            case 'FIGURE': {
                const img = n.querySelector('img');
                const src = img ? safeHref(img.getAttribute('src')) : '';
                if (src) {
                    const cap = n.querySelector('figcaption');
                    const caption = cap ? cap.textContent : (img.getAttribute('alt') || '');
                    out.push('![' + escAlt(caption) + '](' + src + ')');
                }
                return;
            }
            default: {
                // P, DIV, LI outside a list, etc.
                const hasBlocks = Array.from(n.childNodes).some(isBlock);
                if (hasBlocks) {
                    blocks(n).forEach((b) => out.push(b));
                } else {
                    pushPara(inl(n), n, out);
                }
            }
        }
    }

    function list(n, out) {
        const ordered = n.tagName === 'OL';
        let i = 1;
        const lines = [];
        const walk = (lst) => {
            Array.from(lst.children).forEach((li) => {
                if (li.tagName === 'UL' || li.tagName === 'OL') {
                    walk(li);
                    return;
                }
                if (li.tagName !== 'LI') return;
                let text = '';
                const nested = [];
                li.childNodes.forEach((c) => {
                    if (c.nodeType === 1 && (c.tagName === 'UL' || c.tagName === 'OL')) nested.push(c);
                    else text += inlNode(c);
                });
                text = text.replace(/\s*\n\s*/g, ' ').replace(/\s{2,}/g, ' ').trim();
                const task = li.classList.contains('task-item');
                let marker = ordered ? (i++) + '. ' : '- ';
                if (task) marker = '- [' + (li.dataset.checked === 'true' ? 'x' : ' ') + '] ';
                if (text) lines.push(marker + text);
                nested.forEach(walk);
            });
        };
        walk(n);
        if (lines.length) out.push(lines.join('\n'));
    }

    function table(t, out) {
        const rows = Array.from(t.rows);
        if (!rows.length) return;
        const cell = (c) => inl(c).replace(/\s*\n\s*/g, ' ').trim();
        const headCells = Array.from(rows[0].cells);
        const head = headCells.map(cell);
        const cols = head.length;
        const aligns = headCells.map((c) => {
            const a = c.style.textAlign;
            return a === 'center' ? ':---:' : a === 'right' ? '---:' : '---';
        });
        const lines = ['| ' + head.map((h) => h || ' ').join(' | ') + ' |', '| ' + aligns.join(' | ') + ' |'];
        rows.slice(1).forEach((r) => {
            const cs = Array.from(r.cells).map(cell);
            while (cs.length < cols) cs.push('');
            lines.push('| ' + cs.slice(0, cols).map((c) => c || ' ').join(' | ') + ' |');
        });
        out.push(lines.join('\n'));
    }

    // Text of a code block, counting <br> and nested blocks as line breaks
    function preText(node) {
        let out = '';
        node.childNodes.forEach((c) => {
            if (c.nodeType === 3) out += c.nodeValue;
            else if (c.nodeType === 1 && c.tagName === 'BR') out += '\n';
            else if (c.nodeType === 1) {
                const inner = preText(c);
                out += isBlock(c) ? (out && !out.endsWith('\n') ? '\n' : '') + inner + '\n' : inner;
            }
        });
        return out;
    }

    function toMarkdown() {
        return blocks(ed).join('\n\n').replace(/\n{3,}/g, '\n\n').trim();
    }

    /* ======================================================================
       Rendered HTML -> editable DOM
       ====================================================================== */

    function uiButton(label) {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'ed-ui ed-remove';
        b.contentEditable = 'false';
        b.setAttribute('aria-label', label);
        b.title = label;
        b.textContent = '×';
        return b;
    }

    function normalize() {
        ed.querySelectorAll('li.task-item').forEach((li) => {
            const box = li.querySelector('input[type="checkbox"]');
            if (box) {
                li.dataset.checked = box.checked ? 'true' : 'false';
                box.remove();
            }
            if (!li.dataset.checked) li.dataset.checked = 'false';
            li.classList.remove('is-done');
            const span = li.querySelector(':scope > span');
            if (span) span.replaceWith(...span.childNodes);
            if (li.firstChild && li.firstChild.nodeType === 3) li.firstChild.nodeValue = li.firstChild.nodeValue.replace(/^\s+/, '');
            if (li.parentElement) li.parentElement.classList.add('task-list');
        });

        ed.querySelectorAll('figure').forEach((fig) => {
            const img = fig.querySelector('img');
            if (!img) return;
            fig.contentEditable = 'false';
            fig.classList.add('ed-figure');
            let cap = fig.querySelector('figcaption');
            if (!cap) {
                cap = document.createElement('figcaption');
                fig.appendChild(cap);
            }
            cap.contentEditable = 'true';
            cap.dataset.placeholder = 'Add a caption (optional)';
            if (!fig.querySelector('.ed-remove')) fig.appendChild(uiButton('Remove image'));
        });

        ed.querySelectorAll('.blog-embed').forEach((emb) => {
            const iframe = emb.querySelector('iframe');
            const m = iframe && (iframe.getAttribute('src') || '').match(/embed\/([A-Za-z0-9_-]{11})/);
            if (m) emb.dataset.yt = m[1];
            emb.contentEditable = 'false';
            if (!emb.querySelector('.ed-remove')) emb.appendChild(uiButton('Remove video'));
        });

        ed.querySelectorAll('h1, h2, h3, h4, h5, h6').forEach((h) => h.removeAttribute('id'));
        ed.querySelectorAll('a').forEach((a) => {
            a.removeAttribute('target');
            a.removeAttribute('rel');
        });

        // Keep a paragraph after trailing non-text blocks so the caret can get below them
        const last = ed.lastElementChild;
        if (!last || last.matches('figure, .blog-embed, .blog-table-wrap, table, hr, pre, ul, ol, blockquote')) {
            const p = document.createElement('p');
            p.appendChild(document.createElement('br'));
            ed.appendChild(p);
        }
        updateEmptyState();
    }

    function updateEmptyState() {
        const empty = ed.textContent.replace(/\u200b/g, '').trim() === ''
            && !ed.querySelector('img, iframe, table, hr, li');
        ed.classList.toggle('is-empty', empty);
    }

    /* ======================================================================
       Formatting actions
       ====================================================================== */

    function toggleInline(tag) {
        const sel = selectionInEditor();
        if (!sel) return;
        const existing = closest(sel.anchorNode, tag);
        if (existing) {
            const r = document.createRange();
            r.selectNodeContents(existing);
            sel.removeAllRanges();
            sel.addRange(r);
            const inner = tag === 'code' ? escapeHtml(existing.textContent) : existing.innerHTML;
            r.selectNode(existing);
            sel.removeAllRanges();
            sel.addRange(r);
            exec('insertHTML', inner);
            return;
        }
        if (sel.isCollapsed && sel.modify) {
            sel.modify('move', 'backward', 'word');
            sel.modify('extend', 'forward', 'word');
        }
        if (sel.isCollapsed) return;
        const holder = document.createElement('div');
        holder.appendChild(sel.getRangeAt(0).cloneContents());
        const inner = tag === 'code' ? escapeHtml(holder.textContent) : holder.innerHTML;
        exec('insertHTML', '<' + tag + '>' + inner + '</' + tag + '>');
    }

    function setBlockStyle(style) {
        const block = currentBlock();
        if (block && block.tagName === 'LI') {
            exec(block.parentElement && block.parentElement.tagName === 'OL' ? 'insertOrderedList' : 'insertUnorderedList');
        }
        exec('formatBlock', '<' + style + '>');
    }

    function toggleQuote() {
        const sel = selectionInEditor();
        if (!sel) return;
        if (closest(sel.anchorNode, 'blockquote')) {
            exec('outdent');
            if (closest(window.getSelection().anchorNode, 'blockquote')) exec('formatBlock', '<p>');
        } else {
            exec('formatBlock', '<blockquote>');
        }
    }

    function toggleCenter() {
        const block = currentBlock();
        if (block && (isCentered(block))) {
            block.classList.remove('text-center');
            exec('justifyLeft');
            if (block.style) block.style.textAlign = '';
        } else {
            exec('justifyCenter');
        }
    }

    function toggleChecklist() {
        const sel = selectionInEditor();
        if (!sel) return;
        const li = closest(sel.anchorNode, 'li');
        const ul = li ? li.parentElement : null;
        if (ul && ul.classList.contains('task-list')) {
            exec('insertUnorderedList');
            return;
        }
        if (!ul || ul.tagName !== 'UL') exec('insertUnorderedList');
        const nli = closest(window.getSelection().anchorNode, 'li');
        if (!nli || !nli.parentElement) return;
        nli.parentElement.classList.add('task-list');
        Array.from(nli.parentElement.children).forEach((item) => {
            item.classList.add('task-item');
            if (!item.dataset.checked) item.dataset.checked = 'false';
        });
        changed();
    }

    function normaliseUrl(url) {
        url = (url || '').trim();
        if (!url) return '';
        if (/^(https?:\/\/|mailto:|\/|#|uploads\/)/i.test(url)) return url;
        if (/^[\w.-]+@[\w.-]+\.\w+$/.test(url)) return 'mailto:' + url;
        return 'https://' + url.replace(/^\/+/, '');
    }

    function insertLink() {
        const sel = selectionInEditor();
        if (!sel) return;
        saveRange();
        const existing = closest(sel.anchorNode, 'a');
        const answer = window.prompt(existing ? 'Edit link (leave empty to remove it):' : 'Link address (URL):',
            existing ? existing.getAttribute('href') : 'https://');
        restoreRange();
        if (answer === null) return;
        const url = normaliseUrl(answer === 'https://' ? '' : answer);
        if (existing) {
            const r = document.createRange();
            r.selectNode(existing);
            const s = window.getSelection();
            s.removeAllRanges();
            s.addRange(r);
            if (!url) {
                exec('unlink');
            } else {
                existing.setAttribute('href', url);
                changed();
            }
            return;
        }
        if (!url) return;
        const s = window.getSelection();
        if (s.isCollapsed) {
            exec('insertHTML', '<a href="' + escapeHtml(url) + '">' + escapeHtml(url.replace(/^mailto:/, '')) + '</a>&nbsp;');
        } else {
            exec('createLink', url);
        }
    }

    // Top-level block (direct child of the editor) holding the caret
    function topBlock() {
        const sel = selectionInEditor();
        let node = sel ? sel.anchorNode : null;
        if (!node || node === ed) {
            if (sel && node === ed) return ed.childNodes[sel.anchorOffset] || ed.lastChild;
            return null;
        }
        while (node.parentNode && node.parentNode !== ed) node = node.parentNode;
        return node.parentNode === ed ? node : null;
    }

    // Insert block elements (image, video, table, divider) as their own blocks
    function insertBlockHtml(html, focusSelector) {
        restoreRange();
        const holder = document.createElement('div');
        holder.innerHTML = html;
        const nodes = Array.from(holder.childNodes);
        const after = document.createElement('p');
        after.appendChild(document.createElement('br'));
        const anchor = topBlock();
        const anchorEmpty = anchor && anchor.nodeType === 1 && anchor.tagName === 'P'
            && anchor.textContent.replace(/\u200b/g, '').trim() === '' && !anchor.querySelector('img');
        if (anchorEmpty) {
            anchor.replaceWith(...nodes, after);
        } else if (anchor) {
            anchor.after(...nodes, after);
        } else {
            ed.append(...nodes, after);
        }
        // Drop a duplicate empty paragraph right after ours
        const extra = after.nextElementSibling;
        if (extra && extra.tagName === 'P' && extra.textContent.trim() === '' && !extra.querySelector('img')) extra.remove();
        normalize();
        const focusEl = focusSelector ? nodes.map((n) => (n.nodeType === 1 ? (n.matches(focusSelector) ? n : n.querySelector(focusSelector)) : null)).find(Boolean) : null;
        if (focusEl) {
            const r = document.createRange();
            r.selectNodeContents(focusEl); // typing replaces the placeholder text
            const sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(r);
        } else {
            placeCaretIn(after, false);
        }
        savedRange = null;
        changed();
    }

    function insertYouTube() {
        saveRange();
        const url = window.prompt('YouTube video link:', 'https://www.youtube.com/watch?v=');
        if (!url) return;
        const m = url.match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|shorts\/|embed\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);
        if (!m) {
            window.alert('That does not look like a YouTube video link.');
            return;
        }
        insertBlockHtml('<div class="blog-embed" data-yt="' + m[1] + '"><iframe src="https://www.youtube-nocookie.com/embed/' + m[1]
            + '" title="YouTube video" loading="lazy" allowfullscreen></iframe></div>');
    }

    function insertTable() {
        saveRange();
        let html = '<div class="blog-table-wrap"><table><thead><tr>';
        for (let c = 1; c <= 3; c++) html += '<th>Column ' + c + '</th>';
        // first header cell gets the caret; the user overwrites the placeholder titles
        html += '</tr></thead><tbody>';
        for (let r = 0; r < 2; r++) html += '<tr><td><br></td><td><br></td><td><br></td></tr>';
        html += '</tbody></table></div>';
        insertBlockHtml(html, 'th');
    }

    function toggleCodeBlock() {
        const sel = selectionInEditor();
        if (!sel) return;
        if (closest(sel.anchorNode, 'pre')) {
            exec('formatBlock', '<p>');
        } else {
            exec('formatBlock', '<pre>');
        }
    }

    function clearFormatting() {
        exec('removeFormat');
        exec('unlink');
        const sel = selectionInEditor();
        if (!sel) return;
        ['mark', 'code'].forEach((tag) => {
            const el = closest(sel.anchorNode, tag);
            if (el) toggleInline(tag);
        });
        const block = currentBlock();
        if (block && /^H[1-6]$|^BLOCKQUOTE$|^PRE$/.test(block.tagName)) exec('formatBlock', '<p>');
    }

    /* ======================================================================
       Images
       ====================================================================== */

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
        setUploadStatus('Uploading image…');
        const body = new FormData();
        body.append('form_type', 'post_image_upload');
        body.append('csrf_token', csrf);
        body.append('image', file);
        try {
            const res = await fetch(endpoint, { method: 'POST', body, credentials: 'same-origin' });
            const data = await res.json();
            if (!res.ok || !data.url) throw new Error(data.error || 'Upload failed.');
            if (mode === 'source') {
                const md = '\n\n![](' + data.url + ')\n\n';
                ta.setRangeText(md, ta.selectionStart, ta.selectionEnd, 'end');
                ta.dispatchEvent(new Event('input', { bubbles: true }));
            } else {
                insertBlockHtml('<figure><img src="' + escapeHtml(data.url) + '" alt=""><figcaption></figcaption></figure>');
            }
            setUploadStatus('Image added. Click below it to write a caption.');
        } catch (err) {
            setUploadStatus(err.message || 'Upload failed.', true);
        }
    }

    fileInput.addEventListener('change', () => {
        Array.from(fileInput.files || []).forEach(uploadImage);
        fileInput.value = '';
    });

    /* ======================================================================
       Paste: keep simple formatting, drop everything else
       ====================================================================== */

    const PASTE_MAP = {
        B: 'strong', STRONG: 'strong', I: 'em', EM: 'em', U: 'u', S: 's', STRIKE: 's', DEL: 's', MARK: 'mark',
        CODE: 'code', A: 'a', H1: 'h2', H2: 'h2', H3: 'h3', H4: 'h4', H5: 'h4', H6: 'h4', P: 'p', DIV: 'p',
        UL: 'ul', OL: 'ol', LI: 'li', BLOCKQUOTE: 'blockquote', PRE: 'pre', BR: 'br', HR: 'hr',
        TABLE: 'table', THEAD: 'thead', TBODY: 'tbody', TR: 'tr', TH: 'th', TD: 'td', IMG: 'img',
    };

    function cleanPasted(src, dest) {
        src.childNodes.forEach((n) => {
            if (n.nodeType === 3) {
                dest.appendChild(document.createTextNode(n.nodeValue));
                return;
            }
            if (n.nodeType !== 1 || /^(SCRIPT|STYLE|META|LINK|TITLE|svg|NOSCRIPT|IFRAME|OBJECT)$/i.test(n.tagName)) return;
            let tag = PASTE_MAP[n.tagName];
            const st = n.style || {};
            if ((tag === 'strong') && (st.fontWeight === 'normal' || st.fontWeight === '400')) tag = null; // Google Docs wrapper
            let target = dest;
            if (tag === 'img') {
                const srcUrl = n.getAttribute('src') || '';
                if (/^https?:\/\//i.test(srcUrl)) {
                    const img = document.createElement('img');
                    img.src = srcUrl;
                    img.alt = n.getAttribute('alt') || '';
                    dest.appendChild(img);
                }
                return;
            }
            if (tag) {
                const el = document.createElement(tag);
                if (tag === 'a') {
                    const href = normaliseUrl(n.getAttribute('href') || '');
                    if (href) el.setAttribute('href', href);
                }
                dest.appendChild(el);
                target = el;
            } else if (n.tagName === 'SPAN') {
                let el = null;
                const bold = st.fontWeight === 'bold' || parseInt(st.fontWeight, 10) >= 600;
                if (bold) el = document.createElement('strong');
                if (st.fontStyle === 'italic') {
                    const em = document.createElement('em');
                    if (el) el.appendChild(em); else el = em;
                }
                if (el) {
                    dest.appendChild(el);
                    target = el.querySelector('em') || el;
                }
            }
            cleanPasted(n, target);
        });
    }

    ed.addEventListener('paste', (ev) => {
        const cd = ev.clipboardData;
        if (!cd) return;
        const files = Array.from(cd.files || []).filter((f) => /^image\//.test(f.type));
        if (files.length) {
            ev.preventDefault();
            saveRange();
            files.forEach(uploadImage);
            return;
        }
        ev.preventDefault();
        const html = cd.getData('text/html');
        const text = cd.getData('text/plain');
        const sel = selectionInEditor();
        if (sel && closest(sel.anchorNode, 'pre, code')) {
            exec('insertText', text);
            return;
        }
        if (html) {
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const holder = document.createElement('div');
            cleanPasted(doc.body, holder);
            exec('insertHTML', holder.innerHTML);
        } else if (text) {
            const paras = text.replace(/\r\n?/g, '\n').split(/\n{2,}/);
            if (paras.length === 1) {
                exec('insertText', text);
            } else {
                exec('insertHTML', paras.map((p) => '<p>' + escapeHtml(p).replace(/\n/g, '<br>') + '</p>').join(''));
            }
        }
        normalize();
    });

    ed.addEventListener('dragover', (ev) => {
        if (ev.dataTransfer && Array.from(ev.dataTransfer.types || []).includes('Files')) {
            ev.preventDefault();
            root.classList.add('is-dragging');
        }
    });
    ed.addEventListener('dragleave', () => root.classList.remove('is-dragging'));
    ed.addEventListener('drop', (ev) => {
        root.classList.remove('is-dragging');
        const files = Array.from((ev.dataTransfer && ev.dataTransfer.files) || []).filter((f) => /^image\//.test(f.type));
        if (!files.length) return;
        ev.preventDefault();
        if (document.caretRangeFromPoint) {
            const r = document.caretRangeFromPoint(ev.clientX, ev.clientY);
            if (r && ed.contains(r.startContainer)) savedRange = r;
        }
        files.forEach(uploadImage);
    });

    /* ======================================================================
       Editor events
       ====================================================================== */

    // Remove buttons on images / videos, checklist ticking
    ed.addEventListener('click', (ev) => {
        const remove = ev.target.closest('.ed-remove');
        if (remove) {
            ev.preventDefault();
            const target = remove.closest('figure, .blog-embed');
            if (target) {
                target.remove();
                normalize();
                changed();
            }
            return;
        }
        const li = ev.target.closest('li.task-item');
        if (li && ev.target === li && ev.clientX - li.getBoundingClientRect().left < 28) {
            li.dataset.checked = li.dataset.checked === 'true' ? 'false' : 'true';
            changed();
        }
    });

    // New items in a checklist become unchecked checklist items
    new MutationObserver((mutations) => {
        mutations.forEach((m) => {
            m.addedNodes.forEach((n) => {
                if (n.nodeType === 1 && n.tagName === 'LI' && n.parentElement && n.parentElement.classList.contains('task-list')) {
                    n.classList.add('task-item');
                    n.dataset.checked = 'false';
                }
            });
        });
    }).observe(ed, { childList: true, subtree: true });

    // Typing shortcuts at the start of an empty paragraph: "## ", "- ", "1. ", "> ", "[] "
    function autoFormat() {
        const sel = selectionInEditor();
        if (!sel || !sel.isCollapsed) return false;
        const block = closest(sel.anchorNode, 'p, div:not(#wysiwyg)');
        if (!block) return false;
        const text = block.textContent.replace(/\u00a0/g, ' ');
        const rules = [
            [/^#{1,2} $/, () => exec('formatBlock', '<h2>')],
            [/^### $/, () => exec('formatBlock', '<h3>')],
            [/^#### $/, () => exec('formatBlock', '<h4>')],
            [/^[-*] $/, () => exec('insertUnorderedList')],
            [/^1[.)] $/, () => exec('insertOrderedList')],
            [/^> $/, () => exec('formatBlock', '<blockquote>')],
            [/^\[ ?\] $/, () => toggleChecklist()],
            [/^``` $/, () => exec('formatBlock', '<pre>')],
        ];
        for (const [re, apply] of rules) {
            if (re.test(text)) {
                const r = document.createRange();
                r.selectNodeContents(block);
                sel.removeAllRanges();
                sel.addRange(r);
                exec('delete');
                apply();
                return true;
            }
        }
        return false;
    }

    ed.addEventListener('input', (ev) => {
        if (ev.inputType === 'insertText' && ev.data === ' ') autoFormat();
        changed();
    });

    ed.addEventListener('keydown', (ev) => {
        const mod = ev.ctrlKey || ev.metaKey;
        const sel = selectionInEditor();

        if (mod && !ev.altKey) {
            const k = ev.key.toLowerCase();
            const map = ev.shiftKey ? { x: 'strike', h: 'highlight', 7: 'ol', 8: 'ul' } : { k: 'link', e: 'code', u: 'underline' };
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

        if (!sel) return;

        // Captions are one line: Enter moves to a new paragraph after the image
        const cap = closest(sel.anchorNode, 'figcaption');
        if (cap && ev.key === 'Enter') {
            ev.preventDefault();
            const fig = cap.closest('figure');
            let next = fig.nextElementSibling;
            if (!next || next.tagName !== 'P') {
                next = document.createElement('p');
                next.appendChild(document.createElement('br'));
                fig.after(next);
            }
            placeCaretIn(next, false);
            return;
        }

        // Code blocks: Enter adds a line; Enter on an empty last line leaves the block
        const pre = closest(sel.anchorNode, 'pre');
        if (pre && ev.key === 'Enter' && !ev.shiftKey) {
            ev.preventDefault();
            const r = sel.getRangeAt(0);
            const tail = document.createRange();
            tail.selectNodeContents(pre);
            tail.setStart(r.endContainer, r.endOffset);
            const head = document.createRange();
            head.selectNodeContents(pre);
            head.setEnd(r.startContainer, r.startOffset);
            const frag = (range) => { const d = document.createElement('div'); d.appendChild(range.cloneContents()); return preText(d).replace(/\u200b/g, ''); };
            const atEnd = frag(tail).trim() === '';
            const before = frag(head);
            if (atEnd && before.trim() !== '' && /\n$/.test(before)) {
                // Enter on an empty last line: leave the code block
                while (pre.lastChild && ((pre.lastChild.nodeType === 1 && pre.lastChild.tagName === 'BR')
                    || (pre.lastChild.nodeType === 3 && /^[\n\u200b]*$/.test(pre.lastChild.nodeValue)))) {
                    pre.lastChild.remove();
                }
                const p = document.createElement('p');
                p.appendChild(document.createElement('br'));
                pre.after(p);
                placeCaretIn(p, false);
                changed();
                return;
            }
            exec('insertLineBreak');
            return;
        }

        // Tables: Tab moves between cells, Tab in the last cell adds a row
        const td = closest(sel.anchorNode, 'td, th');
        if (td && ev.key === 'Tab') {
            ev.preventDefault();
            const tbl = td.closest('table');
            const cells = Array.from(tbl.querySelectorAll('th, td'));
            const idx = cells.indexOf(td) + (ev.shiftKey ? -1 : 1);
            if (idx >= cells.length) {
                const row = tbl.tBodies[0] ? tbl.tBodies[0].insertRow() : tbl.insertRow();
                for (let i = 0; i < tbl.rows[0].cells.length; i++) row.insertCell().appendChild(document.createElement('br'));
                placeCaretIn(row.cells[0], false);
                changed();
            } else if (idx >= 0) {
                const rr = document.createRange();
                rr.selectNodeContents(cells[idx]); // typing replaces the cell, like a spreadsheet
                sel.removeAllRanges();
                sel.addRange(rr);
            }
            return;
        }

        // Lists: Tab / Shift+Tab indents
        if (ev.key === 'Tab' && closest(sel.anchorNode, 'li')) {
            ev.preventDefault();
            exec(ev.shiftKey ? 'outdent' : 'indent');
        }
    });

    /* ======================================================================
       Toolbar
       ====================================================================== */

    function needVisual(fn) {
        return () => {
            if (mode !== 'visual') return;
            if (!selectionInEditor()) restoreRange();
            fn();
            changed();
            refreshToolbar();
        };
    }

    const actions = {
        undo: needVisual(() => exec('undo')),
        redo: needVisual(() => exec('redo')),
        clear: needVisual(clearFormatting),
        bold: needVisual(() => exec('bold')),
        italic: needVisual(() => exec('italic')),
        underline: needVisual(() => exec('underline')),
        strike: needVisual(() => exec('strikeThrough')),
        highlight: needVisual(() => toggleInline('mark')),
        code: needVisual(() => toggleInline('code')),
        ul: needVisual(() => {
            const li = currentBlock();
            if (li && li.tagName === 'LI' && li.parentElement.classList.contains('task-list')) toggleChecklist();
            exec('insertUnorderedList');
        }),
        ol: needVisual(() => exec('insertOrderedList')),
        task: needVisual(toggleChecklist),
        quote: needVisual(toggleQuote),
        center: needVisual(toggleCenter),
        link: needVisual(insertLink),
        image: () => {
            saveRange();
            fileInput.click();
        },
        youtube: needVisual(insertYouTube),
        table: needVisual(insertTable),
        codeblock: needVisual(toggleCodeBlock),
        hr: needVisual(() => insertBlockHtml('<hr>')),
        fullscreen: toggleFullscreen,
    };

    root.querySelectorAll('[data-md]').forEach((btn) => {
        btn.addEventListener('mousedown', (ev) => ev.preventDefault()); // keep the text selection
        btn.addEventListener('click', () => {
            const fn = actions[btn.getAttribute('data-md')];
            if (fn) fn();
        });
    });

    styleSelect.addEventListener('mousedown', saveRange);
    styleSelect.addEventListener('focus', saveRange);
    styleSelect.addEventListener('change', () => {
        if (mode !== 'visual') return;
        restoreRange();
        setBlockStyle(styleSelect.value);
        changed();
        refreshToolbar();
        ed.focus();
    });

    function state(cmd) {
        try {
            return document.queryCommandState(cmd);
        } catch (e) {
            return false;
        }
    }

    function refreshToolbar() {
        const sel = selectionInEditor();
        if (!sel || mode !== 'visual') return;
        const node = sel.anchorNode;
        const block = currentBlock();
        const inTask = !!closest(node, 'ul.task-list');
        const on = {
            bold: state('bold'),
            italic: state('italic'),
            underline: state('underline'),
            strike: state('strikeThrough'),
            highlight: !!closest(node, 'mark'),
            code: !!closest(node, 'code'),
            ul: !!closest(node, 'ul') && !inTask,
            ol: !!closest(node, 'ol'),
            task: inTask,
            quote: !!closest(node, 'blockquote'),
            center: isCentered(block),
            link: !!closest(node, 'a'),
            codeblock: !!closest(node, 'pre'),
        };
        root.querySelectorAll('[data-md]').forEach((b) => {
            const k = b.getAttribute('data-md');
            if (k in on) {
                b.classList.toggle('is-active', on[k]);
                b.setAttribute('aria-pressed', on[k] ? 'true' : 'false');
            }
        });
        const heading = closest(node, 'h1, h2, h3, h4, h5, h6');
        styleSelect.value = heading ? (heading.tagName <= 'H2' ? 'h2' : heading.tagName === 'H3' ? 'h3' : 'h4') : 'p';
    }

    document.addEventListener('selectionchange', refreshToolbar);

    /* ======================================================================
       Modes, stats, saving
       ====================================================================== */

    async function renderFromMarkdown() {
        const body = new FormData();
        body.append('form_type', 'post_preview');
        body.append('csrf_token', csrf);
        body.append('content', ta.value);
        const res = await fetch(endpoint, { method: 'POST', body, credentials: 'same-origin' });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Could not switch to the visual editor.');
        return data.html || '';
    }

    async function setMode(next) {
        if (next === mode) return;
        if (next === 'source') {
            ta.value = toMarkdown();
            ed.hidden = true;
            ta.hidden = false;
            ta.focus();
        } else {
            try {
                ed.innerHTML = await renderFromMarkdown();
            } catch (err) {
                setUploadStatus(err.message, true);
                return;
            }
            normalize();
            ta.hidden = true;
            ed.hidden = false;
            ed.focus();
        }
        mode = next;
        root.setAttribute('data-mode', next);
        root.querySelectorAll('[data-md-mode]').forEach((b) => {
            const active = b.getAttribute('data-md-mode') === next;
            b.classList.toggle('is-active', active);
            b.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        root.querySelectorAll('.md-toolbar [data-md], .md-style-select').forEach((el) => {
            const k = el.getAttribute('data-md');
            if (k !== 'fullscreen' && k !== 'image') el.disabled = next === 'source';
        });
        helpToggle.hidden = next !== 'source';
        if (next !== 'source') help.hidden = true;
        updateStats();
    }

    root.querySelectorAll('[data-md-mode]').forEach((b) => {
        b.addEventListener('click', () => setMode(b.getAttribute('data-md-mode')));
    });

    function toggleFullscreen() {
        const on = root.classList.toggle('is-fullscreen');
        document.body.classList.toggle('md-fullscreen-open', on);
        (mode === 'visual' ? ed : ta).focus();
    }

    function updateStats() {
        const text = mode === 'visual' ? ed.innerText : ta.value;
        const words = (text.match(/[\p{L}\p{N}][\p{L}\p{N}'’-]*/gu) || []).length;
        const mins = Math.max(1, Math.ceil(words / 200));
        stats.textContent = words + (words === 1 ? ' word' : ' words') + ' · ' + mins + ' min read';
    }

    ta.addEventListener('input', () => {
        dirty = true;
        updateStats();
    });

    helpToggle.addEventListener('click', () => {
        help.hidden = !help.hidden;
        helpToggle.setAttribute('aria-expanded', help.hidden ? 'false' : 'true');
    });

    if (form) {
        form.addEventListener('input', () => { dirty = true; });
        form.addEventListener('submit', () => {
            if (mode === 'visual') ta.value = toMarkdown();
            dirty = false;
        });
    }

    window.addEventListener('beforeunload', (ev) => {
        if (dirty) {
            ev.preventDefault();
            ev.returnValue = '';
        }
    });

    /* ======================================================================
       Start in visual mode
       ====================================================================== */

    try {
        exec('defaultParagraphSeparator', 'p');
        exec('styleWithCSS', false);
    } catch (e) { /* older browsers */ }

    normalize();
    ta.hidden = true;
    ed.hidden = false;
    root.setAttribute('data-mode', 'visual');
    helpToggle.hidden = true;
    updateStats();

    // Expose the converter for checks in the browser console
    window.blogEditorMarkdown = toMarkdown;
})();
