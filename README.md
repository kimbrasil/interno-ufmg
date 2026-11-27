# Interno UFMG - Rotas e Horários

> **Plugin WordPress para gestão e consulta do transporte interno da UFMG (Campus Pampulha)**. Centraliza linhas, variantes de trajeto, itinerários, paradas georreferenciadas e grades horárias em uma única base de dados, disponibilizando essas informações por meio de um shortcode público, uma PWA instalável com funcionamento offline, uma API REST e um painel administrativo completo para manutenção e importação dos dados operacionais.

- **Nome:** Interno UFMG - Rotas e Horários
- **Versão:** 2.1.0
- **Autor:** Bruno Bicalho - UFMG (PRA — Pró-Reitoria de Administração, https://ufmg.br/pra/)
- **Licença:** GPL-2.0+
- **Text Domain:** `interno-ufmg`

## 🎯 Objetivo do Projeto
O plugin foi criado para concentrar em uma única aplicação todas as informações do transporte interno da UFMG no Campus Pampulha, eliminando a necessidade de manter horários, itinerários e trajetos em múltiplos sistemas. A mesma base de dados alimenta o shortcode público, a PWA, a API REST e os recursos administrativos do WordPress.

O sistema modela a operação com suporte a múltiplas linhas, variantes de trajeto, categorias de dia, paradas georreferenciadas, itinerários completos e visualização cartográfica das rotas. Isso permite que atualizações operacionais sejam refletidas automaticamente em todos os canais de consulta.

---

## 📋 Arquitetura e Componentes

O plugin está estruturado para suportar múltiplos pontos de acesso aos dados, garantindo performance e disponibilidade:

### 1. Camada Administrativa (WP-Admin)
Gerenciada pelo menu **Interno UFMG**, permite que gestores da PRA-UFMG mantenham a operação atualizada:
- **CPTs Dedicados:** `interno_linha` e `interno_ponto` armazenam os dados de rotas e pontos de parada com metadados georreferenciados.
- **Importador de Dados:** Ferramenta que processa arquivos JSON e CSV, permitindo atualizações em massa ou importação de datasets padronizados.
- **Calendário Acadêmico:** Definição de períodos de funcionamento, permitindo a gestão inteligente de grades de horários (aulas, férias, feriados).

### 2. Camada Pública (Frontend)
Disponibilizada via Shortcode `[interno_ufmg_rotas]`:
- **Mapa Interativo:** Baseado em **Leaflet.js** com **Ant Path** para desenhar rotas animadas.
- **Filtros e Consulta:** Interface responsiva para busca de próximas partidas, filtragem por linha e por dia da semana.
- **Itinerários:** Detalhamento completo do percurso, exibindo paradas, tempos estimados e traçado geográfico.

### 3. Progressive Web App (PWA)
Acessível em `/interno/`, oferece uma experiência nativa no navegador:
- **Offline First:** Utiliza **Service Workers** e **Cache API** para permitir a consulta de linhas e horários mesmo sem internet.
- **Sincronização:** Sincroniza periodicamente com o servidor quando online e armazena o payload no `localStorage`.
- **Experiência de App:** Instalável na tela inicial, com ícones personalizados, manifest `standalone` e planejamento de deslocamento origem-destino.

### 4. API de Integração
- **REST API:** Endpoint em `/wp-json/interno-ufmg/v1/rotas` que expõe toda a estrutura do transporte em formato JSON.
- **Fallback AJAX:** Endpoint compatível com `admin-ajax.php` para garantir retrocompatibilidade.
- **Payload:** Estruturado em `campus`, `pontos` e `linhas` (com suas variantes, itinerários e horários de partida), pronto para consumo por qualquer cliente.

---

## 🛠️ Tecnologias Utilizadas
- **Core:** WordPress (PHP 7.4+).
- **Frontend:** JavaScript Vanilla, Leaflet, Leaflet-Ant-Path, CSS Mobile-First.
- **Offline:** PWA, Service Workers (Cache-First, Network-First).
- **Dados:** JSON, CSV, CPTs, Taxonomias WordPress.
- **Build:** Nenhuma dependência externa necessária (zero build).

---
O **Interno UFMG** é uma plataforma digital para publicação, administração e distribuição dos dados operacionais do transporte interno da **Universidade Federal de Minas Gerais (UFMG)** no **Campus Pampulha**. O plugin foi desenvolvido para substituir informações dispersas por uma base única capaz de alimentar simultaneamente o portal institucional, a aplicação PWA, a API pública e futuras integrações.

O sistema armazena e organiza linhas, variantes de trajeto, itinerários, paradas georreferenciadas, geometrias de rota e grades horárias, permitindo que alterações operacionais sejam refletidas automaticamente em todos os canais de consulta. A modelagem contempla diferentes contextos de operação, incluindo dias úteis, sábados, férias e recessos acadêmicos, além de domingos e feriados.

Além da simples consulta de horários, o projeto fornece recursos de navegação e planejamento de deslocamento dentro do campus, com visualização cartográfica das rotas, cálculo de próximas partidas, exibição detalhada de itinerários e identificação das linhas que conectam dois pontos de parada.

A arquitetura foi organizada em quatro camadas principais:
- **Camada de dados**, responsável por montar o payload consumido pelo frontend, API e PWA, utilizando CPTs do WordPress ou arquivos JSON de fallback;
- **Camada pública**, composta pelo shortcode `[interno_ufmg_rotas]`, mapa interativo, consultas de horários e visualização de itinerários;
- **Camada de integração**, disponibilizada por REST API e endpoint AJAX compatível com usuários autenticados e visitantes;
- **Camada administrativa**, com CPTs, meta boxes, calendário acadêmico e importação em massa de linhas e paradas.

Principais capacidades da solução:
- **Shortcode público** `[interno_ufmg_rotas]` com mapa interativo (Leaflet + Ant Path), próximas partidas, filtros, itinerários e visualização de rotas;
- **PWA instalada em `/interno/`**, preparada para uso em campo mesmo com conectividade limitada;
- **API REST pública** `GET /wp-json/interno-ufmg/v1/rotas`, utilizada pelo frontend, pela PWA e por integrações externas;
- **CPTs dedicados** (`interno_linha` e `interno_ponto`) para modelagem de linhas e paradas diretamente no WordPress;
- **Importação de dados JSON e CSV** para atualização rápida da operação;
- **Fallback automático para datasets locais** em `/data`, garantindo disponibilidade mesmo sem registros cadastrados no banco;
- **Interface acessível e mobile-first**, seguindo boas práticas de usabilidade e contraste visual.

### Principais benefícios

- Fonte única de dados para site institucional, PWA e integrações externas;
- Atualização operacional sem necessidade de alterações em código;
- Disponibilização consistente de horários, itinerários, paradas e trajetos em todos os canais;
- Funcionamento offline para consulta de informações previamente sincronizadas;
- Fallback automático para os datasets embarcados quando não existem registros cadastrados no WordPress;
- Estrutura preparada para manutenção institucional do transporte interno da UFMG.

### Cenário de uso

O fluxo típico de operação consiste no cadastro ou importação das paradas e linhas pelo painel administrativo, geração automática do payload consolidado pela camada de dados e publicação dessas informações simultaneamente no shortcode público, na PWA instalável e na API REST. Dessa forma, uma alteração realizada pela equipe responsável passa a refletir em todos os pontos de consulta sem duplicação de cadastro ou sincronizações manuais.

O sistema também foi projetado para manter disponibilidade mesmo em ambientes recém-instalados ou durante atividades de manutenção, utilizando os arquivos embarcados em `/data` como fonte alternativa quando não existem registros publicados nos CPTs do WordPress.

---

## ✨ Funcionalidades

### 🎯 Frontend público (shortcode)

| Funcionalidade | Descrição |
|---|---|
| `[interno_ufmg_rotas]` | Insere o painel completo em qualquer página/post. Atributos opcionais: `id` (ID do post da linha) e `linha` (número ou nome — tolerante a zeros, ex.: `"03"` encontra "Linha 03") |
| Mapa interativo | Leaflet 1.9.4 + leaflet-ant-path (CDN unpkg): paradas como pins, traçado animado da rota, popups com horários |
| Próximas partidas | Até 4 próximas saídas calculadas no cliente (`get_proximas_partidas`): "Partindo agora", "Em %d min" (urgente ≤ 10 min) ou "Em %dh %dmin", com fallback para o dia seguinte |
| Filtro por linha | Pills com badge na cor da linha (`corHex`) |
| Categorias de dia | 4 abas: **Dias Úteis**, **Sábados**, **Férias e Recessos**, **Domingos e Feriados** — a categoria do dia atual é detectada automaticamente (ver [Calendário](#-calendário-de-férias-e-recessos)) |
| Rotas combinadas | Variantes de uma mesma linha são combinadas (`combinar_rotas`, chave `id1+id2`) e a rota principal aparece primeiro |
| Itinerário | Paradas em ordem com horários de passagem |
| Acessibilidade | ARIA live regions, navegação por teclado, foco visível, contraste alto |

### 📱 PWA em `/interno/`

- **App instalável** (manifest dinâmico servido em `/interno/manifest.json`): `display: standalone`, `theme_color #003366`, `background_color #0f172a`, `lang pt-BR`, ícones de 72 a 512 px (`any` + `maskable`), shortcuts (Mapa, Próximos, Linhas) e screenshots;
- **Service Worker** `/interno/sw.js` com 4 caches versionados (`interno-ufmg-{static,dynamic,api,map-tiles}-vX`, versão padrão `2.2.0`): *cache-first* para assets estáticos/CDN, *network-first* para API e HTML, *stale-while-revalidate* para tiles do OpenStreetMap (limite de 350 tiles com `trimCache`); ignora `/wp-admin` e `/wp-login.php`; responde à mensagem `skipWaiting` e limpa caches antigos no `activate`;
- **4 telas** no menu lateral: 🗺️ Mapa Interativo, ⏱️ Próximos ônibus, 🚌 Linhas e Horários, 📋 Itinerário Detalhado;
- **Planejador origem→destino** (`findLinesBetweenStops`): linhas que atendem ambos os pontos na ordem correta, com próximo horário de saída na origem;
- **Sincronização**: busca o payload da API a cada 5 min (`SYNC_INTERVAL`) e no evento `online`, gravando em `localStorage` (`internoPayloadCache`, `internoLastSync`) para uso **offline**;
- **Favoritos persistentes** de paradas e linhas (`internoFavoritesStops`, `internoFavoritesLines`).

### 🛠️ Administrativo (WP-Admin)

Menu **Interno UFMG** (`manage_options`, ícone `dashicons-bus`) com:

| Submenu | Descrição |
|---|---|
| **Visão Geral** | Totais, atalhos e status dos dados (banco vs. arquivos embutidos) |
| **Horários e Trajetos** | Consulta/edição das linhas e rotas |
| **Importar Dados** | Importador em massa (ver abaixo) |
| **Calendário** | Datas e intervalos de férias/recesso (ver abaixo) |

**CPTs e taxonomia:** `interno_linha` (linhas) e `interno_ponto` (paradas), ambos com `show_in_rest`, suportam título e editor; taxonomia `interno_campus` nos dois; colunas admin de número, cor, shortcode e coordenadas.

**Meta boxes (3):** coordenadas do ponto com mapa, informações da linha e repetidor de rotas.

**Importador** (`admin/importador.php`):
- **Fontes:** `preset` (dados embutidos `data/paradas.json` + `data/linhas.json`, extraídos do repositório `internorotas/ufmg`), upload de arquivo JSON, ou upload de CSV (convertido por `csv_to_json_paradas` / `csv_to_json_linhas`); há links de download dos CSVs embutidos;
- **Alvo:** ambos, somente paradas ou somente linhas;
- **Opção "limpar anteriores"** (marcada por padrão) remove registros não presentes na fonte;
- Protegido por nonce (`interno_import_action` / `interno_import_nonce`) e capability `manage_options`.

### 🔌 API

| Endpoint | Descrição |
|---|---|
| `GET /wp-json/interno-ufmg/v1/rotas` | Payload completo, sem parâmetros de query, `permission_callback => __return_true` (público) |
| `GET /wp-admin/admin-ajax.php?action=interno_get_rotas` | Fallback AJAX (`wp_ajax_` + `wp_ajax_nopriv_`) que responde `wp_send_json_success(...)` com o mesmo payload |

**Payload** (`Interno_UFMG_Data::get_payload()`):

```json
{
  "campus": { "nome": "Campus Pampulha UFMG", "lat": -19.8690, "lng": -43.9664, "zoom": 15 },
  "pontos": { "P01": { "idParada": "P01", "nome": "...", "lat": -19.8628, "lng": -43.9612, "descricao": "..." } },
  "linhas": [ { "id": 123, "numero": 1, "nome": "Linha 01", "corHex": "#E5007A", "rotas_por_dia": { "dias_uteis": [...] } } ],
  "meta": { "fonte": "banco", "gerado": "2026-11-27T13:00:00-03:00" }
}
```

- `meta.fonte` é `banco` quando há linhas publicadas no CPT, ou `arquivos` quando usa o fallback em `data/linhas.json` (IDs `bundled-N`);
- a página da PWA injeta ainda `meta.diaAtual` (categoria do dia corrente) no payload embutido no HTML.

---

## ⚙️ Requisitos

| Requisito | Mínimo |
|---|---|
| WordPress | **5.8+** |
| PHP | **7.4+** |
| Navegador (frontend) | Suporte a ES6, Leaflet e Service Worker para o modo PWA/offline |

Não há etapa de build: os assets são servidos diretamente pelo plugin. Não são necessários Composer, WP-CLI ou constantes de debug.

---

## 🚀 Instalação

1. Copie a pasta `interno-ufmg/` para `wp-content/plugins/` (ou envie o ZIP em **Plugins → Adicionar Novo → Enviar Plugin**);
2. Ative o plugin **"Interno UFMG - Rotas e Horários"** no WP-Admin;
3. (Opcional) Vá em **Interno UFMG → Importar Dados** e importe o preset embutido ou faça upload de `linhas.json` / `paradas.json` / CSVs — se não importar, o plugin usa automaticamente os dados embutidos em `/data`;
4. Insira o shortcode em uma página:

```php
[interno_ufmg_rotas]
```

```php
[interno_ufmg_rotas linha="03"]   <!-- apenas a Linha 03 -->
[interno_ufmg_rotas id="123"]     <!-- linha específica por ID de post -->
```

5. (Opcional) Acesse **`/interno/`** para o app PWA instalável.

**Ativação/atualização:** na ativação o plugin registra CPTs/taxonomia, as rewrite rules da PWA e faz `flush_rewrite_rules()`. A cada `init` (prioridade 5) ele compara a option `interno_ufmg_version` com a constante `INTERNO_UFMG_VERSION` e, se diferente, re-registra e faz flush novamente (rotina `interno_ufmg_update()`).

---

## 🗓️ Calendário de Férias e Recessos

A categoria do dia é resolvida por `Interno_UFMG_Data::get_current_day_category()`:

1. Se a option **`interno_ufmg_calendario`** (editável em **Interno UFMG → Calendário**) tiver:
   - `datas`: uma data `Y-m-d` por linha, ou
   - `intervalos`: uma linha por intervalo no formato `Y-m-d;Y-m-d`,

   e a data atual cair em algum deles → **`ferias_recesso`**;
2. Senão, pelo dia da semana: domingo (0) → `domingos`, sábado (6) → `sabados`, demais → `dias_uteis`.

| Slug | Label |
|---|---|
| `dias_uteis` | Dias Úteis |
| `sabados` | Sábados |
| `ferias_recesso` | Férias e Recessos |
| `domingos` | Domingos e Feriados |

Nomes legados (`diasUteis`, `sabado`, `ferias`, `domingo`, etc.) são normalizados por `normalize_categoria()`.

---

## 🗄️ Modelo de Dados

### Camada de dados (`includes/class-interno-data.php`)

- `get_linhas()` lê primeiro os posts `interno_linha` publicados (ordenados por título); se não houver, usa `data/linhas.json`;
- resolução de rotas de uma linha, na ordem: meta canônica **`_interno_rotas`** → legada `_interno_sublinhas` + `_interno_horarios` → formato simples legado;
- `build_linha()` monta `rotas_por_dia` (horários agrupados por hora) e coloca a rota principal primeiro.

### Meta keys

| Post | Meta keys |
|---|---|
| `interno_ponto` | `_interno_ponto_id_externo`, `_interno_ponto_lat`, `_interno_ponto_lng`, `_interno_ponto_referencia` |
| `interno_linha` | `_interno_numero_linha`, `_interno_cor_linha`, `_interno_tipo_trajeto`, `_interno_rotas` (canônica); legadas: `_interno_sublinhas`, `_interno_horarios`, `_interno_pontos_linha`, `_interno_geojson_rota` |

### Dados embutidos (`/data`)

- `linhas.json`: `categoriasDias[].linhas[]` com `nome`, `corHex`, `sublinha`, `idRota`, `coordenadasTrajeto`, `itinerarioParadasIds`, `trajetoDetalhado`, `horarios`;
- `paradas.json`: `paradas[]` com `idParada` (ex.: `P01`), `nome`, `linhasAtendidas`, `coordenadas` `[lat, lng]`, `categoria`, `descricao`;
- `linhas.csv` / `paradas.csv`: versões para download no importador.

---

## 🗺️ Configuração exposta ao JS

O script `interno-ufmg-mapa-js` recebe o objeto **`internoUfmgConfig`**:

```js
{
  restUrl, ajaxUrl, pluginUrl, dayCat,
  i18n: { partindoAgora, emMinutos, emHorasMinutos, amanha, segunda },
  center: { lat: -19.8690, lng: -43.9664, zoom: 15 },
  bounds: { southWest: [-19.890, -43.990], northEast: [-19.845, -43.940] }
}
```

A PWA recebe `window.internoPwaConfig` (manifest, sw, payload inicial etc.).

---

## 📂 Estrutura de Arquivos

```
interno-ufmg/
├── interno-ufmg.php                  # Header do plugin, constantes, hooks de
│                                     # ativação/atualização, rewrite rules da PWA e
│                                     # manifest dinâmico
├── README.md
├── admin/
│   ├── admin-routes.php              # Menu admin (Visão Geral, Horários e Trajetos,
│   │                                 # Importar Dados, Calendário) + option do calendário
│   └── importador.php                # Importador (preset/upload JSON/CSV → CPTs)
├── includes/
│   ├── class-interno-ufmg.php        # Singleton, registro de assets, internoUfmgConfig
│   ├── class-interno-data.php        # Camada de dados: categorias de dia, get_linhas,
│   │                                 # build_linha, get_payload
│   ├── class-interno-cpt.php         # CPTs interno_linha / interno_ponto, taxonomia
│   │                                 # interno_campus, colunas admin
│   ├── class-interno-metaboxes.php   # Meta boxes (coordenadas, info da linha, rotas)
│   ├── class-interno-api.php         # REST /wp-json/interno-ufmg/v1/rotas + AJAX
│   └── class-interno-shortcode.php   # [interno_ufmg_rotas] + get_proximas_partidas
├── languages/                        # Traduções (pt_BR)
├── public/
│   ├── css/public.css                # Estilos do shortcode (mobile-first, WCAG AA)
│   ├── js/
│   │   ├── mapa-interno.js           # Mapa Leaflet + Ant Path
│   │   └── public-ui.js              # UI: filtros, abas, timeline, itinerário
│   ├── partials/
│   │   └── interno-ufmg-display.php  # Template renderizado pelo shortcode
│   └── pwa/
│       ├── index.php                 # App shell da PWA (views + payload embutido)
│       ├── pwa.js                    # Lógica do app (sync, offline, favoritos, planner)
│       ├── pwa.css
│       ├── sw.js                     # Service Worker (4 caches, estratégias, tile cap)
│       └── icons/                    # Ícones 72–512 px + screenshots
└── data/
    ├── linhas.json / paradas.json    # Dados embutidos (fallback)
    └── linhas.csv / paradas.csv
```

---

## 🛠️ Tech Stack

| Camada | Tecnologias |
|---|---|
| Backend | PHP 7.4+, WordPress Plugin API (CPT, taxonomia, meta boxes, options, REST API, AJAX, rewrite rules) |
| Dados | CPTs `interno_linha` / `interno_ponto` + fallback JSON em `/data` |
| Frontend | Vanilla JS, Leaflet 1.9.4 + leaflet-ant-path (unpkg), OpenStreetMap tiles |
| PWA | Manifest dinâmico, Service Worker (Cache API), localStorage |
| Estilos | CSS custom properties, mobile-first, tokens PRA-UFMG, WCAG 2.1 AA |
| Build | Nenhum — sem dependências de build; sem Composer/WP-CLI obrigatórios |

---

## 🤝 Contribuição e Suporte

- Constantes úteis definidas no bootstrap: `INTERNO_UFMG_VERSION`, `INTERNO_UFMG_FILE`, `INTERNO_UFMG_DIR`, `INTERNO_UFMG_URL`, `INTERNO_UFMG_BASENAME`.
- Bugs e melhorias: abra uma issue no repositório do projeto ou fale com a **PRA-UFMG** (https://ufmg.br/pra/).

---

## 📜 Licença e Autor

| Item | Detalhes |
|---|---|
| Licença | **GPL-2.0+** |
| Autor | **Bruno Bicalho - UFMG** — https://ufmg.br/pra/ |
| Versão | **2.1.0** |
