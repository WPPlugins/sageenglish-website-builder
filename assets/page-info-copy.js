(function () {
  var b = document.getElementById('sage-copy-page-info'),
    m = document.getElementById('sage-copy-page-info-status');
  if (!b || !m) return;
  b.addEventListener('click', function () {
    var txt = b.getAttribute('data-copy') || '';
    function ok() {
      m.textContent = '✓ Informações copiadas!';
    }
    function fail() {
      m.textContent =
        'Não foi possível copiar automaticamente. Selecione os dados acima para copiar.';
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(txt).then(ok, fail);
    } else {
      var t = document.createElement('textarea');
      t.value = txt;
      t.style.position = 'fixed';
      t.style.opacity = '0';
      document.body.appendChild(t);
      t.select();
      try {
        if (document.execCommand('copy')) ok();
        else fail();
      } catch (e) {
        fail();
      }
      t.remove();
    }
  });
})();

// Use a registered script rather than an inline onclick attribute.
// Delegation handles restore forms created by the WordPress admin page.
document.addEventListener('click', function (event) {
  const button = event.target.closest('[data-sage-confirm-restore="1"]');
  if (!button) return;
  if (
    !window.confirm('Restaurar este backup? O layout atual será preservado antes da alteração.')
  ) {
    event.preventDefault();
  }
});
