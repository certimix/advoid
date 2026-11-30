# Advoid — ERP para escritórios de advocacia

Sistema de gestão jurídica construído em **Laravel 13 + Livewire 3 + Tailwind CSS v4**.
Multi-escritório (multi-tenant via `escritorio_id`). Os módulos estão listados abaixo.

## Stack

- PHP 8.3+ · Laravel 13
- Livewire 3 (UI reativa, sem SPA)
- Tailwind CSS v4 (paleta definida em `resources/css/app.css`)
- Permissões por cargo em `app/Support/Permissoes.php`
- MySQL 8 (ou SQLite para dev)

## Prazos processuais

Tela em `/prazos`; datas do tribunal em `/prazos/calendario`. A conta fica em
`app/Domain/Prazos` (PHP puro, sem Laravel) e pode ser testada sem Composer nem banco:

```bash
php tests/standalone/prazos.php
```

- **Cobre:** dias úteis do CPC (arts. 219, 220 e 224), Juizados e CLT.
- **Não cobre:** prazos penais, prescrição e decadência, intimação eletrônica tácita,
  Domicílio Judicial Eletrônico e prazo em dobro (informe os dias já dobrados).
- **Aplicados sozinhos:** fins de semana, feriados nacionais e recesso de 20/12 a 20/01.
- **Cadastrados pelo escritório:** feriados locais, Carnaval, Sexta-feira Santa,
  Corpus Christi, suspensões e indisponibilidades, sempre com a fonte.
- **Na dúvida**, a conta fica com a data mais cedo e avisa.

O resultado é uma sugestão: um advogado precisa validar as regras e confirmar cada prazo.

Ao atualizar uma instalação existente: `php artisan migrate` e `npm install && npm run build`.

## Cargos

| Cargo | Pode |
|---|---|
| Administrador | tudo, inclusive usuários, equipes e dados do escritório |
| Advogado | processos, prazos, calendário forense, modelos e o dia a dia |
| Secretaria | processos, clientes, atendimentos, agenda e publicações |
| Estagiário | andamentos, clientes, atendimentos, agenda e publicações |
| Financeiro | financeiro; o resto só consulta |

Se a instalação não tem nenhum administrador (usuários antigos ficam como advogado):

```bash
php artisan usuarios:cargo email@escritorio.com admin
```

## Instalação

```bash
# 1. dependências PHP
composer install

# 2. ambiente
cp .env.example .env
php artisan key:generate

# 3. banco — configure .env (DB_DATABASE=advoid, etc) e rode
php artisan migrate --seed

# 4. front
npm install
npm run build        # ou: npm run dev
```

Para experimentar na sua máquina, sem servidor: deixe `DB_CONNECTION=sqlite`,
rode `touch database/database.sqlite`, `php artisan migrate --seed` e `php artisan serve`.
Os agendamentos só rodam sozinhos com o cron do servidor; na mão, chame cada comando
(`php artisan alertas:prazos`, `publicacoes:buscar`, `andamentos:importar`).

O seeder cria um escritório e um usuário admin:

- **E-mail:** admin@advoid.test
- **Senha:** password

> Troque essas credenciais antes de qualquer ambiente real.

## Agenda no Google, no Outlook e no celular

Em `/agenda`, cada pessoa cria um link particular que as duas agendas leem sozinhas
(Google: Outras agendas → A partir do URL; Outlook: Assinar da Web). O link não pede
senha, então vale como senha: quem tem o link vê a agenda. Dá para trocar o link a
qualquer momento, e isso derruba o anterior em todos os aparelhos. O Google atualiza
no ritmo dele, o que costuma levar horas; para ver na hora, baixe o `.ics`.

## Andamentos automáticos pelo push dos tribunais

Caminho gratuito, direto da fonte: os tribunais mandam por e-mail as movimentações
dos processos em que o advogado atua (TJMG, TJSP/e-SAJ, TRFs, TREs e outros, cada um
no seu site, de graça). O sistema lê essa caixa por IMAP e vira andamento no processo.

1. Crie uma caixa de e-mail só para isso, por exemplo `push@seudominio.com.br`.
2. Cadastre essa caixa no push de cada tribunal onde o escritório atua.
3. Preencha `PUSH_IMAP_*` no `.env` e rode `php artisan andamentos:importar`.

O agendamento repete isso de hora em hora. A leitura é genérica, porque cada tribunal
escreve de um jeito: o que não casar com processo cadastrado aparece como aviso no
comando. **Isto não dispensa a conferência nos autos.**

A API pública do DataJud não serve aqui: a Portaria CNJ 119/2021, art. 4º, §3º, veda
"a modificação, distribuição, venda ou qualquer tipo de exploração comercial dos dados".
Captura por provedor pago continua sendo uma opção, se um dia fizer sentido.

## Ver as telas sem instalar nada

Em **Actions → capturas → Run workflow**, o GitHub sobe o sistema com os dados de
exemplo, abre as 30 telas num navegador de verdade (desktop e celular), clica nas
abas e nos botões e publica no branch `capturas-saida`:

- `saida/relatorio.md` — erro de JavaScript, requisição falhada, rolagem lateral e
  texto suspeito em cada tela;
- `saida/desktop`, `saida/celular`, `saida/escuro` e `saida/abas` — as capturas.

Serve para conferir uma mudança de layout sem precisar instalar nada na máquina.

## Para funcionar em produção

- **Agendamentos:** uma linha no cron do servidor liga o resumo diário (7h), a busca no DJEN (6h30)
  e a leitura do push (de hora em hora):
  `* * * * * cd /caminho/do/advoid && php artisan schedule:run >> /dev/null 2>&1`
- **E-mail:** configure `MAIL_*` no `.env`. Teste com `php artisan alertas:prazos`.
- **Fuso e idioma:** `APP_TIMEZONE=America/Bahia` e `APP_LOCALE=pt_BR`.
- **Documentos:** `upload_max_filesize` e `post_max_size` do PHP com 12M ou mais; extensão `zip` ligada.
- **DJEN:** cadastre a OAB de cada advogado no formato `BA12345`. Há relatos de bloqueio (HTTP 403)
  a servidores fora do Brasil. Inscrições com letra no fim podem ficar de fora: confira no diário.

## Módulos entregues

| Módulo | Rota | O que faz |
|---|---|---|
| Painel | `/dashboard` | Contadores, vencimentos da semana e compromissos |
| Processos | `/processos` | Busca, filtros, kanban e ficha com partes, andamentos, prazos, tarefas, documentos e financeiro |
| Clientes | `/clientes` | Cadastro com conferência de CPF e CNPJ |
| Atendimentos | `/atendimentos` | Entrada de casos, com conversão em processo |
| Agenda | `/agenda` | Compromissos, link particular para Google e Outlook e arquivo `.ics` |
| Prazos | `/prazos` | Calculadora e calendário forense |
| Publicações | `/publicacoes` | Lançamento manual e busca no DJEN pela OAB |
| Andamentos | ficha do processo | Lançamento manual e importação do push dos tribunais por e-mail |
| Tarefas | `/tarefas` | Tarefas com responsável, data e prioridade |
| Documentos | `/documentos` | Envio, download e geração de peças a partir dos modelos |
| Modelos | `/dna` | Modelos de peça, contrato e procuração |
| Financeiro | `/financeiro` | Lançamentos, parcelas e recibo |
| Relatórios | `/relatorios` | Prazos, processos parados e financeiro, com CSV |
| Busca | `/busca` | Procura em clientes, processos, atendimentos, documentos e tarefas |
| Histórico | `/historico` | Quem criou, alterou ou excluiu (só administrador) |
| Administração | `/usuarios`, `/equipes`, `/escritorio` | Usuários, cargos, equipes e dados do escritório |

O histórico registra o que passa pelo modelo. Gravação feita direto na consulta
(`Model::where(...)->update()`) não aparece nele.

## Modelo de dados

Escritórios, usuários (com OAB/cargo), clientes, processos (+ partes, movimentações,
prazos, fases/kanban), compromissos, publicações, atendimentos, lançamentos
financeiros (+ categorias), documentos, modelos de peça (DNA jurídico) e equipes.

## Ainda não tem

Boleto e Pix, assinatura eletrônica, WhatsApp, IA e portal do cliente.
A agenda do Google é só de ida (o sistema publica, não lê de volta).

---

Projeto original — inspirado nas funcionalidades padrão do mercado jurídico,
com código e design próprios.
