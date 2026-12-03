document.querySelector('[data-form-errors]')?.focus();

for (const form of document.querySelectorAll('[data-image-form]')) {
  const input = form.querySelector('[data-image-file]');
  const preview = form.querySelector('[data-image-preview]');
  const remove = form.querySelector('[data-image-remove]');
  let objectUrl;

  function clearPreview() {
    if (objectUrl) URL.revokeObjectURL(objectUrl);
    objectUrl = undefined;
    preview.hidden = true;
    preview.removeAttribute('src');
  }

  input.addEventListener('change', () => {
    clearPreview();
    const file = input.files[0];
    if (!file) return;
    if (remove) remove.checked = false;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) return;

    objectUrl = URL.createObjectURL(file);
    preview.src = objectUrl;
    preview.hidden = false;
  });

  remove?.addEventListener('change', () => {
    if (remove.checked) {
      input.value = '';
      clearPreview();
    }
  });
}

for (const avatar of document.querySelectorAll('[data-avatar-image]')) {
  const hideBrokenImage = () => { avatar.hidden = true; };
  avatar.addEventListener('error', hideBrokenImage, { once: true });
  if (avatar.complete && !avatar.naturalWidth) hideBrokenImage();
}

const materialForms = document.querySelectorAll('[data-material-form]');
for (const form of materialForms) {
  const input = form.querySelector('[data-material-file]');
  const feedback = form.querySelector('[data-material-selection]');
  const submit = form.querySelector('[data-material-submit]');
  const extensions = input.dataset.extensions.split(',');
  const limit = Number(input.dataset.maxBytes);
  submit.dataset.originalLabel = submit.textContent.trim();

  input.addEventListener('change', () => {
    const file = input.files[0];
    let error = '';
    feedback.hidden = !file;
    if (file) {
      const extension = file.name.split('.').pop().toLowerCase();
      if (!extensions.includes(extension)) error = 'Choose a PDF, DOCX, PPTX, JPEG, or PNG file.';
      else if (file.size === 0) error = 'Choose a file with content.';
      else if (file.size > limit) error = 'This file exceeds the ' + (limit / (1024 * 1024)) + ' MiB limit.';
      const size = file.size >= 1024 * 1024 ? (file.size / (1024 * 1024)).toFixed(1) + ' MiB'
        : file.size >= 1024 ? (file.size / 1024).toFixed(1) + ' KiB' : file.size + ' B';
      feedback.textContent = file.name + ' · ' + size + (error ? ' · ' + error : '');
    }
    feedback.toggleAttribute('data-invalid', !!error);
    input.setCustomValidity(error);
  });

  form.addEventListener('submit', (event) => {
    if (submit.disabled) {
      event.preventDefault();
      return;
    }
    submit.disabled = true;
    submit.textContent = submit.dataset.loadingLabel;
  });
}

if (materialForms.length) {
  window.addEventListener('pageshow', () => {
    for (const form of materialForms) {
      const submit = form.querySelector('[data-material-submit]');
      submit.disabled = false;
      submit.textContent = submit.dataset.originalLabel;
    }
  });
}

for (const form of document.querySelectorAll('[data-slot-form]')) {
  const skill = form.querySelector('[data-slot-skill]');
  const start = form.querySelector('[data-slot-start]');
  const end = form.querySelector('[data-slot-end]');

  function suggestEnd() {
    const duration = Number(skill.selectedOptions[0]?.dataset.duration);
    const startTime = Date.parse(start.value + 'Z');
    if (Number.isFinite(startTime) && duration > 0) {
      end.value = new Date(startTime + duration * 60000).toISOString().slice(0, 16);
    }
  }

  start.addEventListener('change', suggestEnd);
  skill.addEventListener('change', suggestEnd);
}
