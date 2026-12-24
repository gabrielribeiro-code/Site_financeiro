// Busca instantânea nas tabelas
document.querySelector('[data-busca]')?.addEventListener('input', (ev) => {
    const termo = ev.target.value.toLowerCase();
    document.querySelectorAll('table tr').forEach((linha, i) => {
        if (i > 0) linha.hidden = !linha.textContent.toLowerCase().includes(termo);
    });
});
// Contagem animada dos valores do dashboard
if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const moeda = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
    document.querySelectorAll('[data-valor]').forEach((el) => {
        const alvo = Number(el.dataset.valor), inicio = performance.now();
        const passo = (agora) => {
            const t = Math.min((agora - inicio) / 700, 1);
            el.textContent = moeda.format(alvo * (1 - (1 - t) ** 3));
            if (t < 1) requestAnimationFrame(passo);
        };
        requestAnimationFrame(passo);
    });
}
