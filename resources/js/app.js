import './bootstrap';

// Recepção: abre a senha para impressão térmica numa janela pequena.
window.addEventListener('print-ticket', (e) => {
    const url = e.detail?.url ?? e.detail?.[0]?.url;
    if (url) window.open(url, 'senha', 'width=380,height=560');
});

// Recepção: volta o foco para o nome depois de gerar a senha.
window.addEventListener('focus-name', () => {
    requestAnimationFrame(() => document.getElementById('patient-name')?.focus());
});
