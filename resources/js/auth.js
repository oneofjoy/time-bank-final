for (const toggle of document.querySelectorAll('[data-password-toggle]')) {
  const field = document.getElementById(toggle.getAttribute('aria-controls'));
  const label = toggle.dataset.passwordToggle;

  function updateVisibility(revealed) {
    const action = revealed ? 'Hide' : 'Show';
    field.type = revealed ? 'text' : 'password';
    toggle.textContent = action;
    toggle.setAttribute('aria-label', action + ' ' + label);
  }

  toggle.hidden = false;
  toggle.addEventListener('click', () => updateVisibility(field.type === 'password'));
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
      field.value = '';
      updateVisibility(false);
    }
  });
}

for (const form of document.querySelectorAll('[data-auth-form]')) {
  const button = form.querySelector('[data-pending-label]');
  const label = button.querySelector('[data-submit-label]');
  const initialLabel = label.textContent;

  form.addEventListener('submit', (event) => {
    if (button.disabled) {
      event.preventDefault();
      return;
    }

    button.disabled = true;
    label.textContent = button.dataset.pendingLabel;
  });

  window.addEventListener('pageshow', () => {
    button.disabled = false;
    label.textContent = initialLabel;
  });
}

document.querySelector('[data-auth-errors]')?.focus();
