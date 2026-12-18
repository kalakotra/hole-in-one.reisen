/**
 * Filter forms (travel month): submit on change, hide the submit button once JavaScript runs.
 * Without JavaScript the button stays and the form works as a normal GET form.
 */
export function initAutoSubmit() {
    document.querySelectorAll('form[data-autosubmit]').forEach((form) => {
        const button = form.querySelector('[type="submit"]');
        if (button) {
            button.setAttribute('data-autosubmit-hide', '');
        }
        form.querySelectorAll('select').forEach((select) => {
            select.addEventListener('change', () => form.requestSubmit ? form.requestSubmit() : form.submit());
        });
    });
}
