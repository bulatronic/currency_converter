# Конвертер валют (Currency Converter)

[![PHP](https://img.shields.io/badge/PHP-8.5-777BB4?style=flat&logo=php)](https://www.php.net/)
[![Symfony](https://img.shields.io/badge/Symfony-7.4-000000?style=flat&logo=symfony)](https://symfony.com/)
[![FrankenPHP](https://img.shields.io/badge/FrankenPHP-1-2496ED?style=flat)](https://frankenphp.dev/)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-18-336791?style=flat&logo=postgresql)](https://www.postgresql.org/)
[![Docker](https://img.shields.io/badge/Docker-Ready-2496ED?style=flat&logo=docker)](https://www.docker.com/)

Symfony-приложение для конвертации валют на основе котировок ECB (Европейский центральный банк).

---

## Описание проекта

> **Тестовое задание на позицию Back-end разработчика**

### Вводные данные

- **Источник котировок ECB:**  
  [https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml](https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml)

### Требования к реализации

| № | Задача | Описание |
|---|--------|----------|
| 1 | **Импорт данных** | Команда для импорта котировок из источника ECB (XML) |
| 2 | **API котировок** | API для получения списка импортированных котировок, удаления и редактирования |
| 3 | **API конвертера** | Конвертация валют с поддержкой кросс-курса (если нет прямой пары — конвертация через промежуточную валюту) |
| 4 | **Калькулятор** | Интерфейс: выбор валют **From** / **To**, ввод **Amount** и отображение сконвертированной суммы |

### Форма выполнения

- Репозиторий на GitHub с инструкцией по запуску.

---

## Инструкция по запуску

### Сборка и запуск контейнеров

```bash
docker compose up --build -d
```

Приложение будет доступно по адресу [http://localhost:8000](http://localhost:8000). Контейнер с приложением (FrankenPHP) и контейнер с БД (PostgreSQL) запустятся в фоне.

### Команды из контейнера

Миграции, импорт и прочие консольные команды нужно выполнять **внутри контейнера**. Сначала зайдите в контейнер:

```bash
docker compose exec frankenphp bash
```

Дальше все команды ниже выполняйте уже из этой оболочки (префикс `docker compose exec frankenphp` не нужен).

### Запуск миграций

При первом запуске примените миграции (из контейнера):

```bash
bin/console doctrine:migrations:migrate
```

### Импорт котировок

Команда импорта загружает котировки валют ECB в БД (выполнять из контейнера):

```bash
bin/console app:import-rates
```

**Опции команды:**

| Опция | Описание |
|-------|----------|
| `--date=YYYY-MM-DD` | Импорт за указанную дату (исторические данные) |
| `--dry-run` | Только загрузка и парсинг, без записи в БД |

Примеры (все — из контейнера):

```bash
# Импорт актуальных котировок (на дату публикации ECB)
bin/console app:import-rates

# Импорт за конкретную дату
bin/console app:import-rates --date=2026-02-02

# Проверка без записи в БД
bin/console app:import-rates --dry-run
```

---

## API и документация

### Контроллеры

| Контроллер | Маршруты | Назначение |
|------------|----------|------------|
| **RateController** (`/api/rates`) | GET, GET /{id}, PUT /{id}, DELETE /{id} | CRUD котировок: список с фильтрами `?date=` и `?currency=`, одна запись по id, обновление курса, удаление |
| **ConversionController** (`/api/convert`) | POST | Конвертация валют: тело запроса `from`, `to`, `amount`, опционально `date`; ответ с `result` и `rate` (кросс-курс через EUR) |

Перед использованием API выполните импорт котировок (`bin/console app:import-rates` из контейнера).

### Документация OpenAPI (Nelmio ApiDoc)

В проекте используется **[Nelmio ApiDoc Bundle](https://github.com/nelmio/NelmioApiDocBundle)** для автоматической генерации документации API в формате OpenAPI (Swagger).

- **Swagger UI** — интерактивная документация с возможностью вызывать эндпоинты:  
  [http://localhost:8000/api/doc](http://localhost:8000/api/doc)
- **OpenAPI JSON** — спецификация для генераторов клиентов и инструментов:  
  [http://localhost:8000/api/doc.json](http://localhost:8000/api/doc.json)

Описание эндпоинтов (параметры, тела запросов, ответы, коды ошибок) задаётся атрибутами OpenAPI в контроллерах (`OpenApi\Attributes`), поэтому документация всегда соответствует коду.

---

## Стек

PHP 8.5 · Symfony 7.4 · FrankenPHP (Caddy) · PostgreSQL 18 · Docker / Docker Compose
