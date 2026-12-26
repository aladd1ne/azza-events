import './styles/app.css';
import './animations.js';

const form = document.querySelector('[data-contact-form]');

if (form) {
    const status = form.querySelector('.form__status');
    const fields = [...form.querySelectorAll('[aria-describedby]')];
    const button = form.querySelector('button');

    const messageFor = (field) => {
        const { validity } = field;

        if (validity.valueMissing) {
            return field.type === 'checkbox'
                ? 'Votre accord est nécessaire pour recevoir nos actualités.'
                : 'Ce champ est obligatoire.';
        }
        if (validity.patternMismatch) {
            return 'Saisissez un numéro valide, par exemple 20 123 456.';
        }
        if (validity.typeMismatch) {
            return 'Saisissez une adresse e-mail valide.';
        }

        return field.validationMessage;
    };

    const validate = (field) => {
        const message = messageFor(field);
        field.setAttribute('aria-invalid', String(message !== ''));
        document.getElementById(field.getAttribute('aria-describedby')).textContent = message;

        return message === '';
    };

    form.noValidate = true;

    form.addEventListener('input', ({ target }) => {
        status.textContent = '';
        if (target.getAttribute('aria-invalid') === 'true') {
            validate(target);
        }
    });

    // The browser may restore the page from its cache when going back.
    window.addEventListener('pageshow', () => { button.disabled = false; });

    form.addEventListener('submit', (event) => {
        const invalid = fields.filter((field) => !validate(field));

        if (invalid.length > 0) {
            event.preventDefault();
            status.textContent = '';
            invalid[0].focus();

            return;
        }

        // Avoids double registrations when the button is tapped twice on a slow network.
        button.disabled = true;
    });
}
