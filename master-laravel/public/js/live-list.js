// Lists with live search: suggestions, and filters and pages without a page reload. Uses jQuery.
// Works on <x-backend::filters suggestions="..."> followed by <x-backend::list-results>.
jQuery(($) => {
    const SEARCH_DELAY = 400;
    const SUGGEST_DELAY = 200;
    const DATE_DELAY = 600;
    const SESSION_ENDED = 'You are no longer signed in. Reload the page and sign in.';
    const MESSAGES = {
        0: 'The server could not be reached. Check your connection and try again.',
        200: SESSION_ENDED, // The sign-in page came back instead of JSON
        401: SESSION_ENDED,
        403: 'You do not have permission to see this list.',
        419: SESSION_ENDED,
        429: 'Too many requests. Wait a moment and try again.',
    };
    const request = (url, data) => $.ajax({
        url,
        data,
        dataType: 'json',
        timeout: 30000,
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
    });

    $('form[data-live-list]').each((index, form) => {
        const $form = $(form);
        const $card = $form.closest('.card');
        const $results = $card.find('[data-list-results]');
        const $error = $card.find('[data-list-error]');
        const $status = $card.find('[data-list-status]');
        const $search = $form.find('[name="q"]');
        const $searchBox = $search.parent();
        const $suggestions = $form.find('[role="listbox"]');
        const fields = () => $form.find('[name]');

        let timer; // Waits for the next letter or filter
        let loading; // The running request for rows
        let shown = location.href; // Address of the rows on the page
        let wanted = shown; // Address of the last rows asked for
        let lastKind; // What changed the address last

        // ---------- Rows ----------

        const filters = () => $form.serializeArray()
            .map(({ name, value }) => ({ name, value: value.trim() }))
            .filter(({ value }) => value !== '');

        const address = (params) => {
            const query = $.param(params);
            return new URL(query ? `${form.action}?${query}` : form.action, location.href).href;
        };

        const setBusy = (busy) => {
            // "inert" also keeps rows from being dragged while they are replaced
            $results.toggleClass('is-loading', busy).attr('aria-busy', String(busy)).prop('inert', busy);
            $searchBox.toggleClass('is-busy', busy);
        };

        const clearError = () => {
            $error.prop('hidden', true);
            $card.find('[aria-invalid]').removeAttr('aria-invalid');
        };

        const showError = (response) => {
            const errors = response.status === 422 ? response.responseJSON?.errors : null;
            const text = errors ? Object.values(errors)[0][0] : MESSAGES[response.status] ?? 'Something went wrong. The list was not updated. Try again.';

            if (errors) {
                const names = Object.keys(errors);
                $card.find(':input[name]').filter((i, field) => names.includes(field.name)).attr('aria-invalid', 'true');
            }
            $error.find('span').text(text);
            $error.find('button').prop('hidden', Boolean(errors)).text(text === SESSION_ENDED ? 'Reload page' : 'Try again')
                .data('reload', text === SESSION_ENDED);
            $error.prop('hidden', false);
        };

        const updatePage = () => {
            const values = Object.fromEntries(filters().map(({ name, value }) => [name, value]));

            $form.find('[data-list-clear]').prop('hidden', $.isEmptyObject(values));
            // Links that start with a filter filled in, such as "Add category" in the chosen department
            $('[data-list-carry]').each((i, link) => {
                const name = link.dataset.listCarry;
                const url = new URL(link.href);
                url.searchParams.delete(name);
                if (values[name]) url.searchParams.set(name, values[name]);
                link.href = url.href;
            });
        };

        // kind: "search", "filter", "page", "rows", "clear", or "history" for the back and forward buttons
        const load = (url, kind) => {
            clearTimeout(timer);
            timer = undefined;
            loading?.abort();
            loading = undefined;
            wanted = url;
            updatePage();

            // Wait until a dragged row is dropped and saved
            if ($results.find('.is-dragging, [data-saving]').length) {
                timer = setTimeout(() => load(url, kind), 200);
                return;
            }

            const focus = $results[0].contains(document.activeElement);
            clearError();
            setBusy(true);

            const current = request(url);
            loading = current;
            current.done((result) => {
                if (loading !== current) return;
                loading = undefined;
                setBusy(false);
                if (typeof result?.html !== 'string') {
                    showError({ status: 500 });
                    return;
                }

                $results.html(result.html);
                $results[0].dispatchEvent(new CustomEvent('list:updated', { bubbles: true }));
                shown = url;
                if (kind !== 'history' && url !== location.href) {
                    // Typing a word is one step for the back button
                    const replace = kind === 'search' && lastKind === 'search';
                    history[replace ? 'replaceState' : 'pushState'](null, '', url);
                }
                lastKind = kind;

                $status.text($results.find('.pager > span').first().text() || $results.find('.empty strong').text());
                if (kind === 'rows') $results.find('#per-page').trigger('focus');
                else if (focus) $results[0].focus({ preventScroll: true });
                if (kind === 'page' && $card[0].getBoundingClientRect().top < 0) $card[0].scrollIntoView();
            }).fail((response) => {
                if (loading !== current) return;
                loading = undefined;
                setBusy(false);
                showError(response);
                if (focus) $results[0].focus({ preventScroll: true });
            });
        };

        // Shows the first page with the values of the form
        const apply = (kind) => {
            const url = address(filters());

            if (kind === 'search' && url === wanted && (loading || url === shown)) return;
            load(url, kind);
        };

        const applyLater = (kind, delay) => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                timer = undefined;
                apply(kind);
            }, delay);
        };

        // ---------- Suggestions ----------

        let suggestTimer;
        let suggesting;
        let active = -1;
        const options = () => $suggestions.children();

        const closeSuggestions = () => {
            clearTimeout(suggestTimer);
            suggesting?.abort();
            suggesting = undefined;
            active = -1;
            $suggestions.prop('hidden', true).empty();
            $search.attr('aria-expanded', 'false').removeAttr('aria-activedescendant');
        };

        const activate = (index) => {
            active = index;
            options().attr('aria-selected', (i) => String(i === index));
            const option = options()[index];
            if (option) {
                $search.attr('aria-activedescendant', option.id);
                option.scrollIntoView({ block: 'nearest' });
            } else {
                $search.removeAttr('aria-activedescendant');
            }
        };

        const choose = (option) => {
            $search.val($(option).data('text'));
            closeSuggestions();
            apply('filter');
        };

        // The text with every match of the search marked. Only text nodes, so names cannot add HTML.
        const marked = (text, search) => {
            const $text = $('<span class="suggestions__text">');
            const lower = text.toLowerCase();
            const find = search.toLowerCase();
            // A few letters change length in lower case, and the positions would not fit then
            let at = find && lower.length === text.length ? lower.indexOf(find) : -1;
            let from = 0;

            while (at !== -1) {
                $text.append(document.createTextNode(text.slice(from, at)), $('<mark>').text(text.slice(at, at + find.length)));
                from = at + find.length;
                at = lower.indexOf(find, from);
            }
            return $text.append(document.createTextNode(text.slice(from)));
        };

        const suggest = () => {
            const search = $search.val().trim();
            const current = request($form.data('suggestions'), filters());

            suggesting = current;
            // The request for the rows shows any error
            current.done((result) => {
                if (suggesting !== current) return;
                suggesting = undefined;
                if (!result?.suggestions?.length || document.activeElement !== $search[0]) {
                    closeSuggestions();
                    return;
                }
                $suggestions.empty().append(result.suggestions.map(({ text, detail }, i) => $('<li role="option" aria-selected="false">')
                    .attr('id', `list-suggestion-${i}`)
                    .data('text', text)
                    .append(marked(text, search), detail ? $('<small>').text(detail) : null)));
                $suggestions.prop('hidden', false).scrollTop(0);
                $search.attr('aria-expanded', 'true');
                activate(-1);
            });
        };

        $search.attr({ role: 'combobox', 'aria-autocomplete': 'list', 'aria-expanded': 'false', 'aria-controls': $suggestions.attr('id') });

        $search.on('input', () => {
            clearTimeout(suggestTimer);
            suggesting?.abort();
            suggesting = undefined;
            if ($search.val().trim() === '') closeSuggestions();
            else suggestTimer = setTimeout(suggest, SUGGEST_DELAY);
            applyLater('search', SEARCH_DELAY);
        });

        $search.on('keydown', (event) => {
            const count = options().length;
            if (event.originalEvent.isComposing || !count) return;

            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                // One place before the first suggestion is the typed text
                const step = event.key === 'ArrowDown' ? 1 : -1;
                activate(((active + 1 + step + count + 1) % (count + 1)) - 1);
            } else if (event.key === 'Enter' && active >= 0) {
                event.preventDefault();
                choose(options()[active]);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                closeSuggestions();
            }
        });
        $search.on('blur', closeSuggestions);
        $suggestions.on('mousedown', (event) => event.preventDefault()); // Keeps the focus in the search field
        $suggestions.on('click', '[role="option"]', (event) => choose(event.currentTarget));

        // ---------- Filters, pages and history ----------

        $form.on('change', 'select, input[type="date"]', (event) => {
            // A date changes with every part that is typed
            if (event.target.type === 'date') applyLater('filter', DATE_DELAY);
            else apply('filter');
        });

        $form.on('submit', (event) => {
            event.preventDefault();
            closeSuggestions();
            apply('filter');
        });

        $card.on('click', '[data-list-clear]', (event) => {
            event.preventDefault();
            closeSuggestions();
            fields().val('');
            load(address([]), 'clear');
            $search.trigger('focus');
        });

        $results.on('click', '.pager__buttons a, [data-list-page]', (event) => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            // A search or filter that is still waiting comes first, and starts at page 1
            if (timer) apply('filter');
            else load(event.currentTarget.href, 'page');
        });

        $results.on('submit', '[data-per-page]', (event) => {
            event.preventDefault();
            const rows = $(event.currentTarget).serializeArray().filter(({ name }) => name.startsWith('per_page'));
            load(address([...filters(), ...rows]), 'rows');
        });

        $error.on('click', 'button', () => {
            if ($error.find('button').data('reload')) location.reload();
            else load(wanted, 'retry');
        });

        $(window).on('popstate', () => {
            const params = new URL(location.href).searchParams;
            fields().each((i, field) => {
                field.value = params.get(field.name) ?? '';
                if (field.selectedIndex === -1) field.value = ''; // A choice that no longer exists
            });
            closeSuggestions();
            load(location.href, 'history');
        });
    });
});
