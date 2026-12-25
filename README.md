# 🛒 SuperMercado PDV — Gestão de Estoque e Frente de Caixa

Sistema web completo para **gestão de estoque, catálogo, frente de caixa (PDV), relatórios gerenciais e controle de acesso com auditoria**, projetado para a operação real de supermercados.

> Desenvolvido com **Laravel 13**, **Vue.js 3**, **Inertia.js v3**, **Tailwind CSS v4**, **MySQL 8.4** e **Spatie Laravel Permission**.

![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![Vue.js 3](https://img.shields.io/badge/Vue.js-3-4FC08D?style=flat-square&logo=vue.js&logoColor=white)
![Inertia.js v3](https://img.shields.io/badge/Inertia.js-v3-9553E9?style=flat-square&logo=inertia&logoColor=white)
![Tailwind CSS v4](https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)
![MySQL 8.4](https://img.shields.io/badge/MySQL-8.4-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Spatie Permission](https://img.shields.io/badge/Spatie-Permission_v8-1D9BF0?style=flat-square)
![License MIT](https://img.shields.io/badge/License-MIT-green?style=flat-square)

---

## 📋 Sumário

- [Visão Geral e Propósito](#-visão-geral-e-propósito)
- [Principais Funcionalidades e Telas](#-principais-funcionalidades-e-telas)
- [Regras de Negócio Core](#-regras-de-negócio-core)
- [Stack de Desenvolvimento](#-stack-de-desenvolvimento)
- [Perfis de Acesso e Permissões (RBAC)](#-perfis-de-acesso-e-permissões-rbac)
- [Auditoria de Ações em Banco](#-auditoria-de-ações-em-banco)
- [Modelagem de Dados](#-modelagem-de-dados)
- [Como Executar Localmente](#-como-executar-localmente)
- [Contas de Demonstração](#-contas-de-demonstração)
- [Testes e Qualidade de Código](#-testes-e-qualidade-de-código)
- [Licença](#-licença)

---

## 🎯 Visão Geral e Propósito

O **SuperMercado PDV** unifica em uma única plataforma todas as rotinas críticas de um supermercado:

- **Vitrine Pública (`/`):** página voltada ao cliente com ofertas da semana e pesquisa de catálogo por categoria, sem expor preços de custo ou quantidades exatas de estoque.
- **Operação de Frente de Caixa (PDV):** abertura e fechamento de sessão com conferência de gaveta, leitura ágil por código de barras **EAN-13** e atalhos de teclado (`F2`, `F4`, `F8`, `Esc`), promoções automáticas, múltiplos pagamentos na mesma compra e emissão de cupom não fiscal imprimível.
- **Gestão Rigorosa de Estoque:** nenhum saldo muda sem trilha em `movimentacoes_estoque` (`ENTRADA_COMPRA`, `SAIDA_VENDA`, `ESTORNO_VENDA`, `BAIXA_PERDA`), com recálculo ponderado de custo médio e controle de lotes perecíveis.
- **Inteligência Gerencial:** dashboard operacional e relatórios completos com faturamento, comparativo entre períodos, lucro bruto estimado, mix de pagamentos, horários de pico, ranking de produtos/categorias/operadores e exportação em **CSV**.
- **Segurança Corporativa:** auto-cadastro público e verificação de e-mail desativados; contas são provisionadas exclusivamente pelo administrador supremo (`Admin`), com **RBAC granular** e **log de auditoria HTTP em banco**.

---

## 🖥️ Principais Funcionalidades e Telas

### 1. Vitrine Pública e Autenticação
A única rota aberta ao público é a vitrine (`/`), exibindo encarte de ofertas vigentes, departamentos e pesquisa no catálogo (sem dados sensíveis como custo médio ou saldo exato). O login (`/login`) suporta e-mail/senha, 2FA e **Passkeys**.

| Vitrine Pública (`/`) | Acesso Restrito (`/login`) |
| :---: | :---: |
| ![Vitrine Pública](docs/screenshots/01-vitrine.png) | ![Tela de Login](docs/screenshots/02-login.png) |

---

### 2. Dashboard Operacional (`/dashboard`)
Visão em tempo real filtrada estritamente pelas permissões do usuário logado:
- KPIs em gradiente: *Vendas Hoje* (com variação vs. ontem e ticket médio), *Catálogo & Ofertas*, *Estoque Crítico* e *Caixas Abertos* / *Validade de Lotes*.
- Gráfico de faturamento dos **últimos 7 dias**, **mix de pagamentos do dia** e **guichês operando agora** (exclusivos para perfis com `view_relatorio_vendas`).
- Resumo de movimentações do dia, alertas de reposição com barra de nível, lotes próximos ao vencimento e últimos cupons emitidos.
- Para operadores de caixa sem acesso financeiro, exibe um banner dedicado com o status da própria sessão.

![Dashboard Operacional](docs/screenshots/03-dashboard.png)

---

### 3. Frente de Caixa — PDV (`/pdv`)
Interface otimizada para velocidade e navegação por teclado:
- Abertura obrigatória de sessão de caixa vinculada a um guichê físico e troco inicial.
- Atalhos rápidos: **`F2`** (foco no leitor EAN-13), **`F4`** (fechar pagamento), **`F8`** (limpar cupom) e **`Esc`** (fechar modais).
- Suporte a venda por **Unidade (UN)** (somente inteiros), **Quilo (KG)** e **Litro (L)** (`DECIMAL(10,3)`).
- Aplicação automática de promoções vigentes com **congelamento do preço** (`preco_unitario_praticado`).
- **Múltiplos pagamentos** no mesmo cupom (`PIX`, `CARTAO_CREDITO`, `CARTAO_DEBITO`, `DINHEIRO`, `VALE_ALIMENTACAO`), com validação rigorosa de troco (troco só em espécie e limitado ao valor pago em dinheiro).
- Conferência de fechamento de caixa calculando automaticamente `saldo_esperado` e `diferenca_caixa` (sobra/quebra).
- Cancelamento com estorno automático ao estoque (exclusivo para `cancel_venda`).

![Frente de Caixa PDV](docs/screenshots/06-pdv.png)

---

### 4. Catálogo de Produtos, Promoções e Categorias (`/catalogo`)
Gestão completa com cadastros e edições em **modais**:
- Produtos com código de barras **EAN-13** único, unidade de medida (`UN`, `KG`, `L`), preço de venda, estoque mínimo e entrada inicial opcional.
- Categorias em relacionamento **Muitos-para-Muitos (N:N)**.
- Promoções temporárias (`data_inicio` e `data_fim`) com prévia automática do percentual de desconto (`-XX% OFF`) e reflexo imediato no PDV e na vitrine.

![Catálogo e Promoções](docs/screenshots/04-catalogo.png)

---

### 5. Controle de Estoque & Lotes (`/estoque`)
Rastreabilidade total de saldo e validade:
- **Entrada de Mercadoria (modal):** recebimento com recálculo automático do `preco_custo_medio` ponderado, vínculo a lote existente ou criação de novo lote com validade e observação/NF-e.
- **Registro de Perda / Avaria (modal):** baixa imediata com tipo `BAIXA_PERDA`, lote opcional e motivo.
- Abas dedicadas para **Histórico de Movimentações** (filtros por produto e tipo), **Saldos & Alertas** (barra visual de nível em relação ao estoque mínimo) e **Lotes & Validades**.

![Controle de Estoque](docs/screenshots/05-estoque.png)

---

### 6. Relatórios Financeiros & Estoque (`/relatorios`)
Central analítica com filtros de período (`Hoje`, `7 dias`, `30 dias`, `Este mês`, `Mês anterior` ou datas customizadas), impressão e exportação em **CSV** (UTF-8 com BOM, compatível com Excel):
- **Visão Geral:** faturamento líquido, lucro bruto estimado (CMV baseado no custo médio), ticket médio, variação vs. período anterior, evolução diária, gráfico de rosca SVG de pagamentos, horários de pico e Top 5 produtos.
- **Produtos & Departamentos:** mix por categoria e Top 10 produtos com lucro e margem estimada.
- **Operadores & Caixas:** ranking de operadores e conciliação de sessões de caixa.
- **Estoque & Perdas:** capital imobilizado, valor potencial de venda, markup médio, consolidado por tipo de movimentação, lista de reposição crítica e lotes vencidos ou próximos do vencimento (`≤ 15 dias`).
- **Cupons:** listagem paginada com modal de detalhamento completo de itens e pagamentos.

| Visão Geral Financeira | Estoque & Perdas |
| :---: | :---: |
| ![Relatórios Visão Geral](docs/screenshots/07-relatorios.png) | ![Relatórios Estoque e Perdas](docs/screenshots/07b-relatorios-estoque.png) |

---

### 7. Gestão de Acesso & Auditoria (`/acesso/*`)
Seção restrita exclusivamente ao papel supremo **`Admin`** (protegida via middleware `role:Admin` e `Gate::before`):
- **Usuários (`/acesso/usuarios`):** cadastro (já verificado e pronto para login), edição de dados/senhas, atribuição de múltiplos papéis e proteção contra autoexclusão ou remoção do último Admin.
- **Papéis (`/acesso/papeis`):** criação e edição de perfis com seleção agrupada de permissões por módulo (papel `Admin` protegido).
- **Permissões (`/acesso/permissoes`):** consulta de todas as permissões de sistema e criação de chaves personalizadas.
- **Auditoria (`/acesso/auditoria`):** histórico em banco de requisições autenticadas com KPIs, filtros combinados (busca, método HTTP, usuário, status, período) e modal com UUID, parâmetros de rota e payload sanitizado.

| Usuários do Sistema | Papéis (Roles) |
| :---: | :---: |
| ![Gestão de Usuários](docs/screenshots/08-acesso-usuarios.png) | ![Gestão de Papéis](docs/screenshots/09-acesso-papeis.png) |

![Auditoria do Sistema](docs/screenshots/10-acesso-auditoria.png)

---

## 📜 Regras de Negócio Core

1. **EAN-13 e Precisão Decimal:** `codigo_barras` é único com 13 dígitos; quantidades usam `DECIMAL(10,3)` (suporte a `UN`, `KG`, `L`) e valores monetários usam `DECIMAL(10,2)`.
2. **Produtos `UN` sem fração:** itens vendidos por unidade exigem quantidade inteira no PDV e nas movimentações.
3. **Custo Médio Ponderado:** toda entrada de compra atualiza dinamicamente o `preco_custo_medio` do produto.
4. **Trilha Obrigatória de Estoque:** qualquer alteração de `estoque_atual` registra uma linha em `movimentacoes_estoque` via `EstoqueService`.
5. **Regra de Ouro do PDV:** o preço praticado no ato da venda é copiado e imobilizado em `venda_itens.preco_unitario_praticado` — reajustes futuros no catálogo não alteram vendas passadas.
6. **Sessão de Caixa Obrigatória:** nenhuma venda é registrada sem uma `sessao_caixa` com status `ABERTA` pertencente ao operador (com validação de propriedade e isolamento por sessão).
7. **Segurança da Vitrine Pública:** `/` nunca envia `preco_custo_medio` nem `estoque_atual` exato para o cliente.
8. **Isolamento de Dados por Permissão:** controladores (`DashboardController`, `RelatorioController`, `PdvController`) não enviam métricas financeiras ou de estoque para perfis não autorizados.

---

## 🛠️ Stack de Desenvolvimento

| Camada | Tecnologia | Versão |
| :--- | :--- | :--- |
| **Back-end** | PHP / Laravel Framework | PHP `^8.3` / Laravel `^13.17` |
| **Autenticação** | Laravel Fortify + Passkeys | `^1.37.2` / `@laravel/passkeys ^0.2` |
| **RBAC (Permissões)** | Spatie Laravel Permission | `^8.5` |
| **Integração SPA** | Inertia.js (Laravel & Vue) | `^3.0` |
| **Front-end** | Vue.js 3 (`<script setup lang="ts">`) + TypeScript | Vue `^3.5` / TS `^5.2` |
| **Roteamento Tipado** | Laravel Wayfinder | `^0.1.14` |
| **UI & Ícones** | Tailwind CSS + Reka UI + Lucide Vue + Vue Sonner | Tailwind `^4.1` |
| **Banco de Dados** | MySQL | `8.4` |
| **Qualidade & Testes** | PHPUnit, Larastan (PHPStan nível 7), Laravel Pint, `vue-tsc` | PHPUnit `^12.5` / Larastan `^3.9` |

### Arquitetura e Camada de Serviços
- `app/Services/EstoqueService.php` — criação de movimentações auditáveis, validações de saldo/lote e recálculo do custo médio ponderado.
- `app/Services/VendaService.php` — abertura/fechamento de caixa com conferência (`saldo_esperado` e `diferenca_caixa`), orquestração transacional de vendas, múltiplos pagamentos, troco e cancelamentos com estorno.
- `app/Actions/Auditing/RecordHttpAudit.php` e `app/Http/Middleware/RecordAuditLog.php` — registro automático de auditoria HTTP em banco (`audit_logs`) com mascaramento de campos sensíveis.

---

## 🔐 Perfis de Acesso e Permissões (RBAC)

O controle de acesso utiliza **`spatie/laravel-permission`** com 4 papéis pré-configurados no `RolesAndPermissionsSeeder`:

| Papel (Role) | Responsabilidades | Permissões |
| :--- | :--- | :--- |
| **Admin** *(Protegido)* | Acesso total irrestrito garantido em `Gate::before`. Único perfil com acesso à seção **Gestão de Acesso** e **Auditoria**. | Todas as **18** permissões |
| **Gerente** | Gestão da loja: catálogo, preços, promoções, estoque, lotes, PDV, cancelamentos, fechamento forçado de caixas e relatórios. | **14** permissões (exceto `manage_users`, `manage_roles`, `manage_permissions`, `view_auditoria`) |
| **Estoquista** | Back-office operacional: visualização do catálogo, entradas de mercadoria, lotes e registro de perdas/avarias. Sem acesso ao PDV ou relatórios financeiros. | **5** permissões (`view_produtos`, `view_estoque`, `add_estoque_entrada`, `add_estoque_perda`, `manage_lotes`) |
| **Operador de Caixa** | Estritamente Frente de Caixa (PDV): abrir/fechar o próprio caixa e registrar vendas. Não cancela cupons nem acessa catálogo/estoque. | **1** permissão (`operate_pdv`) |

### Permissões Granulares (18 chaves)
- **Catálogo:** `view_produtos`, `create_produtos`, `edit_produtos`, `delete_produtos`, `manage_promocoes`
- **Estoque:** `view_estoque`, `add_estoque_entrada`, `add_estoque_perda`, `manage_lotes`
- **PDV:** `operate_pdv`, `cancel_venda`, `apply_custom_discount`
- **Relatórios:** `view_relatorio_vendas`, `view_relatorio_estoque`
- **Administrativo (Admin):** `manage_users`, `manage_roles`, `manage_permissions`, `view_auditoria`

---

## 🛡️ Auditoria de Ações em Banco

Toda requisição autenticada registrada pelo middleware `RecordAuditLog` é salva na tabela `audit_logs` contendo:
- Usuário responsável (`user_id`, snapshot de nome e e-mail);
- UUID único da requisição (`request_id`);
- Método HTTP, caminho, nome da rota e rótulo legível da ação;
- Código de status HTTP, endereço IP, User-Agent e latência (`duration_ms`);
- Parâmetros de rota e **payload sanitizado** (campos sensíveis como senhas e tokens são automaticamente ocultados).

---

## 🗄️ Modelagem de Dados

| Módulo | Tabelas |
| :--- | :--- |
| **Autenticação & RBAC** | `users`, `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`, `audit_logs` |
| **Catálogo** | `categorias`, `produtos`, `categoria_produto` (pivot N:N), `promocoes`, `lotes` |
| **Estoque** | `movimentacoes_estoque` |
| **PDV & Operadores** | `caixas`, `sessoes_caixa` (inclui `saldo_esperado`, `diferenca_caixa`, `observacao_fechamento`) |
| **Vendas** | `vendas`, `venda_itens` (inclui `preco_unitario_praticado`), `venda_pagamentos` |

---

## 🚀 Como Executar Localmente

### Pré-requisitos
- **PHP >= 8.3** com extensões `pdo_mysql`, `mbstring`, `openssl`, `intl`, `bcmath`
- **Composer**
- **Node.js >= 20** e **npm**
- **MySQL 8.4**

### Passo a passo

```bash
# 1. Clone o repositório e entre na pasta
git clone https://github.com/SEU-USUARIO/SEU-REPOSITORIO.git
cd SEU-REPOSITORIO

# 2. Instale as dependências PHP e Node
composer install
npm install

# 3. Configure o ambiente
cp .env.example .env
php artisan key:generate
```

Configure o banco MySQL, timezone e idioma no `.env`:

```env
APP_NAME="SuperMercado PDV"
APP_TIMEZONE=America/Sao_Paulo
APP_LOCALE=pt_BR
APP_FALLBACK_LOCALE=pt_BR

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=estoque
DB_USERNAME=root
DB_PASSWORD=sua_senha
```

```bash
# 4. Execute migrations e seeders (papéis, permissões, usuários e dados demo)
php artisan migrate --seed

# 5. Compile os assets do front-end
npm run build

# 6. Inicie o servidor de desenvolvimento
php artisan serve
# Em outro terminal (para hot reload no front-end):
npm run dev
```

Acesse:
- **Vitrine Pública:** `http://localhost:8000/`
- **Acesso ao Sistema:** `http://localhost:8000/login`

---

## 👤 Contas de Demonstração

Criadas automaticamente pelo `RolesAndPermissionsSeeder` (senha padrão: **`password`**):

| Perfil | E-mail | Senha |
| :--- | :--- | :--- |
| **Admin** | `admin@supermercado.com` | `password` |
| **Gerente** | `gerente@supermercado.com` | `password` |
| **Estoquista** | `estoquista@supermercado.com` | `password` |
| **Operador de Caixa** | `caixa@supermercado.com` | `password` |

> ⚠️ **Atenção:** altere ou remova as contas de demonstração antes de publicar em produção.

---

## 🧪 Testes e Qualidade de Código

```bash
# Suíte de testes PHPUnit (domínio, RBAC, auditoria, melhorias e relatórios)
php artisan test --filter="SupermercadoDomainTest|AccessManagementAndAuditTest|SystemImprovementsTest"

# Análise estática PHPStan / Larastan (nível 7)
./vendor/bin/phpstan analyse

# Formatação de código PHP (Laravel Pint)
./vendor/bin/pint --test

# Checagem de tipos TypeScript / Vue e build de produção
npm run types:check
npm run build
```

---

## 📄 Licença

Este projeto está licenciado sob a licença [MIT](LICENSE).
