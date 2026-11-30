/**
 * Abre cada tela do sistema num navegador de verdade, anota o que deu errado
 * e guarda as capturas em saida/. Usado só pelo fluxo "capturas" do GitHub.
 */
import { chromium } from 'playwright';
import { mkdir, writeFile } from 'node:fs/promises';

const base = 'http://127.0.0.1:8000';

const telas = [
    ['painel', '/dashboard'],
    ['processos', '/processos'],
    ['processo-novo', '/processos/novo'],
    ['processos-kanban', '/processos/kanban'],
    ['processo-ficha', '/processos/1'],
    ['clientes', '/clientes'],
    ['cliente-novo', '/clientes/novo'],
    ['cliente-ficha', '/clientes/1'],
    ['atendimentos', '/atendimentos'],
    ['atendimento-novo', '/atendimentos/novo'],
    ['agenda', '/agenda'],
    ['agenda-novo', '/agenda/novo'],
    ['financeiro', '/financeiro'],
    ['financeiro-novo', '/financeiro/novo'],
    ['tarefas', '/tarefas'],
    ['documentos', '/documentos'],
    ['documentos-gerar', '/documentos/gerar'],
    ['modelos', '/dna'],
    ['modelo-novo', '/dna/novo'],
    ['publicacoes', '/publicacoes'],
    ['publicacao-nova', '/publicacoes/nova'],
    ['prazos-calculadora', '/prazos'],
    ['prazos-calendario', '/prazos/calendario'],
    ['relatorios', '/relatorios'],
    ['busca', '/busca?q=silva'],
    ['historico', '/historico'],
    ['usuarios', '/usuarios'],
    ['equipes', '/equipes'],
    ['escritorio', '/escritorio'],
    ['minha-conta', '/minha-conta'],
];

const MARCADORES = ['Whoops', 'SQLSTATE', 'Undefined variable', 'Undefined property',
    'Attempt to read property', 'Internal Server Error', 'does not exist', 'syntax error',
    '{{', '@if(', '@error', '@can('];

const achados = [];

function anotar(tela, onde, problema) {
    achados.push({ tela, onde, problema });
    console.log(`PROBLEMA [${onde}] ${tela}: ${problema}`);
}

/** Liga a coleta de erros de JS e de respostas com falha. */
function vigiar(pagina) {
    const caixa = { console: [], rede: [] };

    pagina.on('console', (m) => m.type() === 'error' && caixa.console.push(m.text().slice(0, 300)));
    pagina.on('pageerror', (e) => caixa.console.push('JS: ' + String(e.message).slice(0, 300)));
    pagina.on('response', (r) => {
        if (r.status() >= 400) caixa.rede.push(`${r.status()} ${r.url().replace(base, '')}`);
    });

    return caixa;
}

async function medir(pagina) {
    return pagina.evaluate(() => {
        const limite = window.innerWidth + 2;
        const culpados = [...document.querySelectorAll('body *')]
            .filter((e) => e.getBoundingClientRect().right > limite && e.getClientRects().length)
            .slice(0, 3)
            .map((e) => e.tagName.toLowerCase() + '.' + (e.getAttribute('class') || '').slice(0, 70));

        return {
            documento: document.documentElement.scrollWidth,
            janela: window.innerWidth,
            culpados,
            texto: document.body.innerText,
            livewire: typeof window.Livewire !== 'undefined',
        };
    });
}

/** No tema escuro, painel grande com fundo claro é defeito. */
async function clarosNoEscuro(pagina) {
    return pagina.evaluate(() => {
        if (!document.documentElement.classList.contains('dark')) return ['o tema escuro não foi aplicado'];

        const luz = (cor) => {
            const n = (String(cor).match(/[\d.]+/g) || []).map(Number);
            if (n.length < 3 || (n.length > 3 && n[3] === 0)) return 0;
            return (0.2126 * n[0] + 0.7152 * n[1] + 0.0722 * n[2]) / 255;
        };

        return [...document.querySelectorAll('body *')]
            .filter((e) => {
                const r = e.getBoundingClientRect();
                return r.width * r.height > 30000 && luz(getComputedStyle(e).backgroundColor) > 0.75;
            })
            .slice(0, 4)
            .map((e) => e.tagName.toLowerCase() + '.' + (e.getAttribute('class') || '').slice(0, 60));
    });
}

async function entrar(pagina) {
    await pagina.goto(base + '/login', { waitUntil: 'networkidle' });
    await pagina.fill('input[name=email]', 'admin@advoid.test');
    await pagina.fill('input[name=password]', 'password');
    await pagina.click('button[type=submit]');
    await pagina.waitForURL(/dashboard/, { timeout: 20000 });
}

async function olhar(pagina, caixa, tela, caminho, pasta, rotulo) {
    caixa.console.length = 0;
    caixa.rede.length = 0;

    let resposta;
    try {
        resposta = await pagina.goto(base + caminho, { waitUntil: 'networkidle', timeout: 25000 });
    } catch (e) {
        anotar(tela, rotulo, 'não carregou: ' + String(e.message).split('\n')[0]);
        return;
    }

    if (resposta && resposta.status() !== 200) {
        anotar(tela, rotulo, `HTTP ${resposta.status()} em ${caminho}`);
    }

    const medida = await medir(pagina);

    for (const marcador of MARCADORES) {
        if (medida.texto.includes(marcador)) anotar(tela, rotulo, `texto suspeito na tela: "${marcador}"`);
    }
    if (medida.documento > medida.janela + 2) {
        anotar(tela, rotulo, `rolagem lateral (${medida.documento}px numa tela de ${medida.janela}px): ${medida.culpados.join(' | ')}`);
    }
    if (!medida.livewire) anotar(tela, rotulo, 'Livewire não carregou nesta tela');
    for (const erro of caixa.console) anotar(tela, rotulo, 'console: ' + erro);
    for (const falha of caixa.rede) anotar(tela, rotulo, 'requisição falhou: ' + falha);

    await pagina.screenshot({ path: `saida/${pasta}/${tela}.png`, fullPage: true });
}

/** Cliques que o teste automatizado não cobre: Livewire de verdade, no navegador. */
async function mexer(pagina) {
    pagina.on('dialog', (d) => d.accept());

    // abas da ficha do processo
    await pagina.goto(base + '/processos/1', { waitUntil: 'networkidle' });
    for (const aba of ['Partes', 'Andamentos', 'Prazos', 'Tarefas', 'Documentos', 'Financeiro']) {
        try {
            await pagina.getByRole('button', { name: new RegExp('^' + aba) }).first().click({ timeout: 8000 });
            await pagina.waitForTimeout(900);
            const medida = await medir(pagina);
            for (const marcador of MARCADORES) {
                if (medida.texto.includes(marcador)) anotar('processo-ficha', 'aba ' + aba, `texto suspeito: "${marcador}"`);
            }
            await pagina.screenshot({ path: `saida/abas/processo-${aba.toLowerCase()}.png`, fullPage: true });
        } catch (e) {
            anotar('processo-ficha', 'aba ' + aba, 'não abriu: ' + String(e.message).split('\n')[0]);
        }
    }

    // busca ao vivo na lista de processos
    try {
        await pagina.goto(base + '/processos', { waitUntil: 'networkidle' });
        await pagina.locator('input[type=text]').first().fill('Maria');
        await pagina.waitForTimeout(1500);
        await pagina.screenshot({ path: 'saida/abas/processos-busca-ao-vivo.png', fullPage: true });
    } catch (e) {
        anotar('processos', 'busca ao vivo', String(e.message).split('\n')[0]);
    }

    // link da agenda para o Google e o Outlook
    try {
        await pagina.goto(base + '/agenda', { waitUntil: 'networkidle' });
        await pagina.getByText('Ver no Google Agenda').click();
        await pagina.getByRole('button', { name: /Criar meu link/ }).click();
        await pagina.waitForTimeout(1500);
        const valor = await pagina.locator('input[readonly]').first().inputValue();
        if (!valor.includes('/agenda/') || !valor.endsWith('.ics')) {
            anotar('agenda', 'link da agenda', 'o link saiu errado: ' + valor);
        }
        const feed = await pagina.request.get(valor);
        if (feed.status() !== 200 || !(await feed.text()).includes('BEGIN:VCALENDAR')) {
            anotar('agenda', 'link da agenda', `o link não devolveu agenda (HTTP ${feed.status()})`);
        }
        await pagina.screenshot({ path: 'saida/abas/agenda-link.png', fullPage: true });
    } catch (e) {
        anotar('agenda', 'link da agenda', String(e.message).split('\n')[0]);
    }

    // abas dos relatórios
    for (const aba of ['Processos', 'Financeiro', 'Prazos']) {
        try {
            await pagina.goto(base + '/relatorios', { waitUntil: 'networkidle' });
            await pagina.getByRole('button', { name: new RegExp('^' + aba + '$', 'i') }).first().click({ timeout: 8000 });
            await pagina.waitForTimeout(900);
            await pagina.screenshot({ path: `saida/abas/relatorio-${aba.toLowerCase()}.png`, fullPage: true });
        } catch (e) {
            anotar('relatorios', 'aba ' + aba, 'não abriu: ' + String(e.message).split('\n')[0]);
        }
    }
}

const navegador = await chromium.launch();

for (const pasta of ['desktop', 'celular', 'escuro', 'abas']) {
    await mkdir('saida/' + pasta, { recursive: true });
}

for (const [pasta, viewport, rotulo] of [
    ['desktop', { width: 1366, height: 900 }, 'desktop'],
    ['celular', { width: 390, height: 844 }, 'celular'],
]) {
    const contexto = await navegador.newContext({ viewport, locale: 'pt-BR', timezoneId: 'America/Bahia' });
    const pagina = await contexto.newPage();
    const caixa = vigiar(pagina);

    await entrar(pagina);
    for (const [tela, caminho] of telas) {
        await olhar(pagina, caixa, tela, caminho, pasta, rotulo);
    }

    if (pasta === 'desktop') await mexer(pagina);
    await contexto.close();
}

// tema escuro: entra com a escolha já guardada, como faria quem ligou o interruptor
{
    const contexto = await navegador.newContext({ viewport: { width: 1366, height: 900 }, locale: 'pt-BR' });
    const pagina = await contexto.newPage();
    const caixa = vigiar(pagina);

    // liga o tema escuro uma vez, como quem clicou no interruptor
    await pagina.goto(base + '/login', { waitUntil: 'networkidle' });
    await pagina.evaluate(() => window.localStorage.setItem('tema', 'escuro'));
    await entrar(pagina);

    for (const [tela, caminho] of telas) {
        caixa.console.length = 0;
        await pagina.goto(base + caminho, { waitUntil: 'networkidle' });

        for (const culpado of await clarosNoEscuro(pagina)) {
            anotar(tela, 'escuro', 'fundo claro no tema escuro: ' + culpado);
        }
        for (const erro of caixa.console) anotar(tela, 'escuro', 'console: ' + erro);

        await pagina.screenshot({ path: `saida/escuro/${tela}.png`, fullPage: true });
    }

    // o interruptor: apaga, acende e lembra da escolha
    await pagina.goto(base + '/dashboard', { waitUntil: 'networkidle' });
    try {
        await pagina.getByRole('button', { name: /tema claro/i }).click({ timeout: 8000 });
        await pagina.waitForTimeout(400);
        if (await pagina.evaluate(() => document.documentElement.classList.contains('dark'))) {
            anotar('painel', 'interruptor', 'clicou e não voltou para o tema claro');
        }
        await pagina.reload({ waitUntil: 'networkidle' });
        if (await pagina.evaluate(() => document.documentElement.classList.contains('dark'))) {
            anotar('painel', 'interruptor', 'a escolha não ficou guardada depois de recarregar');
        }
        await pagina.screenshot({ path: 'saida/abas/tema-voltou-ao-claro.png', fullPage: true });
    } catch (e) {
        anotar('painel', 'interruptor', 'não achei o botão do tema: ' + String(e.message).split('\n')[0]);
    }

    await contexto.close();
}

await navegador.close();

const linhas = achados.map((a) => `| ${a.tela} | ${a.onde} | ${a.problema.replace(/\|/g, '/')} |`);
await writeFile('saida/relatorio.md', [
    `# O que apareceu ao rodar (${new Date().toISOString()})`,
    '',
    `Telas abertas: ${telas.length} em desktop e celular. Problemas anotados: ${achados.length}.`,
    '',
    '| Tela | Onde | Problema |',
    '|---|---|---|',
    ...(linhas.length ? linhas : ['| — | — | nada |']),
    '',
].join('\n'));
await writeFile('saida/relatorio.json', JSON.stringify(achados, null, 2));

console.log(`\nTotal de problemas: ${achados.length}`);
