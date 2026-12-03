import './workspace-forms.js';
import { setupNavGroups } from './workspace-nav.js';

const workspace = document.querySelector('[data-workspace]');

if (workspace) {
  const content = workspace.querySelector('main');
  if (content?.querySelector('.ws-stat-value, .ws-activity-stats') && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    import('./workspace-motion.js').then(({ animateWorkspaceCounts }) => animateWorkspaceCounts(content));
  }

  const learningActivity = workspace.querySelector('[data-learning-activity]');
  if (learningActivity) {
    import('./learning-activity.js').then(({ initLearningActivity }) => initLearningActivity(learningActivity));
  }

  const sidebarToggle = workspace.querySelector('[data-sidebar-toggle]');
  const desktop = window.matchMedia('(min-width: 64rem)');
  const drawer = workspace.querySelector('#workspace-navigation');
  const dialogTriggers = new WeakMap();
  const preference = 'timebank.sidebar.collapsed';
  const syncNavGroups = setupNavGroups(workspace, desktop);

  function setCollapsed(collapsed) {
    workspace.toggleAttribute('data-collapsed', collapsed);
    sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
    const label = collapsed ? 'Expand sidebar' : 'Collapse sidebar';
    sidebarToggle.setAttribute('aria-label', label);
    sidebarToggle.title = label;
    syncNavGroups();
  }

  try {
    setCollapsed(localStorage.getItem(preference) === 'true');
  } catch {
    setCollapsed(false);
  }

  sidebarToggle.addEventListener('click', () => {
    const collapsed = !workspace.hasAttribute('data-collapsed');
    setCollapsed(collapsed);
    try {
      localStorage.setItem(preference, String(collapsed));
    } catch {
      // The current view can still be toggled when storage is unavailable.
    }
  });

  desktop.addEventListener('change', ({ matches }) => {
    syncNavGroups();
    if (matches && drawer.open) {
      dialogTriggers.set(drawer, sidebarToggle);
      drawer.close();
    }
  });

  for (const dialog of workspace.querySelectorAll('dialog')) {
    let backdropPress = false;

    dialog.addEventListener('pointerdown', (event) => {
      backdropPress = event.target === dialog;
    });

    dialog.addEventListener('click', (event) => {
      if (event.target === dialog && backdropPress) {
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right ||
            event.clientY < bounds.top || event.clientY > bounds.bottom) {
          dialog.close();
        }
      }
    });

    dialog.addEventListener('close', () => {
      const trigger = dialogTriggers.get(dialog);
      if (trigger?.getClientRects().length) trigger.focus();
      dialogTriggers.delete(dialog);
    });
  }

  workspace.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-dialog-open]');
    if (trigger) {
      const dialog = document.getElementById(trigger.dataset.dialogOpen);
      if (dialog instanceof HTMLDialogElement && !dialog.open) {
        dialogTriggers.set(dialog, trigger);
        dialog.showModal();
      }
    }

    event.target.closest('[data-dialog-close]')?.closest('dialog')?.close();

    const flash = event.target.closest('[data-flash-dismiss]')?.closest('[data-flash]');
    if (flash) {
      flash.remove();
      workspace.querySelector('main').focus();
    }

    for (const openMenu of workspace.querySelectorAll('[data-dropdown][open]')) {
      if (!openMenu.contains(event.target)) openMenu.open = false;
    }
  });

  workspace.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || event.defaultPrevented) return;

    const openMenu = event.target.closest('[data-dropdown][open]');
    if (openMenu) {
      openMenu.open = false;
      openMenu.querySelector('summary').focus();
    }
  });

  workspace.setAttribute('data-enhanced', '');
}
