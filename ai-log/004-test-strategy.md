# 004 — Estratégia de testes

**Data:** 2026-12-18  
**Status:** concluído (Fase 3)

## Escopo

Somente testes de integração Laravel Feature/HTTP:

- Bootstrap da aplicação.
- SQLite `:memory:` (`phpunit.xml`: `DB_DATABASE=:memory:`).
- Importação do CSV oficial ou fixtures em `storage/app/data/fixtures/`.
- Chamada HTTP ao endpoint (quando aplicável) e asserções de status + JSON.

O CSV oficial `storage/app/data/Movielist.csv` **não** é alterado pelos testes.

## Suites

| Arquivo | Foco |
|---|---|
| `AwardDataBootstrapTest` | Carga oficial, split de produtores, fail-fast |
| `ProducerAwardEndpointTest` | Oráculo oficial + query params ignorados |
| `ProducerIntervalScenariosTest` | Empates, adjacência, ano zero, acentos, ordem |
| `CsvImportEndpointTest` | BOM, linha inválida, controle, nome gigante |
| `ApiSecurityTest` | 405, 404, headers, sem vazamento com debug off |
| `ProducerIntervalLoopReductionTest` | Regressão do oráculo, empates/adjacência e cálculo em um único loop |

## Resultado

`php artisan test` → **31 passed** (inclui a suíte do ajuste de loops).
