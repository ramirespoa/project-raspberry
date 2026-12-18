# Especificação de implementação — Golden Raspberry Awards API

**Projeto:** `projeto-golden-raspberry`  
**Versão:** 3.0  
**Data:** 2026-12-18  
**Autor:** Pablo Ramires  
**Repositório:** https://github.com/ramirespoa/project-raspberry  
**Objetivo:** documento-base para implementar o desafio técnico da Outsera usando Cursor.  
**Abordagem:** preparação do ambiente e Git, implementação incremental, testes exclusivamente de integração, registro transparente do uso de IA, medidas de segurança aplicáveis a uma PoC e boas práticas de engenharia explicitadas.

---

## Sumário

1. [Objetivo do desafio](#1-objetivo-do-desafio)
2. [Stack recomendada](#2-stack-recomendada)
3. [Preparação do projeto e do repositório Git](#3-preparação-do-projeto-e-do-repositório-git)
4. [Arquivo CSV fornecido](#4-arquivo-csv-fornecido)
5. [Contrato da API](#5-contrato-da-api)
6. [Regras de domínio](#6-regras-de-domínio)
7. [Persistência e modelo de dados](#7-persistência-e-modelo-de-dados)
8. [Risco crítico: ciclo de vida do SQLite em memória](#8-risco-crítico-ciclo-de-vida-do-sqlite-em-memória)
9. [Arquitetura, boas práticas e design patterns](#9-arquitetura-boas-práticas-e-design-patterns)
10. [Algoritmo](#10-algoritmo)
11. [Testes — exclusivamente integração](#11-testes--exclusivamente-integração)
12. [README obrigatório](#12-readme-obrigatório)
13. [Registro obrigatório de uso de IA](#13-registro-obrigatório-de-uso-de-ia)
14. [Plano incremental no Cursor](#14-plano-incremental-no-cursor)
15. [Prompt inicial para o Cursor](#15-prompt-inicial-para-o-cursor)
16. [Checklist final de aceite](#16-checklist-final-de-aceite)
17. [Decisões a confirmar antes de codificar](#17-decisões-a-confirmar-antes-de-codificar)
18. [Troubleshooting](#18-troubleshooting)
19. [Segurança](#19-segurança)
20. [Como gerar este PDF](#20-como-gerar-este-pdf)
21. [Reforços de boas práticas para a PoC](#21-reforços-de-boas-práticas-para-a-poc)

---

## 1. Objetivo do desafio

Construir uma API REST que lê um CSV com os indicados e vencedores do Golden Raspberry Awards na categoria **Pior Filme**, carrega os dados em um banco embarcado em memória durante a inicialização da aplicação e retorna:

- o menor intervalo entre duas vitórias consecutivas de um mesmo produtor;
- o maior intervalo entre duas vitórias consecutivas de um mesmo produtor;
- todos os produtores e pares de anos que empatarem nos extremos globais.

A avaliação poderá usar outros conjuntos de dados. Portanto, **não implementar regras específicas para os valores do CSV original**.

### Requisitos do enunciado

- API REST nível 2 de Richardson.
- Banco de dados em memória, usando SGBD embarcado. SQLite `:memory:` é a opção recomendada.
- Dados importados do CSV na inicialização da aplicação.
- Somente testes de integração.
- README com instruções para instalar, executar e testar.
- Repositório Git público.
- Registrar no repositório as interações com IA, incluindo prompts, decisões e uso de skills.
- Algoritmo genérico, preciso e independente do dataset fornecido.

REST nível 2 significa usar recursos/URLs e métodos HTTP adequados, com respostas HTTP e JSON. HATEOAS não é necessário; isso corresponderia ao nível 3.

---

## 2. Stack recomendada

- PHP 8.3 ou superior.
- Laravel 13.x, desde que a versão estável e seus requisitos estejam disponíveis no ambiente.
- SQLite em memória (`:memory:`), via PDO SQLite.
- PHPUnit, com testes de integração HTTP/Feature do Laravel.
- Composer.
- Git.
- Laravel Pint para padronização, se disponível no esqueleto gerado.

> **Nota sobre versão do Laravel:** se `composer create-project laravel/laravel . "^13.0"` falhar porque a versão ainda não está disponível no registry, verificar a versão estável atual com `composer show laravel/laravel --all` e ajustar o constraint. Registrar a decisão no `ai-log/002-architecture-decisions.md`. Não rebaixar silenciosamente para uma versão sem suporte.

Antes de instalar, verificar o ambiente. Não presumir que as ferramentas já estão instaladas.

### 2.1 Verificação inicial

```bash
php -v
composer --version
git --version
php -m | grep -Ei 'pdo|sqlite|mbstring|openssl'
```

Requisitos:
- PHP 8.3+;
- Composer;
- Git;
- extensões `pdo_sqlite`, `mbstring` e `openssl`.

Se faltar alguma dependência, identificar a distribuição/versão do sistema operacional antes de instalar. Em Ubuntu, uma instalação típica é:

```bash
sudo apt update
sudo apt install -y \
  php-cli \
  php-common \
  php-mbstring \
  php-xml \
  php-curl \
  php-sqlite3 \
  unzip \
  git \
  curl
```

Após a instalação, repetir as verificações. Se o PHP disponível não for compatível com a versão Laravel escolhida, parar e apresentar opções; não rebaixar a stack silenciosamente.

---

## 3. Preparação do projeto e do repositório Git

Esta etapa deve acontecer **antes da implementação da API**.

### 3.1 Criar o diretório local

```bash
mkdir projeto-golden-raspberry
cd projeto-golden-raspberry
```

Se o diretório já existir, inspecionar seu conteúdo antes de executar qualquer comando. Não sobrescrever arquivos existentes.

### 3.2 Criar o projeto Laravel

```bash
composer create-project laravel/laravel . "^13.0"
```

Validar a instalação:

```bash
php artisan --version
php artisan about
composer validate
composer audit
```

> `composer audit` verifica vulnerabilidades conhecidas nas dependências instaladas. Se reportar algo, avaliar se é corrigível com `composer update` antes de prosseguir.

Se a versão estável compatível disponível no momento não for Laravel 13, apresentar a versão e a justificativa antes de alterar a decisão.

### 3.3 Configurar o ambiente

```bash
cp .env.example .env
php artisan key:generate
```

Configurar no `.env`:

```env
APP_ENV=local
APP_DEBUG=true
APP_KEY=base64:...
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=sqlite
DB_DATABASE=:memory:

LOG_CHANNEL=stack
LOG_LEVEL=debug

SESSION_DRIVER=array
CACHE_STORE=array
QUEUE_CONNECTION=sync
```

> **Importante:** confirmar em `config/database.php` que a conexão `sqlite` usa `env('DB_DATABASE', database_path('database.sqlite'))`. Sem isso, o valor `:memory:` no `.env` pode não ser aplicado. Validar com `php artisan tinker` e `DB::connection()->getDatabaseName()` — deve retornar `:memory:`.

O `.env` é local e **não deve ser commitado**. O `.env.example` deve permanecer versionado, **sem segredos** e com valores de exemplo seguros (`APP_KEY=` vazio, `APP_DEBUG=false` como default de exemplo).

### 3.4 Criar diretórios e disponibilizar o CSV

```bash
mkdir -p storage/app/data
mkdir -p ai-log
```

Copiar `Movielist.csv` para `storage/app/data/Movielist.csv`. Validar:

```bash
wc -l storage/app/data/Movielist.csv    # esperado: 207
head -1 storage/app/data/Movielist.csv  # esperado: year;title;studios;producers;winner
ls -la storage/app/data/Movielist.csv
```

> **Segurança do CSV:** dado de entrada não confiável. O parser deve tratá-lo como tal (ver §19.4). Limitar tamanho máximo (ex.: 10 MB) e número máximo de linhas (ex.: 100.000).

### 3.5 Inicializar Git local

```bash
git init
git branch -M main
```

Revisar o `.gitignore`. Garantir que `.env`, `vendor/`, `node_modules/`, `*.sqlite`, `*.db`, `*.log`, `storage/logs/*`, `.idea/`, `.vscode/`, `.DS_Store` não sejam versionados. Garantir que `Movielist.csv`, `IMPLEMENTATION_SPEC.md`, `ai-log/` e `README.md` sejam versionados.

> **Segurança:** revisar `.gitignore` antes do primeiro commit para evitar vazamento de `.env`, credenciais, chaves SSH ou arquivos de IDE. Opcionalmente, usar `git-secrets`/`gitleaks` ou um hook de pré-commit simples.

### 3.6 Preparar o primeiro commit

Antes de qualquer commit, o repositório deve conter pelo menos: esqueleto Laravel, `composer.json`/`composer.lock`, `.env.example`, `.gitignore` revisado, CSV em `storage/app/data/Movielist.csv`, `IMPLEMENTATION_SPEC.md`, `ai-log/README.md` e README inicial.

```bash
php artisan test
git status
git add .
git status
```

**Não executar o primeiro commit sem aprovação explícita do desenvolvedor.** Commit inicial sugerido:

```bash
git commit -m "chore: initialize golden raspberry project"
```

Não criar repositório remoto nem publicar no GitHub sem autorização explícita.

> **Segurança:** antes de publicar, fazer varredura final por segredos (`git log -p | grep -iE 'secret|password|token|api_key'`). Se algo sensível for encontrado no histórico, reescrever o histórico (`git filter-repo`/`BFG`) ou recriar o repositório.

### 3.7 Estrutura esperada após a preparação inicial

```text
projeto-golden-raspberry/
├── app/
├── bootstrap/
├── config/
├── database/
├── public/
├── resources/
├── routes/
├── storage/
│   └── app/
│       └── data/
│           └── Movielist.csv
├── tests/
├── ai-log/
│   └── README.md
├── .env.example
├── .gitignore
├── artisan
├── composer.json
├── composer.lock
├── IMPLEMENTATION_SPEC.md
└── README.md
```

---

## 4. Arquivo CSV fornecido

Arquivo: `Movielist.csv`.

| Propriedade | Valor |
|---|---|
| Linhas de dados | 206 |
| Delimitador | `;` |
| Colunas | `year`, `title`, `studios`, `producers`, `winner` |
| Vitórias (`winner=yes`) | 42 |
| Separação de produtores | vírgula e palavra `and` |
| Encoding | UTF-8, sem BOM inicial |

Exemplos:

```text
Bob Cavallo, Joe Ruffalo and Steve Fargnoli
Debra Hayward, Tim Bevan, Eric Fellner, and Tom Hooper
```

Usar `fgetcsv()` com delimitador `;`. **Não usar `explode()`** para separar a linha CSV inteira.

> **Segurança no parsing:** validar tamanho máximo do arquivo e do número de linhas. Tratar `fgetcsv` com `escape` explícito (`fgetcsv($h, 0, ';', '"', '\\')`). Não usar `str_getcsv` em linhas gigantes sem limite. Nunca `eval` ou interpretar o conteúdo.

### 4.1 Resultado de referência do CSV fornecido

- mínimo: Joel Silver — 1 ano — 1990 → 1991;
- máximo: Matthew Vaughn — 13 anos — 2002 → 2015.

```json
{
  "min": [
    {
      "producer": "Joel Silver",
      "interval": 1,
      "previousWin": 1990,
      "followingWin": 1991
    }
  ],
  "max": [
    {
      "producer": "Matthew Vaughn",
      "interval": 13,
      "previousWin": 2002,
      "followingWin": 2015
    }
  ]
}
```

> **Atenção:** oráculo de integração, não regra do algoritmo. Validar se **Joel Silver** aparece com **um** ou **dois** pares em `min` (1989→1990 e 1990→1991 ambos têm intervalo 1). Confirmar com o CSV real e registrar no `ai-log`.

---

## 5. Contrato da API

### Endpoint proposto

```http
GET /api/v1/awards/golden-raspberry/worst-picture/producers/intervals
Accept: application/json
```

### Resposta de sucesso

HTTP `200 OK`, `Content-Type: application/json`.

```json
{
  "min": [
    {
      "producer": "Producer Name",
      "interval": 1,
      "previousWin": 2008,
      "followingWin": 2009
    }
  ],
  "max": [
    {
      "producer": "Another Producer",
      "interval": 99,
      "previousWin": 1900,
      "followingWin": 1999
    }
  ]
}
```

### Regras do contrato

- `min` e `max` são sempre arrays.
- `producer` é string; `interval`, `previousWin`, `followingWin` são inteiros.
- `interval = followingWin - previousWin`.
- Retornar **todos** os pares que tenham o menor ou o maior intervalo global.
- Se o mesmo produtor tiver mais de um par empatado no extremo, retornar todos.
- Não incluir campos extras, paginação, mensagens ou metadados.
- Sem pares consecutivos → `200` com `{"min": [], "max": []}`.

### Segurança do contrato

- Resposta **não deve vazar** stack traces, caminhos de arquivo, versões de dependências ou mensagens internas. Em `APP_DEBUG=false`, o Laravel já oculta stack traces; garantir que o ambiente de avaliação rode com `APP_DEBUG=false`.
- Cabeçalhos de segurança recomendados (§19.3): `X-Content-Type-Options: nosniff`, `Cache-Control: no-store`, `Referrer-Policy: no-referrer`.
- Endpoint é somente leitura (`GET`). `POST`/`PUT`/`DELETE` → `405`.
- Parâmetros de query desconhecidos: ignorar ou rejeitar com `400` (documentar a decisão).

---

## 6. Regras de domínio

### 6.1 Registros considerados

Somente `winner=yes` (após `trim` e comparação case-insensitive).

### 6.2 Separação de produtores

Separar por vírgulas e pela palavra `and` como separador independente (case-insensitive). Depois: `trim`, colapsar espaços, descartar vazios, preservar acentos/pontuação/grafia, não remover sobrenomes.

Exemplo:

```php
$parts = preg_split('/\s*,\s*|\s+and\s+/i', $producersField);
$parts = array_map(fn($p) => preg_replace('/\s+/', ' ', trim($p)), $parts);
$parts = array_filter($parts, fn($p) => $p !== '');
$parts = array_values(array_unique($parts));
```

> **Segurança:** limitar tamanho do campo `producers` (ex.: 2.000 caracteres) e número máximo de produtores por filme (ex.: 50). Validar que o nome não contém caracteres de controle e normalizar para UTF-8 válido (`mb_check_encoding`).

### 6.3 Identidade do produtor

Chave: nome normalizado por `trim` + colapso de espaços + case-insensitive UTF-8 (`mb_strtolower`). Preservar a primeira grafia normalizada encontrada. Não remover acentos, não inverter nomes, não remover pontuação, não fundir grafias diferentes, não usar comparação aproximada.

### 6.4 Vitórias consecutivas

Para cada produtor: reunir anos, ordenar crescentemente, comparar **somente adjacentes**, calcular `following - previous`.

```text
Anos: 1990, 1991, 1995, 2000
Pares: 1990→1991 (1), 1991→1995 (4), 1995→2000 (5)
```

### 6.5 Anos iguais e duplicidades

Não deduplicar vitórias de filmes distintos no mesmo ano (intervalo pode ser `0`). Duplicação acidental do mesmo produtor na mesma linha/filme deve ser eliminada.

### 6.6 Empates e ordenação

Determinar menor e maior intervalo global; retornar **todos** os pares empatados. Ordenação determinística: `producer` (alfabética UTF-8), `previousWin` crescente, `followingWin` crescente.

### 6.7 Dados inválidos

Falhar a importação inteira ao encontrar linha inválida, com número da linha e motivo. Validar cabeçalho, colunas, ano (faixa 1900–2100), título não vazio (máx. 500 chars), produtores com ao menos um nome, `winner` em `{yes, no}`. Não rejeitar linha só porque `studios` está vazio. Remover BOM UTF-8 do primeiro nome de coluna.

> **Segurança:** mensagens de erro de importação não devem ser expostas ao cliente HTTP em produção. Em `APP_DEBUG=false`, o Laravel retorna `500` genérico; o detalhe fica no log.

---

## 7. Persistência e modelo de dados

SQLite `:memory:`.

### `movies` — `id`, `year` (int), `title` (string), `winner` (bool/int)
### `producers` — `id`, `name` (exibição), `normalized_name` (unique)
### `movie_producer` — `movie_id`, `producer_id`, unique composto

Relacionamentos: filme N:N produtor. Constraints: unique em `producers.normalized_name`; unique composto em `movie_producer(movie_id, producer_id)`; índices em `movies.winner`, `movies.year` e FKs.

Não persistir intervalos calculados — calcular no endpoint/serviço.

> **Segurança:** usar **prepared statements** (Query Builder/Eloquent já faz). Nunca concatenar entrada em SQL. `PRAGMA foreign_keys = ON`. Não usar `DB::raw` com dados não validados.

---

## 8. Risco crítico: ciclo de vida do SQLite em memória

SQLite `:memory:` existe associado à conexão PDO. Outra conexão/processo vê outro banco vazio.

**Não fazer:** importação em comando Artisan separado; seeders em processo independente; reconectar após a carga; validar só com teste isolado.

### Estratégia de bootstrap

`AwardDataBootstrapper` idempotente: obtém conexão → garante schema → verifica se já carregou → importa em transação → marca concluído → propaga exceções claras.

Executar no ciclo de inicialização (provider dedicado ou middleware idempotente). **Não assumir que `AppServiceProvider::boot()` resolve todos os cenários.** Validar com o servidor HTTP real documentado no README.

> **Segurança:** o bootstrap lê arquivo do disco. Caminho fixo (não derivado de entrada do usuário). Validar existência, legibilidade e que não é symlink para fora do projeto. Em produção (se houver), `chmod 640` no arquivo e `chmod 750` no diretório.

---

## 9. Arquitetura, boas práticas e design patterns

### 9.0 Estrutura sugerida

```text
app/
├── Domain/
│   └── Awards/
│       └── Services/
│           └── ProducerIntervalCalculator.php
├── Http/
│   ├── Controllers/
│   │   └── ProducerAwardController.php
│   └── Middleware/
│       ├── EnsureAwardDataLoaded.php
│       └── SecurityHeaders.php
├── Infrastructure/
│   └── Import/
│       ├── CsvMovieReader.php
│       ├── AwardDataImporter.php
│       └── AwardDataBootstrapper.php
└── Models/
    ├── Movie.php
    └── Producer.php

database/
└── migrations/

routes/
└── api.php

tests/
└── Feature/
    ├── ProducerAwardEndpointTest.php
    ├── CsvImportEndpointTest.php
    └── ProducerIntervalScenariosTest.php

ai-log/
├── README.md
├── 001-requirements-analysis.md
├── 002-architecture-decisions.md
├── 003-implementation-log.md
├── 004-test-strategy.md
└── 005-test-strategy-rationale.md
```

A estrutura é referência, não obrigação. Respeitar convenções reais do Laravel gerado.

### 9.1 🆕 Boas práticas adotadas

| Boa prática | Onde está previsto |
|---|---|
| **SRP — responsabilidade única** | §9 — cada classe tem uma responsabilidade |
| **Controller fino** | §9 — controller só coordena e devolve JSON |
| **Injeção de dependência** | Laravel service container; construtores |
| **Transações** | §7 e §9 — importação em transação |
| **Idempotência** | §8 — bootstrapper idempotente |
| **Fail fast** | §6.7 — CSV inválido falha inteiro |
| **Validação de entrada** | §6.7 — cabeçalho, colunas, tipos, faixa, tamanho |
| **Normalização explícita** | §6.2 e §6.3 |
| **Ordenação determinística** | §6.6 |
| **Generalidade** | §1 e §10 — algoritmo independente do dataset |
| **REST nível 2** | §5 |
| **Contrato explícito** | §5 — JSON exato, sem campos extras |
| **Prepared statements** | §7 (nota de segurança) |
| **Segurança de resposta** | §5 e §19.3 |
| **Segurança de parsing** | §4 e §6.2 |
| **Segurança de supply chain** | §3.2 e §19.6 |
| **Logging seguro** | §19.7 |
| **Testes de integração** | §11 — 16 obrigatórios + 6 de segurança |
| **Documentação** | §12 e §13 |
| **Git limpo** | §3.5 e §3.6 |
| **Conventional Commits** | §3.6 |
| **`declare(strict_types=1)`** | §21 (reforço recomendado) |
| **DTOs/Value Objects** | §21 (reforço recomendado) |
| **Enums** | §21 (reforço recomendado) |
| **API Resource** | §21 (reforço recomendado) |
| **Config externalizada** | §21 (reforço recomendado) |
| **PHPStan/Larastan** | §21 (reforço recomendado) |
| **Laravel Pint** | §2 e §21 |
| **`composer audit`** | §3.2 e §21 |
| **Health check `/up`** | §21 (reforço recomendado) |
| **Log estruturado (JSON)** | §19.7 |

### 9.2 🆕 Design patterns previstos

#### Explícitos no documento

| Pattern | Onde aparece | Papel |
|---|---|---|
| **Service Layer** | `ProducerIntervalCalculator`, `AwardDataImporter`, `AwardDataBootstrapper`, `CsvMovieReader` | Isolar lógica de negócio e infraestrutura do controller |
| **Dependency Injection** | Laravel service container | Injetar serviços no controller e nos serviços |
| **Middleware (Chain of Responsibility)** | `EnsureAwardDataLoaded`, `SecurityHeaders` | Responsabilidades transversais antes do controller |
| **Repository (implícito)** | Eloquent Models `Movie`, `Producer` | Abstrair acesso a dados; para PoC, Eloquent já cumpre o papel |
| **DTO (implícito)** | Registros estruturados retornados pelo `CsvMovieReader` | Transportar dados entre parser e importer sem acoplar a arrays soltos |
| **Template Method (implícito)** | `AwardDataBootstrapper::ensureLoaded()` | Sequência fixa (schema → verificar → importar → marcar) com passos variáveis internos |
| **Singleton (via container)** | Serviços registrados como singleton | Uma única instância por request/ciclo |
| **Facade (Laravel)** | `DB::transaction`, `Log::`, `Storage::` | Acesso simplificado a subsistemas |
| **Strategy (potencial)** | `MovieReader` como interface + implementações por formato | Se houver mais de um formato de CSV no futuro |
| **Adapter (potencial)** | Se o CSV virar JSON/XML | `MovieReader` + adapters |
| **Factory (via Eloquent)** | `Producer::firstOrCreate(...)` | Factory method do Eloquent |

#### 9.3 🆕 Deliberadamente evitados (e por quê)

| Pattern | Por que **não** usar na PoC |
|---|---|
| **Repository "de livro"** (interface + implementação + binding) | Overkill para 3 tabelas e 1 endpoint. Eloquent já é um repository. Adicionar camadas artificiais aumenta o código sem ganho real. |
| **CQRS** | Não há escrita via API. |
| **Event Sourcing** | Não há auditoria de mudanças de estado. |
| **Hexagonal/Ports & Adapters completo** | A estrutura `Domain/Infrastructure/Http` já dá o espírito sem cerimônia excessiva. |
| **DDD tático completo** (Aggregates, Domain Events) | Domínio pequeno demais. |
| **Factory Method para testes** | Testes de integração usam fixtures CSV, não factories de modelo. |
| **Unit of Work explícito** | `DB::transaction` do Laravel já cumpre. |

> **Postura para a entrevista:** *"Usei Service Layer, DI, Middleware e Eloquent como repository implícito. Não forcei Repository/DDD tático porque o domínio é pequeno e isso viraria over-engineering. Documentei essa decisão no `ai-log`. Saber quando **não** aplicar pattern é sinal de senioridade."*

### 9.4 Responsabilidades

**CsvMovieReader** — abrir, tratar BOM, validar cabeçalho, `fgetcsv`, validar tipos, converter registros, identificar erros por linha, separar/normalizar produtores.

**AwardDataImporter** — receber registros, inserir filmes, inserir/localizar produtores, criar associações N:N, transação, impedir duplicatas na mesma linha.

**AwardDataBootstrapper** — garantir schema + importação na conexão em memória, idempotente, sem estado parcial em falha.

**ProducerIntervalCalculator** — receber vitórias, ordenar anos, calcular intervalos adjacentes, identificar extremos globais, retornar todos os empates, não depender de nomes/anos/quantidades fixas.

**ProducerAwardController** — coordenar chamada ao serviço, retornar JSON no contrato, sem parsing/algoritmo.

**SecurityHeaders (middleware)** — adicionar cabeçalhos de segurança; não interfere na lógica de negócio.

**EnsureAwardDataLoaded (middleware)** — executar bootstrap idempotente antes do controller; garantir conexão com schema e dados.

---

## 10. Algoritmo

```text
intervals = []

para cada produtor:
    years = anos de filmes vencedores associados
    ordenar years crescentemente

    para i de 1 até tamanho(years) - 1:
        previous = years[i - 1]
        following = years[i]
        interval = following - previous
        adicionar { producer, interval, previousWin, followingWin }

se intervals vazio: retornar { min: [], max: [] }

minInterval = menor interval
maxInterval = maior interval

min = todos com interval == minInterval
max = todos com interval == maxInterval

ordenar min e max deterministicamente
retornar { min, max }
```

Complexidade: `O(V log V)` para ordenar + `O(V)` para varrer. Volume pequeno — priorizar clareza e correção.

> **Segurança:** limitar número máximo de vitórias processadas (ex.: 1.000.000) para evitar consumo excessivo em datasets maliciosos. Não usar recursão profunda. Não usar `eval`.

---

## 11. Testes — exclusivamente integração

> **🆕 Por que não há testes unitários:** o enunciado exige **"somente testes de integração"**. Esta seção segue o requisito à risca. Se o requisito fosse "unitários + integração", os candidatos naturais seriam `ProducerIntervalCalculator` (lógica pura de intervalos) e `CsvMovieReader::splitProducers()` (regex de separação por vírgula/`and`). A decisão está registrada em `ai-log/005-test-strategy-rationale.md`.

Não criar testes unitários. Usar testes Laravel Feature/HTTP que inicializem a aplicação, usem SQLite em memória, executem bootstrap/importação, chamem o endpoint HTTP e validem status, estrutura e conteúdo JSON.

Cenários podem usar CSVs pequenos em diretório temporário ou fixtures controladas. Garantir banco limpo e dataset isolado em cada cenário. Não alterar o CSV original para simular bordas.

### Casos obrigatórios

1. Dataset oficial: Joel Silver (1; 1990→1991) e Matthew Vaughn (13; 2002→2015) — **confirmar se Joel Silver aparece com 1 ou 2 pares em `min`**.
2. Produtor com uma vitória: não gera intervalo.
3. Dois produtores no mesmo filme vencedor: ambos recebem a vitória.
4. Produtor com três ou mais vitórias: comparar somente anos adjacentes.
5. Empate no mínimo: retornar todos os pares/produtores empatados.
6. Empate no máximo: retornar todos os pares/produtores empatados.
7. Múltiplos extremos do mesmo produtor: retornar todos os pares desse produtor que atinjam o extremo.
8. Duas vitórias no mesmo ano em filmes diferentes: intervalo `0`.
9. Produtor repetido na mesma linha: contar uma única associação produtor-filme.
10. Separadores variados: vírgula, `and`, `, and`, espaços extras.
11. Nomes com acentos: preservar UTF-8.
12. CSV fora de ordem cronológica: resultado correto.
13. Nenhum par consecutivo: HTTP 200 com arrays vazios.
14. Linha inválida: falhar carga explicitamente, sem resultado parcial.
15. Cabeçalho com BOM UTF-8: aceitar corretamente.
16. `winner` com espaços/caixa diferente: normalizar conforme regra documentada.

### Casos de segurança (adicionais)

17. **Método HTTP não permitido:** `POST` no endpoint → `405`.
18. **Rota inexistente:** `GET /api/v1/nao-existe` → `404` sem stack trace.
19. **Cabeçalhos de segurança presentes:** `X-Content-Type-Options: nosniff`, `Cache-Control: no-store`, `Referrer-Policy: no-referrer`.
20. **Sem vazamento de stack trace:** com `APP_DEBUG=false`, forçar erro interno e verificar ausência de caminho de arquivo e versão de framework.
21. **CSV com caractere de controle no nome do produtor:** rejeitar linha ou sanitizar; não quebrar o JSON.
22. **CSV com nome de produtor gigante:** rejeitar acima do limite configurado.

### 🆕 Onde testes unitários fariam sentido (se o requisito fosse diferente)

| Onde | Por quê |
|---|---|
| `ProducerIntervalCalculator` | Lógica pura: anos → intervalos. Fácil de testar com arrays. |
| `CsvMovieReader::splitProducers()` | Regex com bordas (`, and`, `and` em palavra, espaços). |
| `CsvMovieReader::normalizeName()` | `trim` + colapso + `mb_strtolower`. |
| `AwardDataImporter::dedupeAssociations()` | Produtor repetido na mesma linha conta uma vez. |

**Não criar** esses testes agora — apenas documentar no `ai-log/005
