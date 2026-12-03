(() => {
  const form = document.querySelector('.auth-form');
  const fields = form.querySelectorAll('input');
  const status = form.querySelector('.auth-status');
  const password = form.elements.namedItem('password');
  const confirmation = form.elements.namedItem('confirm_password');

  function getFieldError(field) {
    if (!field.validity.valid) return field.validationMessage;
    if (field !== password && field !== confirmation && !field.value.trim()) {
      return `Enter your ${field.labels[0].textContent.toLowerCase()}.`;
    }
    if (field === confirmation && field.value !== password.value) return 'Passwords must match.';
    return '';
  }

  form.addEventListener('submit', (event) => {
    event.preventDefault();

    let firstInvalid;
    for (const field of fields) {
      const message = getFieldError(field);
      const error = document.getElementById(`${field.id}-error`);
      error.textContent = message;
      error.hidden = !message;
      if (message) {
        field.setAttribute('aria-invalid', 'true');
        firstInvalid ??= field;
      } else {
        field.removeAttribute('aria-invalid');
      }
    }

    if (firstInvalid) {
      status.textContent = 'Check the highlighted fields.';
      firstInvalid.focus();
    } else {
      status.textContent = 'Form checked. Account access is currently unavailable.';
    }
  });

  for (const toggle of form.querySelectorAll('[data-password-toggle]')) {
    const field = document.getElementById(toggle.getAttribute('aria-controls'));
    const label = field === confirmation ? 'confirmation password' : 'password';
    toggle.addEventListener('click', () => {
      const reveal = field.type === 'password';
      field.type = reveal ? 'text' : 'password';
      const action = reveal ? 'Hide' : 'Show';
      toggle.textContent = action;
      toggle.setAttribute('aria-label', `${action} ${label}`);
    });
  }

  form.querySelector('fieldset').disabled = false;
})();
