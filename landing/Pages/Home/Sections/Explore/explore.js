window.timeBankComponentsReady.then(() => {
  const dialog = document.querySelector('#skill-dialog');
  if (!dialog) return;

  const category = dialog.querySelector('#skill-dialog-category');
  const title = dialog.querySelector('#skill-dialog-title');
  const summary = dialog.querySelector('#skill-dialog-summary');
  const duration = dialog.querySelector('#skill-dialog-duration');
  const cost = dialog.querySelector('#skill-dialog-cost');
  let opener;
  let pressedBackdrop = false;

  function isBackdrop(event) {
    if (event.target !== dialog) return false;

    const { left, right, top, bottom } = dialog.getBoundingClientRect();
    return event.clientX < left || event.clientX > right || event.clientY < top || event.clientY > bottom;
  }

  for (const card of dialog.closest('section').querySelectorAll('.skill-card')) {
    const trigger = card.querySelector('.skill-card-trigger');
    trigger.addEventListener('click', () => {
      category.textContent = card.querySelector('.eyebrow').textContent;
      title.textContent = trigger.firstElementChild.textContent;
      summary.textContent = card.dataset.skillSummary;
      duration.textContent = card.querySelector('.skill-duration').textContent;
      cost.textContent = card.querySelector('[data-credit-minutes]').textContent;
      opener = trigger;
      dialog.showModal();
    });
  }

  dialog.addEventListener('pointerdown', (event) => {
    pressedBackdrop = isBackdrop(event);
  });

  dialog.addEventListener('click', (event) => {
    if (pressedBackdrop && isBackdrop(event)) dialog.close();
    pressedBackdrop = false;
  });

  dialog.addEventListener('close', () => {
    pressedBackdrop = false;
    if (!dialog.open) opener?.focus({ preventScroll: true });
  });
});
