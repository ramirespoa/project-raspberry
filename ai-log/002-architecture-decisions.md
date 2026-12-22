# 002 — Decisões de arquitetura

**Data:** 2026-12-18  
**Ferramenta:** Cursor (Composer / Agent)

## Stack

| Decisão | Escolha | Justificativa |
|---|---|---|
| Linguagem | PHP 8.3.6 | Disponível no ambiente; requisito da especificação |
| Framework | Laravel 13.x (skeleton `v13.11.0`, framework `v13.48.0`) | Constraint `^13.0` resolvido com sucesso no Packagist |
| Banco | SQLite `:memory:` via PDO | SGBD embarcado em memória, sem serviço externo |
| Testes | PHPUnit Feature/HTTP (integração) | Exigência do enunciado — sem testes unitários |
| Formatação | Laravel Pint (incluso no skeleton) | Padronização PHP |

## Ambiente local (extensões PHP)

Inicialmente `pdo_sqlite`/`xml` não estavam disponíveis (sem `sudo` na sessão do agente). Foi usado um fallback temporário em `.php-ext/` via `PHP_INI_SCAN_DIR`.

**Atualização (2026-12-18):** o desenvolvedor instalou via apt na raiz do projeto:

```bash
sudo apt install -y php8.3-sqlite3 php8.3-xml
```

Pacotes confirmados (`dpkg -l`): `php8.3-sqlite3` e `php8.3-xml` 8.3.6. PDO `sqlite` funciona sem wrapper. O fallback `.php-ext/` foi removido para evitar “Module already loaded”.

## Outras decisões da Fase 0

- Repositório existente `project-raspberry` (não criar diretório paralelo `projeto-golden-raspberry`).
- `DB_DATABASE=:memory:` no `.env` e no `.env.example`.
- Drivers de sessão/cache/fila em `array`/`sync` para PoC sem depender de tabelas de infraestrutura.
- CSV oficial em `storage/app/data/Movielist.csv`.
- Query params desconhecidos no endpoint: **ignorados**.
- `winner` vazio no CSV = não vencedor (compatível com o dataset oficial Outsera).
- Bootstrap via middleware `EnsureAwardDataLoaded` + singleton `AwardDataBootstrapper` (mesmo PDO `:memory:` do request).
- Endpoint único de leitura; métodos não-GET → 405 (rota só `Route::get`).
- `Cache-Control: no-store` via middleware; Symfony pode manter também `private`.
- Cálculo de intervalos em passagem única sobre vitórias ordenadas (ajuste pedido na revisão Outsera; ver `ai-log/006-ajuste-loops-calculo.md`).
