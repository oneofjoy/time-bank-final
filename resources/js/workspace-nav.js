export function setupNavGroups(workspace, desktop) {
  const groups = [...workspace.querySelectorAll('[data-nav-group]')];
  if (!groups.length) return () => {};

  const scope = workspace.querySelector('[data-workspace-nav]').dataset.workspaceNav;
  const storageKey = 'timebank.sidebar.groups.' + scope;
  const closed = new Set();
  try {
    const saved = JSON.parse(localStorage.getItem(storageKey));
    if (Array.isArray(saved)) {
      for (const group of groups) {
        if (saved.includes(group.dataset.navGroup)) closed.add(group.dataset.navGroup);
      }
    }
  } catch {
    // Native disclosures remain available when storage is unavailable.
  }

  for (const group of groups) {
    if (group.querySelector('[aria-current="page"]')) closed.delete(group.dataset.navGroup);
  }

  const isCompact = group => desktop.matches && workspace.hasAttribute('data-collapsed') && group.closest('.ws-sidebar');
  const shouldOpen = group => Boolean(isCompact(group)) || !closed.has(group.dataset.navGroup);
  function sync() {
    for (const group of groups) group.open = shouldOpen(group);
  }

  for (const group of groups) {
    group.addEventListener('toggle', () => {
      // Ignore toggle events from restoring state or switching the desktop rail.
      if (isCompact(group) || group.open === shouldOpen(group)) return;
      if (group.open) closed.delete(group.dataset.navGroup);
      else closed.add(group.dataset.navGroup);

      sync();
      try {
        localStorage.setItem(storageKey, JSON.stringify([...closed]));
      } catch {
        // The current page can still show the member's choice.
      }
    });
  }

  return sync;
}
