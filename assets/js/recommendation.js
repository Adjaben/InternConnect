/**
 * Recommendation page helpers
 */
document.addEventListener('DOMContentLoaded', () => {
  const grid = document.getElementById('recGrid');
  const btn = document.getElementById('refreshRecs');
  if (btn) {
    btn.addEventListener('click', () => {
      btn.classList.add('disabled');
      btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Refreshing…';
    });
  }
  if (grid) {
    const wraps = [...grid.querySelectorAll('.rec-card-wrap')];
    wraps.sort((a, b) => Number(b.dataset.score) - Number(a.dataset.score));
    wraps.forEach((el) => grid.appendChild(el));
  }
});
