# Golden Raspberry Awards API

API REST (Richardson nível 2) para consultar o menor e o maior intervalo entre vitórias consecutivas de produtores do Golden Raspberry Awards (categoria Pior Filme).

Desafio técnico Outsera — PHP 8.3 + Laravel 13 + SQLite em memória.

## Requisitos

- PHP 8.3+
- Extensões: `pdo_sqlite`, `mbstring`, `openssl`, `xml`/`dom`
- Composer 2.x
- Git

### Extensões (Ubuntu)

```bash
sudo apt install -y php8.3-cli php8.3-sqlite3 php8.3-xml php8.3-mbstring php8.3-curl unzip
```

```bash
php -m | grep -i pdo_sqlite
php -r 'print_r(PDO::getAvailableDrivers());'
```

## Instalação

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Confirme no `.env`:

```env
DB_CONNECTION=sqlite
DB_DATABASE=:memory:
SESSION_DRIVER=array
CACHE_STORE=array
QUEUE_CONNECTION=sync
```

CSV oficial:

```text
storage/app/data/Movielist.csv
```

> SQLite `:memory:` vive na conexão PDO do processo. O middleware `EnsureAwardDataLoaded` migra e importa o CSV **na mesma conexão** de cada request HTTP. Não use um comando Artisan separado para “aquecer” o banco.

## Executar

```bash
php artisan serve
```

```http
GET /api/v1/awards/golden-raspberry/worst-picture/producers/intervals
Accept: application/json
```

```bash
curl -s http://127.0.0.1:8000/api/v1/awards/golden-raspberry/worst-picture/producers/intervals
```

### Contrato de resposta

HTTP `200` com JSON:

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

- `min` / `max` são sempre arrays (podem ser vazios).
- Retorna **todos** os empates nos extremos globais.
- Query params desconhecidos são ignorados.
- Métodos diferentes de `GET` → `405`.

## Testes

Somente testes de integração (Feature/HTTP):

```bash
php artisan test
```

## Arquitetura (resumo)

| Camada | Responsabilidade |
|---|---|
| `CsvMovieReader` | Parse/validação do CSV |
| `AwardDataImporter` | Persistência N:N em transação |
| `AwardDataBootstrapper` | Schema + import idempotente no PDO atual |
| `ProducerIntervalCalculator` | Intervalos adjacentes e extremos em uma passagem |
| `ProducerAwardController` | Coordena e devolve JSON |
| Middlewares | Bootstrap dos dados + headers de segurança |

O cálculo de `min`/`max` percorre as vitórias uma única vez (`ProducerIntervalCalculator`). Problema, solução e testes do ajuste: [ai-log/006-ajuste-loops-calculo.md](ai-log/006-ajuste-loops-calculo.md).

Registro de uso de IA: [ai-log/](ai-log/).  
Especificação: [IMPLEMENTATION_SPEC.md](IMPLEMENTATION_SPEC.md).

## Checklist de aceite

- [x] API REST nível 2 com endpoint de intervalos
- [x] SQLite `:memory:` sem SGBD externo
- [x] CSV importado na inicialização do request (middleware)
- [x] Algoritmo genérico (oráculo oficial: Joel Silver / Matthew Vaughn)
- [x] Somente testes de integração (`php artisan test` — 31 passed)
- [x] README com instalar / executar / testar
- [x] `ai-log/` com prompts, decisões e racional de testes
- [x] Headers `X-Content-Type-Options`, `Cache-Control: no-store`, `Referrer-Policy`
- [x] `composer audit` sem vulnerabilidades conhecidas
- [x] Laravel Pint aplicado nos arquivos alterados
