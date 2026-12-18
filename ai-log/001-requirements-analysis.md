# 001 — Análise de requisitos

**Data:** 2026-12-18  
**Ferramenta:** Cursor (Composer / Agent)

## Fonte

- PDF de avaliação Outsera (Back-End).
- Documento-base `IMPLEMENTATION_SPEC.md` / `Especificação de implementação.md` (v3.0).

## Requisitos funcionais

1. Ler CSV de indicados/vencedores (Pior Filme) e carregar em SGBD embarcado em memória na inicialização.
2. Expor API REST (Richardson nível 2) com produtores de maior e menor intervalo entre vitórias consecutivas.
3. Formato JSON com arrays `min` e `max`, campos `producer`, `interval`, `previousWin`, `followingWin`.
4. Algoritmo genérico — a avaliação usará outros datasets.

## Requisitos não funcionais

- Somente testes de integração.
- SQLite em memória (sem instalação externa de SGBD).
- README com instruções de instalação, execução e testes.
- Repositório Git público.
- Registro transparente de uso de IA neste diretório `ai-log/`.

## Observações do dataset oficial

- 206 linhas de dados + cabeçalho = 207 linhas.
- Delimitador `;`; 42 vitórias `winner=yes`.
- Ano 2007 sem linha marcada como vencedora no CSV fornecido; 1986, 1990 e 2015 com dois vencedores.
- Oráculo de referência: Joel Silver (min, 1, 1990→1991); Matthew Vaughn (max, se 13, 2002→2015).
