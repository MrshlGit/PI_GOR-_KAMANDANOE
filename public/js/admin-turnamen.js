// Dialog event: buka/tutup dialog pembuatan dan tutup saat klik area luar.
document.querySelectorAll('[data-open]').forEach(button => {
  button.addEventListener('click', () => {
    document.getElementById(button.dataset.open)?.showModal();
  });
});

document.querySelectorAll('[data-close]').forEach(button => {
  button.addEventListener('click', () => {
    button.closest('dialog')?.close();
  });
});

document.querySelectorAll('dialog').forEach(dialog => {
  dialog.addEventListener('click', event => {
    if (event.target === dialog) dialog.close();
  });
});

// Form event: batasi tanggal pendaftaran agar tidak melewati tanggal event.
const eventDate = document.getElementById('admin-tn-date');
const eventDeadline = document.getElementById('admin-tn-deadline');
if (eventDate && eventDeadline) {
  const syncEventDeadline = () => {
    eventDeadline.max = eventDate.value || '';
  };
  eventDate.addEventListener('change', syncEventDeadline);
  syncEventDeadline();
}
