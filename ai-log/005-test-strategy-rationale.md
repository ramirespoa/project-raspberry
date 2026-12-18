# 005 — Racional: somente testes de integração

**Data:** 2026-12-18

## Motivo

O enunciado Outsera exige explicitamente: **“Devem ser implementados somente testes de integração.”**

A especificação do projeto (§11) segue esse requisito à risca. Não serão criados testes unitários nesta entrega.

## Onde unitários fariam sentido (se o requisito fosse diferente)

- `ProducerIntervalCalculator` — lógica pura anos → intervalos.
- Separação/normalização de produtores no reader CSV.
- Deduplicação de associações na mesma linha.

Esses candidatos ficam documentados apenas para entrevista/revisão de código; **não implementados** como unitários.
