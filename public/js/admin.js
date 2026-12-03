const $  = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];

document.addEventListener('click', e => {
  const burger = e.target.closest('.burger');
  const sb = $('#sb');
  if (burger) {
    sb?.classList.toggle('open');
    return;
  }
  if (sb && !sb.contains(e.target)) sb.classList.remove('open');
});

const bukaModal = modal => {
  modal.classList.add('open');
  document.body.classList.add('lock');
  modal.querySelector('input:not([type=hidden]):not([type=password]), select')?.focus();
};

const tutupModal = modal => {
  modal.classList.remove('open');
  if (!$('.modal.open')) document.body.classList.remove('lock');
};

const resetPasswordToggles = modal => {
  $$('[data-toggle-password]', modal).forEach(button => {
    const input = button.closest('.password-field')?.querySelector('input');
    const [eye, eyeOff] = $$('svg', button);
    if (input) input.type = 'password';
    if (eye) eye.hidden = false;
    if (eyeOff) eyeOff.hidden = true;
    button.setAttribute('aria-pressed', 'false');
    button.setAttribute('aria-label', 'Tampilkan password');
  });
};

document.addEventListener('click', e => {
  const tombolPassword = e.target.closest('[data-toggle-password]');
  if (tombolPassword) {
    const input = tombolPassword.closest('.password-field')?.querySelector('input');
    if (!input) return;

    const terlihat = input.type === 'password';
    const [eye, eyeOff] = $$('svg', tombolPassword);
    input.type = terlihat ? 'text' : 'password';
    if (eye) eye.hidden = terlihat;
    if (eyeOff) eyeOff.hidden = !terlihat;
    tombolPassword.setAttribute('aria-pressed', String(terlihat));
    tombolPassword.setAttribute(
      'aria-label',
      `${terlihat ? 'Sembunyikan' : 'Tampilkan'} ${input.name === 'password' ? 'password' : 'teks'}`
    );
    return;
  }

  const pemicu = e.target.closest('[data-modal]');
  if (pemicu) {
    const section = pemicu.closest('.admin-scroll-section');
    const modal = section
      ? $$('.modal', section).find(element => element.id === pemicu.dataset.modal)
      : $('#' + pemicu.dataset.modal);
    if (!modal) return;
    if (pemicu.dataset.status) modal.dataset.status = pemicu.dataset.status;
    const form = $('form', modal);
    form?.reset();
    resetPasswordToggles(modal);
    if (form) form.action = pemicu.dataset.action || '';
    $$('[data-isi]', modal).forEach(el => {
      const nilai = pemicu.dataset[el.dataset.isi];
      if (nilai === undefined) return;
      if (el.matches('input, select')) el.value = nilai;
      else el.textContent = nilai;
    });
    bukaModal(modal);
    return;
  }

  const modal = e.target.closest('.modal');
  if (modal && (e.target === modal || e.target.closest('[data-tutup]'))) tutupModal(modal);
});

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') $$('.modal.open').forEach(tutupModal);
});

if ($('.modal.open')) document.body.classList.add('lock');

const toast = $('#toast');
if (toast) {
  setTimeout(() => {
    toast.classList.add('pergi');
    setTimeout(() => toast.remove(), 350);
  }, 3500);
}

const initAdminDashboard = (root = document) => {
  $$('[data-count]', root).forEach(element => {
    const number = +element.dataset.count;
    const start = performance.now();
    const duration = 900;
    (function animate(now) {
      const progress = Math.min((now - start) / duration, 1);
      element.textContent = Math.round(number * (1 - Math.pow(1 - progress, 3))).toLocaleString('id-ID');
      if (progress < 1) requestAnimationFrame(animate);
    })(start);
  });

  const grafik = $('#grafik', root);
  if (grafik) {
    const area = $('#grafik-area', grafik);
    const caption = $('#grafik-ket', grafik);
    const buttons = $$('[data-periode]', grafik);

    const renderChart = data => {
      const maximum = Math.max(1, ...data.data.map(item => item.jumlah));
      area.style.setProperty('--kolom', data.data.length);
      area.innerHTML = data.data.map((item, index) => {
        const height = item.jumlah ? Math.max(4, (item.jumlah / maximum) * 100) : 0;
        return `<div class="day" title="${item.judul}: ${item.jumlah} booking">
          <span class="lbl">${item.label}</span>
          <div class="bars" style="--n:${index}"><i style="height:${height}%"></i></div>
          <b class="nilai">${item.jumlah}</b>
        </div>`;
      }).join('');
      caption.textContent = `${data.keterangan} · ${data.total} booking`;
    };

    renderChart(JSON.parse(grafik.dataset.awal));
    buttons.forEach(button => button.addEventListener('click', async () => {
      if (button.classList.contains('on')) return;
      const previous = buttons.find(item => item.classList.contains('on'));
      buttons.forEach(item => item.classList.toggle('on', item === button));
      area.classList.add('muat');
      try {
        const response = await fetch(`${grafik.dataset.url}?periode=${button.dataset.periode}`, {
          headers: { Accept: 'application/json' }
        });
        if (!response.ok) throw new Error(response.status);
        renderChart(await response.json());
      } catch {
        buttons.forEach(item => item.classList.toggle('on', item === previous));
        caption.textContent = 'Gagal memuat grafik, coba lagi.';
      }
      area.classList.remove('muat');
    }));
  }

  const calendar = $('#admin-calendar', root);
  if (!calendar) return;

  const monthLabel = $('[data-calendar-month]', calendar);
  const daysArea = $('[data-calendar-days]', calendar);
  const date = new Date();
  date.setDate(1);

  const renderCalendar = () => {
    const year = date.getFullYear();
    const month = date.getMonth();
    const dayCount = new Date(year, month + 1, 0).getDate();
    const today = new Date();
    const fragment = document.createDocumentFragment();

    monthLabel.textContent = date.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
    daysArea.setAttribute('aria-label', `Tanggal bulan ${monthLabel.textContent}`);

    for (let index = 0; index < date.getDay(); index++) {
      const empty = document.createElement('span');
      empty.className = 'calendar-empty';
      empty.setAttribute('aria-hidden', 'true');
      fragment.appendChild(empty);
    }

    for (let day = 1; day <= dayCount; day++) {
      const cell = document.createElement('span');
      const isToday = day === today.getDate()
        && month === today.getMonth()
        && year === today.getFullYear();
      cell.className = `calendar-day${isToday ? ' hari-ini' : ''}`;
      cell.textContent = day;
      if (isToday) cell.setAttribute('aria-current', 'date');
      fragment.appendChild(cell);
    }

    daysArea.replaceChildren(fragment);
  };

  $('[data-calendar-prev]', calendar).addEventListener('click', () => {
    date.setMonth(date.getMonth() - 1);
    renderCalendar();
  });
  $('[data-calendar-next]', calendar).addEventListener('click', () => {
    date.setMonth(date.getMonth() + 1);
    renderCalendar();
  });
  renderCalendar();
};

window.initAdminDashboard = initAdminDashboard;
initAdminDashboard();
