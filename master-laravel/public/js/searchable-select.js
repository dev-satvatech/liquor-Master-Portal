// Selects with data-searchable become a Select2 dropdown with a search field. Without JavaScript they stay normal selects.
jQuery(($) => {
    const plain = (text) => text.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();

    document.querySelectorAll('select[data-searchable]').forEach((select) => {
        const label = document.querySelector(`label[for="${CSS.escape(select.id)}"]`);

        // Select2 looks at the select itself, not at a disabled fieldset around it
        if (select.matches(':disabled')) select.disabled = true;

        $(select).select2({
            width: '100%',
            placeholder: select.options[0].value === '' ? select.options[0].text : '',
            allowClear: !select.required,
            dropdownParent: $(select).closest('.field'),
            // Names that start with the search come first: "india" finds India before British Indian Ocean Territory
            sorter: (options) => {
                const search = plain(select.closest('.field').querySelector('.select2-search__field')?.value.trim() ?? '');
                const isLater = (option) => Number(!plain(option.text).startsWith(search));
                return search === '' ? options : options.slice().sort((a, b) => isLater(a) - isLater(b));
            },
        });

        // What the user sees instead of the select. product-page.js shows errors there.
        const box = select.nextElementSibling.querySelector('.select2-selection');
        box.id = `${select.id}-box`;
        select.dataset.shownBy = box.id;
        label.id ||= `${select.id}-label`;
        box.setAttribute('aria-labelledby', `${label.id} ${box.getAttribute('aria-labelledby')}`);
        ['aria-describedby', 'aria-invalid'].filter((name) => select.hasAttribute(name)).forEach((name) => box.setAttribute(name, select.getAttribute(name)));
        label.addEventListener('click', (event) => {
            event.preventDefault();
            box.focus();
        });

        $(select)
            .on('select2:open', () => select.closest('.field').querySelector('.select2-search__field').setAttribute('aria-label', 'Search'))
            // jQuery events do not reach addEventListener, which the product page uses to find unsaved changes
            .on('select2:select select2:clear', () => select.dispatchEvent(new Event('input', { bubbles: true })));
        // The product page sets the saved value
        select.addEventListener('saved', () => $(select).trigger('change.select2'));
    });
});
