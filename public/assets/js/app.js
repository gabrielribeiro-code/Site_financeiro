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

/* ===== Interações ===== */
const raiz = document.documentElement;
const criar = (tag, classe, html) => Object.assign(document.createElement(tag), { className: classe, innerHTML: html });

// Tema claro/escuro (fica salvo no navegador)
const botaoTema = criar('button', 'botao-tema', '');
botaoTema.type = 'button';
botaoTema.setAttribute('aria-label', 'Alternar tema claro e escuro');
document.body.append(botaoTema);
function aplicarTema(tema) {
    raiz.dataset.bsTheme = tema;
    botaoTema.innerHTML = `<i class="bi bi-${tema === 'dark' ? 'sun' : 'moon-stars'}"></i>`;
    localStorage.setItem('tema', tema);
    if (window.Chart) {
        Chart.defaults.color = tema === 'dark' ? '#c5cee0' : '#56627a';
        Chart.defaults.borderColor = tema === 'dark' ? '#2a3650' : '#e3e8f0';
        Object.values(Chart.instances).forEach((g) => g.update());
    }
}
aplicarTema(localStorage.getItem('tema') || 'light');
botaoTema.onclick = () => aplicarTema(raiz.dataset.bsTheme === 'dark' ? 'light' : 'dark');

// Entrada dos cards em sequência
document.querySelectorAll('.cartao-info, .plastico').forEach((el, i) => {
    el.style.animationDelay = `${Math.min(i, 8) * 60}ms`;
    el.classList.add('surgir');
});

// Formulários de cadastro viram painel que abre no botão "Novo"
const painel = document.querySelector('form.cartao-info.row');
if (painel) {
    const editando = new URLSearchParams(location.search).has('editar');
    const abrir = criar('button', 'btn btn-primary mb-3', '<i class="bi bi-plus-lg"></i> Novo');
    abrir.type = 'button';
    painel.before(abrir);
    painel.hidden = !editando && !document.querySelector('.alert-danger');
    abrir.onclick = () => {
        painel.hidden = !painel.hidden;
        if (!painel.hidden) painel.querySelector('input:not([type=hidden]), select')?.focus();
    };
}

// Lançamento: mostra só os campos que fazem sentido
const campo = (nome) => document.querySelector(`[name="${nome}"]`);
if (campo('tipo') && campo('forma_pagamento')) {
    const tipo = campo('tipo'), forma = campo('forma_pagamento');
    const mostrar = (nome, sim) => (campo(nome).closest('label').hidden = !sim);
    const ajustar = () => {
        const t = tipo.value;
        const credito = forma.querySelector('[value=credito]');
        credito.disabled = t !== 'despesa';
        if (t !== 'despesa' && forma.value === 'credito') forma.value = 'pix';
        mostrar('forma_pagamento', t !== 'transferencia');
        mostrar('categoria_id', t !== 'transferencia');
        mostrar('conta_destino_id', t === 'transferencia');
        mostrar('conta_id', !(t === 'despesa' && forma.value === 'credito'));
        mostrar('cartao_id', t === 'transferencia' || (t === 'despesa' && ['credito', 'debito'].includes(forma.value)));
        campo('categoria_id').querySelectorAll('option[value]:not([value=""])').forEach((op) => {
            op.hidden = op.disabled = !op.textContent.trim().endsWith(`(${t})`);
            if (op.disabled && op.selected) campo('categoria_id').value = '';
        });
    };
    tipo.onchange = forma.onchange = ajustar;
    ajustar();
}

// Ordenar tabelas clicando no título
document.querySelectorAll('table th').forEach((th) => {
    if (!th.textContent.trim()) return;
    th.classList.add('ordenavel');
    th.tabIndex = 0;
    const ordenar = () => {
        const linhas = [...th.closest('table').querySelectorAll('tr')].slice(1);
        const dir = (th.dataset.dir = th.dataset.dir === '1' ? '-1' : '1');
        const chave = (l) => l.cells[th.cellIndex].textContent.trim()
            .replace(/^(\d{2})\/(\d{2})\/(\d{4})$/, '$3$2$1')
            .replace(/^R\$\s*/, '').replace(/\.(?=\d{3})/g, '').replace(',', '.');
        linhas.sort((a, b) => dir * chave(a).localeCompare(chave(b), 'pt-BR', { numeric: true }));
        linhas.forEach((l) => l.parentNode.append(l));
    };
    th.onclick = ordenar;
    th.onkeydown = (ev) => ev.key === 'Enter' && ordenar();
});

// Aviso "Tudo certo" depois de salvar ou excluir
document.querySelectorAll('form[method=post]').forEach((f) =>
    f.addEventListener('submit', (ev) => { if (!ev.defaultPrevented) sessionStorage.setItem('salvou', '1'); }));
if (sessionStorage.getItem('salvou')) {
    sessionStorage.removeItem('salvou');
    if (!document.querySelector('.alert-danger')) {
        const aviso = criar('div', 'aviso', '<i class="bi bi-check-circle-fill"></i> Tudo certo!');
        aviso.setAttribute('role', 'status');
        document.body.append(aviso);
        setTimeout(() => aviso.remove(), 3000);
    }
}
