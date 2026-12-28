// Dialog konfirmasi untuk tindakan penting, status memuat, total tiket, dan gambar cadangan.
document.addEventListener('submit', (event) => {
  const form = event.target;
  const message = form.dataset.confirm;
  if (message && !form.dataset.confirmed) {
    event.preventDefault();
    const dialog = document.createElement('dialog');
    dialog.innerHTML = '<p></p><div class="actions"><button type="button" value="no" class="button button--ghost">Batal</button><button type="button" value="yes" class="button">Lanjutkan</button></div>';
    dialog.querySelector('p').textContent = message;
    dialog.addEventListener('click', (e) => { if (e.target.value) dialog.close(e.target.value); });
    dialog.addEventListener('close', () => {
      if (dialog.returnValue === 'yes') { form.dataset.confirmed = '1'; form.requestSubmit(); }
      dialog.remove();
    });
    document.body.append(dialog);
    dialog.showModal();
    return;
  }
  if (form.method === 'post') {
    if (form.dataset.sending) { event.preventDefault(); return; }
    form.dataset.sending = '1';
    form.setAttribute('aria-busy', 'true');
  }
});
window.addEventListener('pageshow', () => document.querySelectorAll('form[data-sending]').forEach((f) => {
  delete f.dataset.sending; delete f.dataset.confirmed; f.removeAttribute('aria-busy');
}));

const order = document.querySelector('form[data-price]');
if (order) {
  const format = new Intl.NumberFormat('id-ID');
  const update = () => {
    const quantity = Math.max(0, parseInt(order.quantity.value, 10) || 0);
    order.querySelector('output').textContent = 'Rp' + format.format(quantity * Number(order.dataset.price));
  };
  order.quantity.addEventListener('input', update);
  update();
}

const fallback = (img) => {
  if (!img.src.endsWith('placeholder.svg')) img.src = new URL('../img/placeholder.svg', document.querySelector('script[src$="app.js"]').src).href;
};
document.addEventListener('error', (e) => { if (e.target.tagName === 'IMG') fallback(e.target); }, true);
document.querySelectorAll('img').forEach((img) => { if (img.complete && !img.naturalWidth) fallback(img); });
