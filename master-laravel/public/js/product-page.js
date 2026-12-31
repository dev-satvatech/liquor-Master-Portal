// Product page: forms with data-ajax are sent in the background.
//
// The server answers with JSON: a message, the saved values, and new HTML for the parts marked with data-fragment.
// See app/Support/ProductPage.php.
const toast = document.querySelector('[data-toast]');
let hideToast;

const showToast = (text, isError = false) => {
    toast.hidden = false;
    toast.classList.toggle('is-error', isError);
    toast.textContent = text;
    clearTimeout(hideToast);
    hideToast = setTimeout(() => { toast.hidden = true; }, isError ? 8000 : 3000);
};

class RequestError extends Error {
    constructor(message, errors = null) {
        super(message);
        this.errors = errors;
    }
}

const SESSION_ENDED = 'You are no longer signed in. Copy any text you want to keep, then reload the page and sign in.';
const MESSAGES = {
    401: SESSION_ENDED,
    403: 'You do not have permission to do this.',
    404: 'This record no longer exists. Reload the page to see what changed.',
    413: 'These files are too large together. Choose fewer images.',
    419: SESSION_ENDED,
};

// DELETE and PUT are sent as POST with the _method field, because PHP reads form data only from POST
const send = async (url, data) => {
    let response;
    try {
        response = await fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: data,
        });
    } catch {
        throw new RequestError('The server could not be reached. Check your connection and try again.');
    }

    // A user who lost their access is redirected to the sign-in page
    if (response.redirected) throw new RequestError(SESSION_ENDED);
    const body = await response.json().catch(() => null);
    if (response.status === 422 && body?.errors) throw new RequestError('Check the marked fields. Nothing was saved.', body.errors);
    if (!response.ok || !body) throw new RequestError(MESSAGES[response.status] ?? 'Something went wrong. Reload the page to see what was saved, then try again.');
    return body;
};

const describe = (field, id, add) => {
    const ids = new Set((field.getAttribute('aria-describedby') ?? '').split(' ').filter(Boolean));
    if (add) ids.add(id);
    else ids.delete(id);
    field.toggleAttribute('aria-describedby', ids.size > 0);
    if (ids.size) field.setAttribute('aria-describedby', [...ids].join(' '));
};

// The part of a field that the user sees. The text editor sends a hidden field.
const visible = (field) => document.getElementById(field.dataset.shownBy) ?? field;

const control = (form, name) => form.querySelector(`[name="${CSS.escape(name)}"]:not([type="hidden"])`);

const clearError = (field) => {
    if (!field.hasAttribute('aria-invalid')) return;
    const id = `${field.id}-error`;
    field.removeAttribute('aria-invalid');
    describe(field, id, false);
    document.getElementById(id)?.remove();
};

const showFormMessage = (form, text) => {
    const message = form.querySelector('[data-form-message]');
    if (message) {
        message.textContent = text;
        message.hidden = text === '';
    } else if (text) {
        showToast(text, true);
    }
};

const showErrors = (form, error) => {
    const other = [];
    let first = null;

    Object.entries(error.errors ?? {}).forEach(([key, messages]) => {
        // "meta.2.key" is the field meta[2][key]
        const [name, ...parts] = key.split('.');
        const sent = control(form, name + parts.map((part) => `[${part}]`).join(''));
        if (!sent) {
            other.push(...messages);
            return;
        }
        const field = visible(sent);
        const text = document.createElement('span');
        text.className = 'field__error';
        text.id = `${field.id}-error`;
        text.textContent = messages[0];
        field.closest('.field').append(text);
        field.setAttribute('aria-invalid', 'true');
        describe(field, text.id, true);
        if (!first || first.compareDocumentPosition(field) & Node.DOCUMENT_POSITION_PRECEDING) first = field;
    });

    // Errors of an upload have no field of their own, so they are listed
    showFormMessage(form, first === null && other.length ? other.join('\n') : [error.message, ...other].join(' '));
    first?.focus();
};

const setBusy = (form, busy) => {
    const button = form.querySelector('[data-busy-label], button[type="submit"]');
    form.inert = busy;
    form.setAttribute('aria-busy', String(busy));
    button.classList.toggle('is-busy', busy);
    if (busy) {
        button.dataset.label = button.textContent;
        button.textContent = form.dataset.busy ?? 'Saving…';
    } else {
        button.textContent = button.dataset.label;
    }
};

const apply = (form, result) => {
    Object.entries(result.values ?? {}).forEach(([name, value]) => {
        const field = control(form, name);
        if (!field) return;
        if (field.type === 'checkbox') field.checked = field.value === value;
        else field.value = value ?? '';
        field.dispatchEvent(new Event('saved'));
    });
    Object.entries(result.fragments ?? {}).forEach(([name, html]) => {
        const part = document.querySelector(`[data-fragment="${CSS.escape(name)}"]`);
        if (part) part.innerHTML = html;
    });

    // A new sort order can change the order of the sizes
    const list = document.querySelector('[data-sizes]');
    const ids = [...list.children].map((size) => size.dataset.size);
    const order = (result.order ?? []).map(String).filter((id) => ids.includes(id));
    if (order.length && order.join() !== ids.join()) {
        order.forEach((id) => list.append(list.querySelector(`[data-size="${id}"]`)));
    }
};

// Forms with changes that are not saved yet
const changed = new Set();

const submit = async (form, data = new FormData(form)) => {
    if (form.inert) return;
    const fragment = form.closest('[data-fragment]');

    form.querySelectorAll('[aria-invalid]').forEach(clearError);
    showFormMessage(form, '');
    setBusy(form, true);
    try {
        const result = await send(form.action, data);
        setBusy(form, false);
        apply(form, result);
        changed.delete(form);
        showToast(result.message);
        // The form itself is gone when its part of the page was replaced, so the focus moves to its successor
        (fragment ? fragment.querySelector('input[type="file"]') ?? fragment.querySelector('button') : form.querySelector('[data-busy-label]'))?.focus({ preventScroll: true });
    } catch (error) {
        if (!(error instanceof RequestError)) throw error;
        setBusy(form, false);
        showErrors(form, error);
    }
};

const upload = (form, files) => {
    const maxFiles = Number(form.dataset.maxFiles);
    const maxTotal = Number(form.dataset.maxTotal);

    if (files.length === 0 || form.inert) return;
    if (files.length > maxFiles) {
        showFormMessage(form, `Choose up to ${maxFiles} images at a time.`);
        return;
    }
    if (maxTotal && files.reduce((sum, file) => sum + file.size, 0) > maxTotal) {
        showFormMessage(form, `These files are too large together. Choose up to ${Math.floor(maxTotal / 1048576)} MB at a time.`);
        return;
    }
    const data = new FormData();
    files.forEach((file) => data.append('images[]', file));
    submit(form, data);
};

document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-ajax]');
    if (!form) return;
    event.preventDefault();
    if (form.dataset.ajaxConfirm && !window.confirm(form.dataset.ajaxConfirm)) return;
    if (!form.hasAttribute('data-upload')) submit(form);
});

document.addEventListener('change', (event) => {
    if (event.target.type !== 'file') return;
    const form = event.target.closest('form[data-upload]');
    if (!form) return;
    upload(form, [...event.target.files]);
    event.target.value = '';
});

// Drop images on their own area. Elsewhere a dropped file would open in place of the page and lose unsaved text.
const hasFiles = (event) => event.dataTransfer?.types.includes('Files');
const dropzone = (event) => event.target.closest?.('form[data-upload]');

document.addEventListener('dragover', (event) => {
    if (!hasFiles(event)) return;
    event.preventDefault();
    const zone = dropzone(event);
    event.dataTransfer.dropEffect = zone ? 'copy' : 'none';
    zone?.classList.add('is-over');
});
document.addEventListener('dragleave', (event) => {
    const zone = dropzone(event);
    if (zone && !zone.contains(event.relatedTarget)) zone.classList.remove('is-over');
});
document.addEventListener('drop', (event) => {
    if (!hasFiles(event)) return;
    event.preventDefault();
    const zone = dropzone(event);
    if (!zone) return;
    zone.classList.remove('is-over');
    upload(zone, [...event.dataTransfer.files]);
});

document.querySelectorAll('form[data-track]').forEach((form) => {
    ['input', 'change'].forEach((type) => form.addEventListener(type, (event) => {
        changed.add(form);
        clearError(visible(event.target));
    }));
});
window.addEventListener('beforeunload', (event) => {
    if (changed.size) event.preventDefault();
});

// The total volume follows the pack: 6 cans of 12 oz are 72 oz
document.querySelectorAll('form[data-pack]').forEach((form) => {
    const count = control(form, 'product_item_pack_count');
    const note = control(form, 'product_item_pack_note');
    const single = control(form, 'product_item_single_volume');
    const singleUnit = control(form, 'product_item_single_volume_unit');
    const total = control(form, 'product_item_volume');
    const totalUnit = control(form, 'product_item_volume_unit');

    // "4-pack" becomes "6-pack". Any other note is left as it is.
    count.addEventListener('input', () => {
        if (Number(count.value) > 1 && /^\d+-pack$/.test(note.value)) note.value = `${Number(count.value)}-pack`;
    });
    [count, single].forEach((field) => field.addEventListener('input', () => {
        const volume = Number(count.value) * Number(single.value);
        if (!(volume > 0) || !Number.isFinite(volume)) return;
        if (totalUnit.value && totalUnit.value !== singleUnit.value) return;
        total.value = volume.toFixed(2);
        totalUnit.value = singleUnit.value;
        clearError(total);
    }));
});
