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

// Ask before a form that cannot be undone is sent
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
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
