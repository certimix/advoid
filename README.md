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

O seeder cria um escritório e um usuário admin:

- **E-mail:** admin@advoid.test
- **Senha:** password

> Troque essas credenciais antes de qualquer ambiente real.

## Para funcionar em produção

- **Agendamentos:** uma linha no cron do servidor liga o resumo diário (7h) e a busca no DJEN (6h30):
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
| Agenda | `/agenda` | Compromissos e arquivo `.ics` para Google ou Outlook |
| Prazos | `/prazos` | Calculadora e calendário forense |
| Publicações | `/publicacoes` | Lançamento manual e busca no DJEN pela OAB |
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

Andamentos automáticos dos tribunais (pede um provedor pago: os termos da API pública do DataJud
não permitem uso comercial), boleto e Pix, assinatura eletrônica, WhatsApp, IA e portal do cliente.

---

Projeto original — inspirado nas funcionalidades padrão do mercado jurídico,
com código e design próprios.
