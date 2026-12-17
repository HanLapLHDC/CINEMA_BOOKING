(() => {
  const form = document.getElementById('bookingForm');
  if (!form) return;
  const checks = [...form.querySelectorAll('input[name="seat_ids[]"]')];
  const names = document.getElementById('selectedSeats');
  const total = document.getElementById('totalPrice');
  const base = Number(total?.dataset.price || 0);
  const fmt = n => new Intl.NumberFormat('vi-VN').format(n) + ' đ';
  function update() {
    const chosen = checks.filter(x => x.checked);
    names.textContent = chosen.length ? chosen.map(x => x.closest('.seat-row').querySelector('.row-label').textContent.trim() + x.closest('.seat').querySelector('span').textContent.trim()).join(', ') : 'Chưa chọn ghế';
    let sum = 0;
    chosen.forEach(x => { const vip = x.closest('.seat').classList.contains('vip'); sum += base + (vip ? 20000 : 0); });
    total.textContent = fmt(sum);
    checks.forEach(x => { x.disabled = !x.checked && checks.filter(y => y.checked).length >= 8 || x.closest('.seat').classList.contains('occupied'); });
  }
  checks.forEach(x => x.addEventListener('change', update));
  form.addEventListener('submit', e => { if (!checks.some(x => x.checked)) { e.preventDefault(); alert('Vui lòng chọn ít nhất một ghế.'); } });
  update();
})();
