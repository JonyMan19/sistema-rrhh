document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.search-box input').forEach((input) => {
    const section = input.closest('.section-card');
    const table = section ? section.querySelector('table') : null;

    if (!table) {
      return;
    }

    input.addEventListener('input', () => {
      const term = input.value.trim().toLowerCase();

      table.querySelectorAll('tbody tr').forEach((row) => {
        row.style.display = row.innerText.toLowerCase().includes(term) ? '' : 'none';
      });
    });
  });

  document.querySelectorAll('.modal-overlay').forEach((overlay) => {
    overlay.addEventListener('click', (event) => {
      if (event.target !== overlay) {
        return;
      }

      overlay.style.display = 'none';
      clearEditParam();
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
      return;
    }

    let closed = false;

    document.querySelectorAll('.modal-overlay').forEach((overlay) => {
      if (overlay.style.display === 'none') {
        return;
      }

      overlay.style.display = 'none';
      closed = true;
    });

    if (closed) {
      clearEditParam();
    }
  });
});

function clearEditParam() {
  const url = new URL(window.location.href);
  url.searchParams.delete('editar');
  window.history.replaceState({}, '', url);
}
