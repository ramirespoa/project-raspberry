# 006 — Ajuste: loops no cálculo de intervalos

**Data:** 2026-12-22  
**Origem:** retorno da Outsera (Gabriela Niehues)  
**Observação do revisor:** *"O sistema realiza 6+ loops em código para chegar ao resultado."*

## Problema

O endpoint precisa devolver `min` e `max` dos intervalos entre vitórias consecutivas. A implementação anterior de `ProducerIntervalCalculator::calculate()` fazia o mesmo trabalho em várias passagens sobre os dados:

1. `foreach` nas linhas da consulta — agrupar anos por produtor;
2. `foreach` nos produtores agrupados;
3. `for` interno — pares adjacentes de cada produtor;
4. `array_column` + `min()` — menor intervalo global;
5. `array_column` + `max()` — maior intervalo global;
6. `array_filter` — pares iguais ao mínimo;
7. `array_filter` — pares iguais ao máximo;
8. `usort` em `min` e em `max` — ordenação determinística.

Isso soma **mais de seis loops** só para montar o JSON. Além do custo de revisão (código difícil de seguir), cada passagem extra percorre de novo a lista de intervalos.

Loops de importação do CSV (`fgetcsv`, persistência N:N) permanecem necessários: eles carregam o banco, não calculam o resultado da API.

## Solução

Uma única varredura das vitórias, já ordenadas pelo banco (`producer_id`, `year`, `movie_id`):

- se a linha atual é do mesmo produtor da anterior, o par consecutivo é `previousWin → followingWin`;
- o intervalo `followingWin - previousWin` é comparado na hora com o mínimo e o máximo correntes;
- empates são acumulados no mesmo passo (`min`/`max` são reiniciados quando surge um extremo mais forte);
- no fim, só os arrays pequenos de `min` e `max` são ordenados (`producer`, `previousWin`, `followingWin`), conforme o contrato.

O algoritmo continua genérico: não depende de nomes, anos ou quantidade de linhas do CSV oficial. Regras de domínio inalteradas (somente vencedores, anos adjacentes, intervalo `0` no mesmo ano, todos os empates).

Arquivo alterado: `app/Domain/Awards/Services/ProducerIntervalCalculator.php`.

## Como a correção é comprovada

Testes de integração em `tests/Feature/ProducerIntervalLoopReductionTest.php`:

- o dataset oficial continua devolvendo Joel Silver (mínimo) e Matthew Vaughn (máximo);
- um CSV com empates e três vitórias do mesmo produtor devolve todos os pares esperados;
- o fonte de `calculate()` contém um único `foreach` e não usa `for`, `while`, `array_filter`, `array_column`, `min()` nem `max()`.

A suíte anterior de integração (oráculo oficial, empates, ano zero, separadores, BOM, segurança) permanece como regressão do contrato.
