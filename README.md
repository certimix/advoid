# Advoid — ERP para escritórios de advocacia

Sistema de gestão jurídica construído em **Laravel 13 + Livewire 3 + Tailwind CSS v4**.
Multi-escritório (multi-tenant via `escritorio_id`), com módulos de Processos,
Atendimentos e Agenda — e base de dados pronta para Financeiro, Publicações,
DNA de peças, Documentos e Equipes.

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

## Módulos entregues

| Módulo | Rota | Descrição |
|---|---|---|
| Painel | `/dashboard` | Contadores e próximos compromissos |
| Processos | `/processos` | Lista com busca/filtros + ficha com abas (dados, partes, andamentos, prazos, financeiro) |
| Atendimentos | `/atendimentos` | Intake/CRM de casos, com conversão "virou processo" |
| Agenda | `/agenda` | Compromissos tipados (audiência, julgamento, perícia, reunião...) |

## Modelo de dados

Escritórios, usuários (com OAB/cargo), clientes, processos (+ partes, movimentações,
prazos, fases/kanban), compromissos, publicações, atendimentos, lançamentos
financeiros (+ categorias), documentos, modelos de peça (DNA jurídico) e equipes.

## Próximos módulos

Financeiro (telas), DNA de peças/editor, Publicações, Kanban de processos,
Clientes (CRUD dedicado), Equipes/Admin e camada de IA.

---

Projeto original — inspirado nas funcionalidades padrão do mercado jurídico,
com código e design próprios.
