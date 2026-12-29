// Mobile side menu
const app = document.getElementById('app');
const toggle = document.querySelector('[data-nav-toggle]');

if (app && toggle) {
    const setOpen = (open) => {
        app.classList.toggle('is-nav-open', open);
        toggle.setAttribute('aria-expanded', String(open));
    };

    toggle.addEventListener('click', () => setOpen(!app.classList.contains('is-nav-open')));
    document.querySelector('[data-nav-close]')?.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') setOpen(false);
    });
}

// Show or hide the password
document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.getAttribute('aria-controls'));

    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
});

// Copy the value of a field. The button stays hidden where the browser does not allow it, such as on a site without HTTPS.
document.querySelectorAll('[data-copy]').forEach((button) => {
    if (!navigator.clipboard) return;
    const input = document.getElementById(button.dataset.copy);
    const label = button.textContent;

    button.hidden = false;
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(input.value);
            button.textContent = 'Copied';
            setTimeout(() => { button.textContent = label; }, 2000);
        } catch {
            input.select();
        }
    });
});

// Ask before a form that cannot be undone is sent, also a form that was added to the page later
document.addEventListener('submit', (event) => {
    const question = event.target.dataset.confirm;
    if (question && !window.confirm(question)) event.preventDefault();
});

// Check chosen files before the upload: the server cannot show a message when the total is too large
document.querySelectorAll('input[type="file"][data-max-total]').forEach((input) => {
    const errors = document.getElementById(`${input.id}-error`);

    input.addEventListener('change', () => {
        const files = [...input.files];
        const maxFiles = Number(input.dataset.maxFiles);
        const maxTotal = Number(input.dataset.maxTotal);
        const total = files.reduce((sum, file) => sum + file.size, 0);
        let text = '';

        if (files.length > maxFiles) text = `Choose up to ${maxFiles} images at a time.`;
        else if (maxTotal && total > maxTotal) text = `These files are too large together. Choose up to ${Math.floor(maxTotal / 1048576)} MB at a time.`;

        errors.replaceChildren();
        input.toggleAttribute('aria-invalid', false);
        if (!text) return;
        const message = document.createElement('span');
        message.textContent = text;
        errors.append(message);
        input.setAttribute('aria-invalid', 'true');
        input.value = '';
    });
});

// Offer only the groups that belong to the value of another select, such as parent categories in the chosen department
document.querySelectorAll('select[data-groups-from]').forEach((select) => {
    const source = document.getElementById(select.dataset.groupsFrom);
    const update = () => {
        select.querySelectorAll('optgroup').forEach((group) => {
            group.disabled = group.hidden = group.dataset.group !== source.value;
        });
        if (select.selectedOptions[0]?.closest('optgroup')?.disabled) select.value = '';
    };

    source.addEventListener('change', update);
    update();
});

// Add and remove groups of fields. A new group is a copy of the <template>, with the next number in its field names.
document.querySelectorAll('[data-rows]').forEach((section) => {
    const list = section.querySelector('[data-rows-list]');
    const add = section.querySelector('[data-row-add]');
    let next = Number(section.dataset.rows);

    add.hidden = false;
    add.addEventListener('click', () => {
        list.insertAdjacentHTML('beforeend', section.querySelector('template').innerHTML.replaceAll('__INDEX__', next++));
        list.lastElementChild.querySelector('input').focus();
    });
    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-row-remove]');
        if (!button) return;
        button.closest('[data-row]').remove();
        add.focus();
    });
});

// Rows per page: apply a listed number at once, and ask for the number after "Custom"
const setUpPerPage = (form) => {
    const select = form.querySelector('select');
    const number = form.querySelector('input[type="number"]');
    const button = form.querySelector('button');
    const update = () => {
        const custom = select.value === 'custom';
        number.hidden = button.hidden = !custom;
        number.disabled = !custom;
        return custom;
    };

    select.addEventListener('change', () => {
        if (update()) number.select();
        else form.requestSubmit();
    });
    update();
};

// Change the order of table rows with a drag handle or the arrow keys.
// A row moves among the rows of its own data-group, together with the rows below it whose data-branch starts with its own.
const setUpSorting = (body) => {
    const message = body.closest('.card').querySelector('[data-list-message]');
    let saving = Promise.resolve();
    let unsaved = 0;
    let failed = false;
    let hideMessage;

    const block = (row) => {
        const rows = [row];
        let next = row.nextElementSibling;
        while (next?.dataset.branch.startsWith(row.dataset.branch)) {
            rows.push(next);
            next = next.nextElementSibling;
        }
        return rows;
    };
    const siblings = (row) => [...body.rows].filter((other) => other.dataset.group === row.dataset.group);
    const neighbours = (row) => {
        const all = siblings(row);
        const index = all.indexOf(row);
        return { after: all[index - 1] ?? null, before: all[index + 1] ?? null };
    };

    // Moves the other rows around the block, so the handle keeps the focus and the pointer
    const place = (row, target, after) => {
        const moving = block(row);
        const end = moving[moving.length - 1];
        const targetRows = block(target);
        const last = targetRows[targetRows.length - 1];

        if (row.compareDocumentPosition(target) & Node.DOCUMENT_POSITION_FOLLOWING) {
            const stop = after ? last.nextElementSibling : target;
            while (end.nextElementSibling !== stop) body.insertBefore(end.nextElementSibling, row);
        } else {
            const stop = after ? last : target.previousElementSibling;
            while (row.previousElementSibling !== stop) body.insertBefore(row.previousElementSibling, end.nextElementSibling);
        }
    };

    const show = (text, isError = false) => {
        message.hidden = false;
        message.classList.toggle('is-error', isError);
        message.textContent = text;
        clearTimeout(hideMessage);
        if (!isError) hideMessage = setTimeout(() => { message.hidden = true; }, 3000);
    };

    const send = async (url, data) => {
        const response = await fetch(url, {
            method: 'PUT',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify(data),
        });
        if (!response.ok) throw new Error(String(response.status));
        return response.json();
    };

    // Moves are saved one after another, in the order they were made
    const save = (row) => {
        const { after, before } = neighbours(row);
        const url = row.querySelector('[data-drag-handle]').dataset.url;
        const data = { after: after?.dataset.id ?? null, before: before?.dataset.id ?? null };

        unsaved += 1;
        body.toggleAttribute('data-saving', true);
        saving = saving.then(async () => {
            if (failed) return;
            try {
                const result = await send(url, data);
                [...body.rows].forEach((other) => {
                    const order = result.orders[other.dataset.id];
                    if (order !== undefined) other.querySelector('[data-sort-order]').textContent = order;
                });
                show(result.message);
            } catch {
                failed = true;
                body.querySelectorAll('[data-drag-handle]').forEach((handle) => { handle.disabled = true; });
                show('The new order was not saved. Reload the page to see the saved order, then try again.', true);
            }
        }).finally(() => {
            unsaved -= 1;
            body.toggleAttribute('data-saving', unsaved > 0);
        });
    };

    body.querySelectorAll('[data-drag-handle]').forEach((handle) => {
        const row = handle.closest('tr');

        handle.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowUp' && event.key !== 'ArrowDown') return;
            event.preventDefault();
            if (body.classList.contains('is-dragging')) return;
            const { after, before } = neighbours(row);
            const target = event.key === 'ArrowUp' ? after : before;
            if (!target) return;
            place(row, target, target === before);
            row.scrollIntoView({ block: 'nearest' });
            save(row);
        });

        handle.addEventListener('pointerdown', (event) => {
            if (event.button !== 0 || !event.isPrimary || failed) return;
            const start = neighbours(row);
            const moving = block(row);
            let y = event.clientY;
            let frame;

            const update = () => {
                const others = siblings(row).filter((other) => other !== row);
                const next = others.find((other) => {
                    const rows = block(other);
                    return y < (rows[0].getBoundingClientRect().top + rows[rows.length - 1].getBoundingClientRect().bottom) / 2;
                });
                if (next) place(row, next, false);
                else if (others.length) place(row, others[others.length - 1], true);
            };
            // Scroll while the pointer is near the top bar or the bottom of the window
            const scroll = () => {
                const top = document.querySelector('.topbar')?.getBoundingClientRect().bottom ?? 0;
                const step = y < top + 40 ? -10 : y > window.innerHeight - 60 ? 10 : 0;
                if (step) {
                    window.scrollBy(0, step);
                    update();
                }
                frame = requestAnimationFrame(scroll);
            };
            const move = (moveEvent) => {
                if (moveEvent.pointerId !== event.pointerId) return;
                y = moveEvent.clientY;
                frame ??= requestAnimationFrame(scroll);
                update();
            };
            const finish = (cancelled) => {
                cancelAnimationFrame(frame);
                listeners.abort();
                body.classList.remove('is-dragging');
                moving.forEach((other) => other.classList.remove('is-moving'));
                if (cancelled) {
                    if (start.before) place(row, start.before, false);
                    else if (start.after) place(row, start.after, true);
                    return;
                }
                const now = neighbours(row);
                if (now.after !== start.after || now.before !== start.before) save(row);
            };

            const listeners = new AbortController();
            const options = { signal: listeners.signal };
            handle.setPointerCapture(event.pointerId);
            handle.addEventListener('pointermove', move, options);
            handle.addEventListener('pointerup', () => finish(false), options);
            handle.addEventListener('pointercancel', () => finish(true), options);
            document.addEventListener('keydown', (keyEvent) => {
                if (keyEvent.key === 'Escape') finish(true);
            }, options);
            body.classList.add('is-dragging');
            moving.forEach((other) => other.classList.add('is-moving'));
        });
    });
};

// Lists with live search replace their rows and send "list:updated", see live-list.js
const setUpList = (root) => {
    root.querySelectorAll('form[data-per-page]').forEach(setUpPerPage);
    root.querySelectorAll('tbody[data-sortable]').forEach(setUpSorting);
};

setUpList(document);
document.addEventListener('list:updated', (event) => setUpList(event.target));
