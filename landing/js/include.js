(() => {
  const mounts = document.querySelectorAll('template[data-include]');

  function loadLocalComponents() {
    return new Promise((resolve, reject) => {
      const script = document.createElement('script');
      script.src = './js/local-components.js';
      script.onload = () => resolve(window.timeBankLocalComponents);
      script.onerror = () => reject(new Error('Could not load local-components.js.'));
      document.head.append(script);
    });
  }

  async function fetchComponent(path) {
    const response = await fetch(path);
    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    return response.text();
  }

  async function loadComponent(mount, localComponents) {
    const path = mount.dataset.include;

    try {
      const html = localComponents ? (await localComponents)[path] : await fetchComponent(path);
      if (!html) throw new Error('Component is empty or missing.');

      mount.innerHTML = html;
      mount.replaceWith(mount.content);
    } catch (error) {
      console.error(`Could not load ${path}`, error);
      const message = document.createElement('p');
      message.className = 'site-container';
      message.setAttribute('role', 'alert');
      message.textContent = 'This part of the page could not be loaded.';
      mount.replaceWith(message);
    }
  }

  async function loadComponents() {
    // Browsers block fetch() for pages opened directly from disk.
    const localComponents = location.protocol === 'file:' ? loadLocalComponents() : null;
    await Promise.all(Array.from(mounts, (mount) => loadComponent(mount, localComponents)));

    if (!location.hash) return;

    // Local fonts can change the height of sections above the anchor.
    await document.fonts.ready;
    const target = document.getElementById(location.hash.slice(1));
    target?.scrollIntoView({ behavior: 'instant' });
  }

  window.timeBankComponentsReady = loadComponents();
})();
