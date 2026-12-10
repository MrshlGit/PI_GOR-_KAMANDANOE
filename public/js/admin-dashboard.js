// Dashboard: animasikan angka ringkasan agar perubahan nilai mudah terlihat.
(() => {
const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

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

  // Grafik booking: ganti periode dengan data dari endpoint dashboard.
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

  // Kalender: navigasi antarbulan dan penanda tanggal hari ini.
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

    const firstWeekdayOffset = (date.getDay() + 6) % 7;
    for (let index = 0; index < firstWeekdayOffset; index++) {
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
if (!document.currentScript?.dataset.adminScrollSection) initAdminDashboard();
})();
