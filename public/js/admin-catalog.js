document.querySelectorAll('.admin-catalog-page .catalog-file-dropzone input[type="file"]').forEach(input => {
  const fileName = input.closest('.catalog-file-dropzone').querySelector('[data-file-name]');

  input.addEventListener('change', () => {
    const file = input.files && input.files[0];
    fileName.textContent = file ? file.name : 'Klik atau seret foto ke sini';
  });
});
