const $  = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];

// Navigasi admin: buka/tutup sidebar pada layar kecil.
document.addEventListener('click', e => {
  const burger = e.target.closest('.burger');
  const sb = $('#sb');
  if (burger) {
    sb?.classList.toggle('open');
    return;
  }
  if (sb && !sb.contains(e.target)) sb.classList.remove('open');
});

// Modal bersama: isi field dari tombol pemicu dan kelola visibilitas password.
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

// Notifikasi sementara setelah aksi admin.
const toast = $('#toast');
if (toast) {
  setTimeout(() => {
    toast.classList.add('pergi');
    setTimeout(() => toast.remove(), 350);
  }, 3500);
}
