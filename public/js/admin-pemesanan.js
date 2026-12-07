// Booking loket: hitung ulang total saat lapangan atau durasi berubah.
(() => {
  const form = document.getElementById('offline-booking-form');
  if (!form) return;

  const court = form.elements.id_lapangan;
  const duration = form.elements.durasi;
  const estimate = form.querySelector('[data-offline-estimate]');
  const formatCurrency = new Intl.NumberFormat('id-ID');

  const updateEstimate = () => {
    const price = Number(court.selectedOptions[0]?.dataset.price || 0);
    const hours = Number(duration.value || 0);
    estimate.textContent = `Rp ${formatCurrency.format(price * hours)}`;
  };

  court.addEventListener('change', updateEstimate);
  duration.addEventListener('input', updateEstimate);
  updateEstimate();
})();
