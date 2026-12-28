document.body.dataset.page = 'contact';

const contactForm = document.getElementById('contactForm');

if (contactForm) {
  const fields = [
    {
      input: document.getElementById('c_name'),
      error: document.getElementById('c_name_error'),
      message: 'Please enter your name.',
    },
    {
      input: document.getElementById('c_email'),
      error: document.getElementById('c_email_error'),
      message: 'Enter a valid email address.',
    },
    {
      input: document.getElementById('c_subject'),
      error: document.getElementById('c_subject_error'),
      message: 'Choose a message topic.',
    },
    {
      input: document.getElementById('c_message'),
      error: document.getElementById('c_message_error'),
      message: 'Please enter a message.',
    },
  ];
  const messageField = document.getElementById('c_message');
  const characterCount = document.getElementById('c_message_count');
  const status = document.getElementById('contactFormStatus');

  const validateField = field => {
    const value = field.input.value.trim();
    const valid = value.length > 0 && field.input.checkValidity();
    field.input.setAttribute('aria-invalid', String(!valid));
    field.input.closest('.form-group').classList.toggle('field-invalid', !valid);
    field.error.textContent = valid
      ? ''
      : value.length > 0 && field.input.type === 'email'
        ? 'Enter a valid email address.'
        : field.message;
    return valid;
  };

  fields.forEach(field => {
    field.input.addEventListener('blur', () => validateField(field));
    field.input.addEventListener('input', () => {
      if (field.input.getAttribute('aria-invalid') === 'true') validateField(field);
    });
    field.input.addEventListener('change', () => {
      if (field.input.getAttribute('aria-invalid') === 'true') validateField(field);
    });
  });

  messageField.addEventListener('input', () => {
    characterCount.textContent = `${messageField.value.length} / ${messageField.maxLength}`;
  });

  contactForm.addEventListener('submit', event => {
    status.textContent = '';
    const isValid = fields.map(validateField).every(Boolean);
    if (!isValid) {
      event.preventDefault();
      fields.find(field => field.input.getAttribute('aria-invalid') === 'true').input.focus();
      return;
    }

    status.textContent = 'Sending your message…';
  });
}
