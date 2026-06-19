# ELS PHP SDK

[![GitHub](https://img.shields.io/badge/github-official--inso%2Fels--php-blue)](https://github.com/official-inso/els-php)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)
[![PHP](https://img.shields.io/badge/php-%3E%3D8.1-777bb4)](composer.json)

PHP SDK без зависимостей для **Error Logs Service (ELS)** — управляемого SaaS для централизованного сбора событий (debug → critical) с AI-ассистированной разборкой ошибок. Неблокирующий захват, батчинг в процессе, ретраи с backoff, дисковый спул и готовые интеграции с Monolog / PSR-3 / PSR-15 / Laravel / Symfony. Нужен только ext-curl.

## Что вы получаете

ELS включает встроенную админ-панель. Каждое событие, отправленное этим SDK, попадает туда — с полнотекстовым поиском, фасетной фильтрацией, AI-диагностикой и детектором регрессий по версиям.

| | |
|---|---|
| ![Список логов](https://raw.githubusercontent.com/official-inso/els-go/main/docs/screenshots/01-error-logs-list.png) | ![Детали события](https://raw.githubusercontent.com/official-inso/els-go/main/docs/screenshots/02-event-detail-info.png) |
| Виртуальная таблица с фасетами (приложение, окружение, **версия**, источник, уровень, браузер, IP, категория). Live-режим обновляется каждые 5 с. | Полные метаданные: время, гео, окружение, **версия**, fingerprint, сессия, карточки повторов, корреляция в сессии. |
| ![AI-диагностика](https://raw.githubusercontent.com/official-inso/els-go/main/docs/screenshots/03-error-detail-ai.png) | ![Аналитика](https://raw.githubusercontent.com/official-inso/els-go/main/docs/screenshots/04-analytics-dashboard.png) |
| Разобранный стек + AI-диагностика: что сломалось, где, как починить. | Таймлайн, диаграммы, топ URL/IP, почасовая теплокарта, **виджет регрессий по версии**. |

Ещё нет API-ключа? **[Зарегистрируйтесь на lk.insoweb.ru](https://lk.insoweb.ru)** — меньше минуты.

## Установка

Пока распространяется через GitHub (на Packagist ещё не опубликован) — подключите как Composer VCS-репозиторий:

```bash
composer config repositories.els vcs https://github.com/official-inso/els-php
composer require inso/els:^0.5
```

Без runtime-зависимостей кроме `ext-curl`, `ext-json` и интерфейса `psr/log`. PHP 8.1+.

## Быстрый старт

```php
use Inso\Els\Client;

$els = new Client([
    'apiKey'        => getenv('ELS_API_KEY'),
    'appSlug'       => 'my-service',
    'deploymentEnv' => 'PRODUCTION',
    'appVersion'    => getenv('BUILD_VERSION') ?: null,
]);

try {
    riskyOperation();
} catch (\Throwable $e) {
    $els->captureException($e, ['meta' => ['orderId' => 'ORD-1024']]);
}

$els->info('worker started', ['meta' => ['pid' => getmypid()]]);
// Буфер сбрасывается автоматически при завершении; для принудительного — $els->flush().
```

## Ключевые принципы

- **Неблокирующий по умолчанию.** `captureException()`, `captureMessage()` и шорткаты уровней
  обогащают событие, кладут в буфер и возвращают управление. Не блокируют и не бросают исключений.
- **Батчинг и flush.** Отправка батчами при заполнении буфера, по `flush()`/`close()` или
  автоматически при завершении запроса. С `useFastcgiFinish` ответ клиенту отдаётся раньше отправки логов.
- **Гарантированная доставка.** `sendSync()` ждёт подтверждения сервера — для критичных событий.
- **Дисковый спул.** Если сервер недоступен, батч пишется в JSONL-спул и переотправляется при
  следующем flush — переживает рестарты и кратковременные сбои.
- **Ретраи и rate-limit.** Экспоненциальный backoff, уважение заголовка `Retry-After` на 429.
- **Обогащение.** Время, уровень, источник, appSlug, serviceName, окружение, версия и
  per-process sessionId проставляются автоматически.
- **Scope и дочерние логгеры.** `setUser()`, `setTag()`, `setExtra()` применяются ко всем событиям;
  `child(['requestId' => $id])` — логгер с унаследованным контекстом запроса.
- **Сэмплинг и фильтрация.** `sampleRate` оставляет долю событий (critical не отбрасывается);
  `minLevel` отсекает всё ниже порога.
- **Автозахват.** `registerHandlers: true` ловит непойманные исключения, ошибки и fatal.

## Конфигурация

| Опция | Тип | По умолчанию | Описание |
|-------|-----|--------------|----------|
| `apiKey` | string | — | **Обязательно.** Ключ проекта (`els_…`). |
| `appSlug` | string | — | **Обязательно.** Идентификатор приложения. |
| `endpoint` | string | `https://api.insoweb.ru/els` | Базовый URL ELS. |
| `deploymentEnv` | string | `DEV` | `DEV` / `STAGING` / `PRODUCTION` (алиас: `environment`). |
| `serviceName` | string | — | Имя микросервиса. |
| `appVersion` | string | — | Любой формат: semver / CalVer / git SHA (алиас: `release`). |
| `authHeader` | `bearer`\|`x-api-key` | `bearer` | Способ аутентификации. |
| `timeout` | float | `10.0` | Таймаут HTTP, сек. |
| `maxRetries` | int | `3` | Попытки ретрая на 429 / 5xx / сетевые ошибки. |
| `retryBaseDelay` | float | `1.0` | База экспоненциального backoff, сек. |
| `batchSize` | int | `50` | Flush при достижении такого числа событий. |
| `queueCapacity` | int | `10000` | Макс. буфер (старые отбрасываются сверх лимита). |
| `flushOnShutdown` | bool | `true` | Сброс остатка при завершении запроса. |
| `useFastcgiFinish` | bool | `false` | Отдать ответ до отправки логов (FastCGI). |
| `gzip` | bool | `true` | Принимать gzip/deflate-ответы. |
| `spoolDir` | string | системный temp | Каталог дискового спула. |
| `maxSpoolBytes` | int | `104857600` | Лимит спула (100 МБ); `0` отключает спул. |
| `sampleRate` | float | `1.0` | Доля сохраняемых событий (critical всегда). |
| `minLevel` | `Level`\|string | — | Отсекать события ниже уровня. |
| `defaultLevel` | `Level`\|string | `error` | Уровень по умолчанию. |
| `defaultSource` | `Source`\|string | `server` | Источник по умолчанию. |
| `registerHandlers` | bool | `false` | Ловить непойманные исключения / ошибки / fatal. |
| `debug` | bool | `false` | Диагностика SDK в STDERR. |
| `defaultTags` | array | `[]` | Теги для всех событий. |
| `defaultMeta` | array | `[]` | Meta для всех событий. |
| `beforeSend` | callable | — | `fn(ErrorEntry): ?ErrorEntry` — изменить или отбросить (null). |
| `onError` | callable | — | `fn(Throwable): void` — колбэк внутренних ошибок SDK. |

## Интеграции с фреймворками

**Monolog** (v3):

```php
use Inso\Els\Integration\MonologHandler;
use Monolog\Level;

$log->pushHandler(new MonologHandler($els, Level::Warning));
$log->error('checkout failed', ['exception' => $e]); // со стеком
```

**PSR-3**:

```php
$logger = new Inso\Els\Integration\Psr3Logger($els);
$logger->warning('user {id} blocked', ['id' => 42]);
```

**PSR-15** (Slim, Mezzio, Laminas, …):

```php
$app->add(new Inso\Els\Integration\Psr15Middleware($els, logRequests: true));
```

**Laravel** — зарегистрируйте `Inso\Els\Integration\LaravelServiceProvider` и пробросьте
исключения из обработчика (`app('els')->captureException($e)`). См. [`examples/laravel.php`](examples/ru/laravel.php).

**Symfony** — пометьте `Inso\Els\Integration\SymfonyExceptionListener` тегом `kernel.event_subscriber`.
См. [`examples/symfony.php`](examples/ru/symfony.php).

## Миграция

Уже используете Monolog или Sentry? Сохраните вызовы и добавьте ELS как ещё один приёмник:

- **С Monolog**: добавьте `MonologHandler` в стек — без изменений в коде вызовов.
- **С Sentry**: замените `\Sentry\captureException($e)` на `$els->captureException($e)`;
  scope (`setUser`/`setTag`) и хук `beforeSend` переносятся напрямую.

## Версионирование

`appVersion` принимает любую строку — semver (`1.4.2`), CalVer (`2026.06.0`), git SHA
(`a1b2c3d`) или дату сборки. ELS определит формат и построит виджет регрессий по версии.

## Примеры

Запускаемые скрипты в [`examples/ru/`](examples/ru): quickstart, levels, send_sync, user_context,
request_context, monolog_handler, psr15_middleware, laravel, symfony, filtering_sampling,
before_send_redaction, graceful_shutdown, health_and_stats.

## Почему ELS

ELS — это сфокусированный SaaS для логирования, а не полный observability-комбайн. Оптимизирован
на скорость захвата, AI-разборку и низкую стоимость интеграции.

- **Ноль runtime-зависимостей.** Только ext-curl — без Guzzle и тяжёлого HTTP-стека.
- **Неблокирующий.** Вызовы захвата кладут в буфер и сразу возвращаются, не бросая исключений.
- **AI-диагностика** на каждый стек-трейс из коробки.
- **Интеграция за 5 минут.** `composer require` + один конструктор.

## Другие SDK ELS

Один формат, одна панель — выбирайте по стеку.

**PHP** (этот репозиторий)
- [`inso/els`](https://github.com/official-inso/els-php) — этот SDK

**Семейство Node.js**
- [`@inso_web/els-client`](https://github.com/official-inso/els-client), [`els-express`](https://github.com/official-inso/els-express), [`els-next`](https://github.com/official-inso/els-next), [`els-nest`](https://github.com/official-inso/els-nest), [`els-react`](https://github.com/official-inso/els-react), [`els-vue`](https://github.com/official-inso/els-vue)

**Другие стеки**
- [`inso-els`](https://github.com/official-inso/els-python) — Python
- [`els-go`](https://github.com/official-inso/els-go) — Go (`slog` + HTTP middleware)
- [`els-c`](https://github.com/official-inso/els-c) — C (libcurl)
- [`Inso.Els`](https://github.com/official-inso/els-csharp) — .NET
- [`io.github.official-inso:els-core`](https://github.com/official-inso/els-java) — Java + Spring Boot

## Тарифы

Бесплатный тариф — **хранение логов 24 часа**. Полная матрица тарифов — на **[lk.insoweb.ru](https://lk.insoweb.ru)**.

## Лицензия

MIT © Inso Systems
