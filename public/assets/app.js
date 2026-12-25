// O site funciona sem JavaScript. Este arquivo só confirma ações destrutivas e evita envio duplo.
document.addEventListener('submit', (event) => {
  const form = event.target;
  if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
    event.preventDefault();
    return;
  }
  if (form.method === 'post') {
    const button = event.submitter ?? form.querySelector('button');
    // Adiado para não interferir no envio que já começou.
    setTimeout(() => { button.disabled = true; });
  }
});

// Ao voltar pelo histórico, a página pode vir do cache com o botão desativado.
window.addEventListener('pageshow', () => {
  document.querySelectorAll('button:disabled').forEach((button) => { button.disabled = false; });
});
