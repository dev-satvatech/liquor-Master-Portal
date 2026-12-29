// Text editor with formatting, see resources/views/backend/components/editor.blade.php.
//
// Uses document.execCommand: it is marked as deprecated, but every browser supports it and nothing replaces it.
// The server cleans the HTML again (app/Support/RichText.php), so nothing here is a security check.
document.querySelectorAll('[data-editor]').forEach((editor) => {
    const plain = document.getElementById(editor.dataset.editor);
    const text = editor.querySelector('[data-text]');
    const field = editor.querySelector('textarea');
    const bar = editor.querySelector('.editor__bar');
    const link = editor.querySelector('[data-link]');
    const address = editor.querySelector('[data-link-address]');
    const tools = [...editor.querySelectorAll('[data-tool]')];
    let selection = null;

    // From here on the formatted field is sent instead of the plain one
    plain.disabled = plain.hidden = true;
    field.disabled = false;
    editor.hidden = false;
    field.value = text.innerHTML;

    // The page is read-only for some users
    if (field.matches(':disabled')) {
        bar.hidden = true;
        text.setAttribute('aria-readonly', 'true');
        return;
    }
    text.contentEditable = 'true';
    document.getElementById(`${plain.id}-label`).addEventListener('click', () => text.focus());

    const closest = (names) => {
        const node = window.getSelection().anchorNode;
        const found = (node?.nodeType === Node.ELEMENT_NODE ? node : node?.parentElement)?.closest(names);
        return found && text.contains(found) && found !== text ? found : null;
    };
    const run = (command, value = null) => {
        document.execCommand('defaultParagraphSeparator', false, 'p');
        document.execCommand('styleWithCSS', false, false);
        document.execCommand(command, false, value);
    };
    const active = {
        h2: () => closest('h2'),
        h3: () => closest('h3'),
        bold: () => closest('b, strong'),
        italic: () => closest('i, em'),
        underline: () => closest('u'),
        strikethrough: () => closest('s, strike, del'),
        bullets: () => closest('ul, ol')?.matches('ul'),
        numbers: () => closest('ul, ol')?.matches('ol'),
        quote: () => closest('blockquote'),
    };
    const block = (name) => run('formatBlock', active[name]() ? 'p' : name);
    const unwrap = (element) => {
        // Plain copies: the browser changes a range itself when nodes move
        const { startContainer, startOffset, endContainer, endOffset } = window.getSelection().getRangeAt(0);
        const parts = [...element.childNodes];
        const isText = parts.every((part) => !/^(P|H2|H3|UL|OL|DIV)$/.test(part.nodeName));
        if (isText) {
            const paragraph = document.createElement('p');
            paragraph.append(...parts);
            element.replaceWith(paragraph);
        } else {
            element.replaceWith(...parts);
        }
        if (startContainer !== element && endContainer !== element) {
            window.getSelection().setBaseAndExtent(startContainer, startOffset, endContainer, endOffset);
        } else if (parts.length) {
            window.getSelection().setBaseAndExtent(parts[0], 0, parts[parts.length - 1], parts[parts.length - 1].length ?? parts[parts.length - 1].childNodes.length);
        }
    };
    const list = (command) => {
        run(command);
        // Browsers put the list inside the paragraph, which HTML does not allow
        const parent = closest('ul, ol')?.parentElement;
        if (parent?.nodeName === 'P') unwrap(parent);
        // Without the list, the line would be bare text
        else if (!parent && !closest('p, h2, h3, blockquote')) run('formatBlock', 'p');
    };
    const update = () => tools.forEach((tool) => {
        if (tool.dataset.tool in active) tool.setAttribute('aria-pressed', String(Boolean(active[tool.dataset.tool]())));
    });
    const changed = () => {
        field.value = text.innerHTML;
        update();
    };
    const notify = () => text.dispatchEvent(new Event('input', { bubbles: true }));

    const actions = {
        h2: () => block('h2'),
        h3: () => block('h3'),
        bold: () => run('bold'),
        italic: () => run('italic'),
        underline: () => run('underline'),
        strikethrough: () => run('strikeThrough'),
        bullets: () => list('insertUnorderedList'),
        numbers: () => list('insertOrderedList'),
        quote: () => {
            const quote = active.quote();
            if (quote) unwrap(quote);
            else run('formatBlock', 'blockquote');
        },
        link: () => {
            const current = closest('a');
            const range = window.getSelection().rangeCount ? window.getSelection().getRangeAt(0) : null;
            if (!link.hidden) {
                closeLink();
                return;
            }
            selection = range && text.contains(range.commonAncestorContainer) ? range.cloneRange() : null;
            if (selection && current) selection.selectNodeContents(current);
            address.value = current?.getAttribute('href') ?? '';
            address.removeAttribute('aria-invalid');
            editor.querySelector('[data-link-remove]').hidden = !current;
            link.hidden = false;
            address.focus();
        },
        clear: () => {
            const quote = active.quote();
            run('removeFormat');
            run('unlink');
            if (quote) unwrap(quote);
            if (active.bullets()) list('insertUnorderedList');
            else if (active.numbers()) list('insertOrderedList');
            run('formatBlock', 'p');
        },
    };

    const restore = () => {
        text.focus();
        if (!selection) return;
        window.getSelection().removeAllRanges();
        window.getSelection().addRange(selection);
    };
    const closeLink = () => {
        link.hidden = true;
        restore();
    };
    const applyLink = () => {
        let url = address.value.trim();
        if (/^[^\s:/@]+\.[^\s@]+$/.test(url)) url = `https://${url}`;
        if (/^[^\s:/@]+@[^\s@]+$/.test(url)) url = `mailto:${url}`;
        if (!/^(https?:\/\/|mailto:)\S+$/i.test(url)) {
            address.setAttribute('aria-invalid', 'true');
            address.focus();
            return;
        }
        closeLink();
        if (window.getSelection().isCollapsed) {
            const anchor = document.createElement('a');
            anchor.href = anchor.textContent = url;
            run('insertHTML', anchor.outerHTML);
        } else {
            run('createLink', url);
        }
        notify();
    };

    // The text keeps its selection while a tool is pressed
    bar.addEventListener('mousedown', (event) => event.preventDefault());
    bar.addEventListener('click', (event) => {
        const tool = event.target.closest('[data-tool]')?.dataset.tool;
        if (!tool) return;
        if (tool === 'link') {
            actions.link();
            return;
        }
        if (!link.hidden) closeLink();
        if (!text.contains(window.getSelection().anchorNode)) text.focus();
        actions[tool]();
        notify();
    });
    editor.querySelector('[data-link-apply]').addEventListener('click', applyLink);
    editor.querySelector('[data-link-remove]').addEventListener('click', () => {
        closeLink();
        run('unlink');
        notify();
    });
    address.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            applyLink();
        }
        if (event.key === 'Escape') closeLink();
    });
    // Typing an address does not change the product yet
    ['input', 'change'].forEach((type) => address.addEventListener(type, (event) => {
        event.stopPropagation();
        address.removeAttribute('aria-invalid');
    }));

    // Pasted text keeps only the formatting that the editor has
    const TAGS = { B: 'strong', STRONG: 'strong', I: 'em', EM: 'em', U: 'u', S: 's', STRIKE: 's', DEL: 's', H1: 'h2', H2: 'h2', H3: 'h3', H4: 'h3', H5: 'h3', H6: 'h3', P: 'p', DIV: 'p', BR: 'br', UL: 'ul', OL: 'ol', LI: 'li', BLOCKQUOTE: 'blockquote', A: 'a' };
    const BLOCKS = 'p, h1, h2, h3, h4, h5, h6, div, ul, ol, blockquote, table';
    const copy = (from, to) => from.childNodes.forEach((node) => {
        if (node.nodeType === Node.TEXT_NODE) {
            to.append(node.data.replace(/\s+/g, ' '));
            return;
        }
        if (node.nodeType !== Node.ELEMENT_NODE || /^(SCRIPT|STYLE|TITLE|TEMPLATE)$/.test(node.nodeName)) return;
        let name = TAGS[node.nodeName];
        // Google Docs wraps everything in a <b>, and pages nest <div> in <div>
        if (/^(B|STRONG|DIV)$/.test(node.nodeName) && node.querySelector(BLOCKS)) name = null;
        const href = name === 'a' ? node.getAttribute('href') ?? '' : '';
        if (name === 'a' && !/^(https?:|mailto:)/i.test(href)) name = null;
        const target = name ? document.createElement(name) : to;
        if (href && name) target.setAttribute('href', href);
        copy(node, target);
        if (name) to.append(target);
    });
    text.addEventListener('paste', (event) => {
        const html = event.clipboardData.getData('text/html');
        event.preventDefault();
        if (!html) {
            run('insertText', event.clipboardData.getData('text/plain'));
            return;
        }
        const clean = document.createElement('div');
        copy(new DOMParser().parseFromString(html, 'text/html').body, clean);
        run('insertHTML', clean.innerHTML.trim());
    });
    text.addEventListener('drop', (event) => {
        // Files are handled by the page. Other dropped content would skip the cleaning above.
        if (!event.dataTransfer.types.includes('Files')) event.preventDefault();
    });

    text.addEventListener('input', changed);
    // Without a paragraph, the first line would be bare text
    text.addEventListener('focus', () => {
        if (text.childNodes.length) return;
        text.innerHTML = '<p><br></p>';
        window.getSelection().setPosition(text.firstChild, 0);
    });
    document.addEventListener('selectionchange', () => {
        if (text.contains(window.getSelection().anchorNode)) update();
    });
    // Sent by product-page.js after saving, with the cleaned HTML
    field.addEventListener('saved', () => { text.innerHTML = field.value; });
});
