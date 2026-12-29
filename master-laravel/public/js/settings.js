// Settings page: the manual UTC offset, and saving the timezone without a page reload. Uses jQuery.
jQuery(($) => {
    const $form = $('[data-timezone-form]');
    const $timezone = $form.find('[name="timezone"]');
    const $offset = $form.find('[data-offset]');
    const $button = $form.find('button[type="submit"]');
    const $toast = $('[data-toast]');
    const SESSION_ENDED = 'You are no longer signed in. Reload the page and sign in.';
    const MESSAGES = {
        0: 'The server could not be reached. Check your connection and try again.',
        200: SESSION_ENDED, // The sign-in page came back instead of JSON
        401: SESSION_ENDED,
        403: 'You do not have permission to do this.',
        419: SESSION_ENDED,
    };
    let hideToast;

    const showToast = (text, isError = false) => {
        $toast.text(text).toggleClass('is-error', isError).prop('hidden', false);
        clearTimeout(hideToast);
        hideToast = setTimeout(() => $toast.prop('hidden', true), isError ? 8000 : 3000);
    };

    // Hidden fields are disabled, so the browser does not check or send them
    const showOffset = () => {
        const manual = $timezone.val() === 'manual';
        $offset.prop('hidden', !manual).find(':input').prop('disabled', !manual);
    };

    const clearErrors = () => {
        $form.find('.field__error').remove();
        $form.find('[aria-invalid]').each((index, field) => {
            const hint = `${field.id}-hint`;
            $(field).removeAttr('aria-invalid aria-describedby');
            if (document.getElementById(hint)) $(field).attr('aria-describedby', hint);
        });
    };

    const showErrors = (errors) => {
        const $fields = $.map(errors, (messages, name) => {
            const $field = $form.find(`[name="${name}"]`);
            const id = `${$field.attr('id')}-error`;
            $('<span class="field__error">').attr('id', id).text(messages[0]).appendTo($field.closest('.field'));
            $field.attr({ 'aria-invalid': 'true', 'aria-describedby': `${$field.attr('aria-describedby') ?? ''} ${id}`.trim() });
            return $field;
        });
        $fields[0]?.trigger('focus');
    };

    $timezone.on('change', () => {
        clearErrors();
        showOffset();
    });
    showOffset();

    $form.on('submit', (event) => {
        event.preventDefault();
        if ($button.prop('disabled')) return;
        const label = $button.text();
        const data = $form.serialize();

        clearErrors();
        $button.prop('disabled', true).addClass('is-busy').text('Saving…');
        $.ajax({ url: $form.attr('action'), method: 'POST', data, dataType: 'json' })
            .always(() => $button.prop('disabled', false).removeClass('is-busy').text(label))
            .done((result) => {
                $('[data-current-time]').text(result.current_time);
                showToast(result.message);
            })
            .fail((response) => {
                const errors = response.status === 422 ? response.responseJSON?.errors : null;
                if (errors) showErrors(errors);
                else showToast(MESSAGES[response.status] ?? 'Something went wrong. The timezone was not saved. Try again.', true);
            });
    });
});
