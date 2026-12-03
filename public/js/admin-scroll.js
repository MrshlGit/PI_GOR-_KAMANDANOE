(() => {
  const main = document.querySelector('[data-admin-scroll-main]');
  const menu = document.querySelector('.menu');
  if (!main || !menu) return;

  const links = [...menu.querySelectorAll('a[data-admin-section][data-admin-route]')];
  if (links.length < 2) return;

  const currentLink = links.find(link => link.classList.contains('on'));
  if (!currentLink) return;
  const requestedHash = window.location.hash.slice(1);
  const sectionHeadings = {
    dashboard: { label: 'Dashboard', title: 'Halaman Utama' },
    lapangan: { label: 'Lapangan', title: 'Manajemen Lapangan' },
    akun: { label: 'Account', title: 'Manajemen Akun' },
    turnamen: { label: 'Turnamen', title: 'Manajemen Turnamen' },
    pemesanan: { label: 'Pemesanan', title: 'Manajemen Pemesanan' },
    'laporan-keuangan': { label: 'Keuangan', title: 'Laporan Keuangan' }
  };
  const currentId = `admin-section-${currentLink.dataset.adminSection}`;
  const currentSection = document.createElement('section');
  currentSection.className = 'admin-scroll-section';
  currentSection.id = currentId;
  currentSection.dataset.adminSection = currentLink.dataset.adminSection;
  while (main.firstChild) currentSection.appendChild(main.firstChild);

  const scopeSectionIds = section => {
    section.querySelectorAll('.burger[id], #tbody').forEach(element => element.removeAttribute('id'));
    section.querySelectorAll('.modal[id]').forEach(modal => {
      const previousId = modal.id;
      const scopedId = `${section.dataset.adminSection}-${previousId}`;
      modal.id = scopedId;
      section.querySelectorAll('[data-modal]').forEach(trigger => {
        if (trigger.dataset.modal === previousId) trigger.dataset.modal = scopedId;
      });
    });
  };
  scopeSectionIds(currentSection);

  const prepareSection = (section, link) => {
    const toolbar = section.querySelector('.top');
    const titleContainer = toolbar?.querySelector('.judul');
    const title = titleContainer?.querySelector('h1')?.textContent.trim();
    if (!toolbar || !title) return;
    const headingCopy = sectionHeadings[link.dataset.adminSection] || {
      label: link.textContent.trim(),
      title
    };

    const heading = document.createElement('header');
    heading.className = 'admin-section-heading';

    const label = document.createElement('span');
    label.className = 'admin-section-label';
    label.textContent = headingCopy.label;

    const headingTitle = document.createElement('h1');
    headingTitle.textContent = headingCopy.title;

    heading.append(label, headingTitle);
    const subtitle = titleContainer.querySelector('.muted');
    if (subtitle) heading.append(subtitle.cloneNode(true));

    titleContainer.remove();
    toolbar.classList.add('admin-section-toolbar');
    toolbar.insertAdjacentElement('beforebegin', heading);
  };
  prepareSection(currentSection, currentLink);

  const sections = new Map([[currentLink.dataset.adminSection, currentSection]]);
  let ready = false;

  const showLoadError = (section, link, message) => {
    const error = document.createElement('div');
    error.className = 'admin-scroll-error';
    error.setAttribute('role', 'alert');
    error.innerHTML = `${message} <a href="${link.dataset.adminRoute}">Buka halaman ini</a>.`;
    section.appendChild(error);
  };

  const addStylesheets = parsedPage => {
    parsedPage.querySelectorAll('link[rel~="stylesheet"][href]').forEach(link => {
      const url = new URL(link.href, window.location.href);
      const alreadyLoaded = [...document.querySelectorAll('link[rel~="stylesheet"]')]
        .some(existing => existing.href === url.href);
      if (alreadyLoaded) return;

      const stylesheet = document.createElement('link');
      stylesheet.rel = 'stylesheet';
      stylesheet.href = url.href;
      document.head.appendChild(stylesheet);
    });
  };

  const runPageScripts = async (parsedPage, section) => {
    const scripts = [...parsedPage.querySelectorAll('script')].filter(script => {
      if (script.src) {
        const url = new URL(script.src, window.location.href);
        return url.origin === window.location.origin
          && !url.pathname.endsWith('/js/admin.js')
          && !url.pathname.endsWith('/js/admin-scroll.js');
      }
      return script.textContent.trim() !== '';
    });

    for (const original of scripts) {
      const script = document.createElement('script');
      if (original.type) script.type = original.type;
      if (original.src) {
        script.src = new URL(original.src, window.location.href).href;
        try {
          await new Promise((resolve, reject) => {
            script.addEventListener('load', resolve, { once: true });
            script.addEventListener('error', () => reject(new Error(`Gagal memuat ${script.src}`)), { once: true });
            document.body.appendChild(script);
          });
        } catch (error) {
          console.error(error);
          showLoadError(section, links.find(link => section.id === `admin-section-${link.dataset.adminSection}`), 'Fitur pada bagian ini gagal dimuat.');
        }
      } else {
        script.textContent = original.textContent;
        document.body.appendChild(script);
      }
    }
  };

  const loadSection = async link => {
    const response = await fetch(link.dataset.adminRoute, {
      credentials: 'same-origin',
      headers: { Accept: 'text/html' }
    });
    if (!response.ok) throw new Error(`Gagal memuat ${link.dataset.adminRoute}: ${response.status}`);

    const parsedPage = new DOMParser().parseFromString(await response.text(), 'text/html');
    const pageMain = parsedPage.querySelector('[data-admin-scroll-main]');
    if (!pageMain) throw new Error(`Konten admin tidak ditemukan pada ${link.dataset.adminRoute}`);

    addStylesheets(parsedPage);
    const section = document.createElement('section');
    section.className = 'admin-scroll-section';
    section.id = `admin-section-${link.dataset.adminSection}`;
    section.dataset.adminSection = link.dataset.adminSection;
    while (pageMain.firstChild) section.appendChild(pageMain.firstChild);
    scopeSectionIds(section);
    prepareSection(section, link);
    return { section, parsedPage };
  };

  const setActiveLink = sectionId => {
    main.querySelectorAll('.admin-scroll-section').forEach(section => {
      section.classList.toggle('is-active', section.id === sectionId);
    });
    links.forEach(link => {
      const isActive = `admin-section-${link.dataset.adminSection}` === sectionId;
      link.classList.toggle('on', isActive);
      if (isActive) link.setAttribute('aria-current', 'location');
      else link.removeAttribute('aria-current');
    });
    window.history.replaceState(null, '', `#${sectionId}`);
  };

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const revealObserver = !reduceMotion && 'IntersectionObserver' in window
    ? new IntersectionObserver(entries => {
      entries.forEach(entry => {
        entry.target.classList.toggle('admin-reveal-visible', entry.isIntersecting);
        entry.target.classList.toggle('admin-reveal-pending', !entry.isIntersecting);
      });
    }, { threshold: 0 })
    : null;

  const activeObserver = 'IntersectionObserver' in window
    ? new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) setActiveLink(entry.target.id);
      });
    }, { rootMargin: '-40% 0px -50% 0px', threshold: 0 })
    : null;

  const observeSection = section => {
    const revealTargets = section.querySelectorAll(
      '.admin-section-heading, .top, .box, .stats > .stat, .admin-tn-tabs > *, .tabs > *, .tbl tbody tr, .admin-tn-card, .feedback-card, .court-card'
    );
    revealTargets.forEach((element, index) => {
      element.style.setProperty('--reveal-order', index);
      element.classList.add('admin-reveal-pending');
      if (element.matches('.admin-tn-card, .feedback-card, .court-card')) {
        element.classList.add(index % 2 === 0 ? 'admin-reveal-from-left' : 'admin-reveal-from-right');
      }
      if (revealObserver) revealObserver.observe(element);
      else element.classList.replace('admin-reveal-pending', 'admin-reveal-visible');
    });
    if (activeObserver) activeObserver.observe(section);
  };
  setActiveLink(currentSection.id);
  observeSection(currentSection);
  main.appendChild(currentSection);

  document.addEventListener('click', event => {
    const link = event.target.closest('.menu a[data-admin-section]');
    if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();

    const section = sections.get(link.dataset.adminSection);
    if (!ready || !section) {
      window.location.assign(link.dataset.adminRoute);
      return;
    }

    setActiveLink(section.id);
    section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    document.querySelector('#sb')?.classList.remove('open');
  });

  Promise.all(links.map(async link => {
    if (link === currentLink) return;
    try {
      const loaded = await loadSection(link);
      sections.set(link.dataset.adminSection, loaded.section);
      sections.get(link.dataset.adminSection).dataset.pendingScripts = 'true';
      loaded.section.__parsedPage = loaded.parsedPage;
    } catch (error) {
      console.error(error);
      const section = document.createElement('section');
      section.className = 'admin-scroll-section';
      section.id = `admin-section-${link.dataset.adminSection}`;
      section.dataset.adminSection = link.dataset.adminSection;
      prepareSection(section, link);
      showLoadError(section, link, 'Bagian ini tidak dapat dimuat.');
      sections.set(link.dataset.adminSection, section);
    }
  })).then(async () => {
    links.forEach(link => {
      const section = sections.get(link.dataset.adminSection);
      main.appendChild(section);
      observeSection(section);
    });

    for (const link of links) {
      const section = sections.get(link.dataset.adminSection);
      if (section.dataset.pendingScripts !== 'true') continue;
      delete section.dataset.pendingScripts;
      await runPageScripts(section.__parsedPage, section);
      delete section.__parsedPage;
    }

    const dashboard = sections.get('dashboard');
    if (dashboard && dashboard !== currentSection) window.initAdminDashboard?.(dashboard);
    ready = true;

    const hashSection = sections.get(requestedHash.replace(/^admin-section-/, ''));
    const startingSection = hashSection || (currentLink !== links[0] ? currentSection : null);
    if (startingSection) {
      setActiveLink(startingSection.id);
      window.setTimeout(() => startingSection.scrollIntoView({ behavior: 'smooth', block: 'start' }), 100);
    }
  });
})();
