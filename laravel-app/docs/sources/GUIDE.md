# Payment Gateway — Руководство разработчика

## Твои вопросы: прямые ответы

### 1. User entity — оставлять или нет?

**Да, оставляй. Но разделяй на два типа:**

| Модель | Кто | Guard | Используется для |
|--------|-----|-------|-----------------|
| `Merchant` | Бизнес-клиент API | `merchant` | API запросы через Bearer token |
| `User` | Ты / твоя команда | `web` / `api` | Admin панель (Filament или ручная) |

Это не дублирование — это разные сущности с разными правами и жизненным циклом.

---

### 2. Sanctum для Merchant: как устроено

```php
// config/auth.php — добавляешь guard
'guards' => [
    'web' => ['driver' => 'session', 'provider' => 'users'],
    'merchant' => ['driver' => 'sanctum', 'provider' => 'merchants'],
],

'providers' => [
    'users'     => ['driver' => 'eloquent', 'model' => \App\Modules\Users\Domain\Models\User::class],
    'merchants' => ['driver' => 'eloquent', 'model' => App\Domain\Merchant\Models\Merchant::class],
],
```

```php
// Выдача токена при регистрации/логине:
$token = $merchant->createToken('api-key', [
    'merchant:invoices:create',
    'merchant:invoices:read',
    'merchant:profile:read',
]);

// Возвращаешь мерчанту: $token->plainTextToken
// Формат: {id}|{random_string} — в заголовке: Authorization: Bearer {token}
```

```php
// В Route:
Route::middleware(['auth:merchant'])->group(function () {
    Route::post('/invoices', CreateInvoiceController::class);
});

// В контроллере:
$merchant = $request->user(); // Merchant instance, не User!
abort_unless($request->user()->tokenCan('merchant:invoices:create'), 403);
```

```php
// Ротация ключа:
public function rotate(Request $request): JsonResponse
{
    $merchant = $request->user();
    $merchant->tokens()->delete();  // Удаляем все токены
    
    $newToken = $merchant->createToken('api-key', ['merchant:*']);
    
    return response()->json([
        'token' => $newToken->plainTextToken,
        'message' => 'Previous tokens revoked',
    ]);
}
```

---

### 3. DDD структура для Laravel

```
app/
├── Domain/
│   ├── Merchant/
│   │   ├── Models/
│   │   │   ├── Merchant.php
│   │   │   └── MerchantStatus.php      # PHP 8.1 enum
│   │   ├── Services/
│   │   │   └── MerchantService.php
│   │   └── Events/
│   │       └── MerchantRegistered.php
│   │
│   ├── Invoice/
│   │   ├── Models/
│   │   │   ├── Invoice.php
│   │   │   └── InvoiceStatus.php       # enum: pending|confirming|confirmed|settled|expired|failed
│   │   ├── Services/
│   │   │   ├── InvoiceService.php      # создание + конвертация
│   │   │   └── InvoiceStatusService.php
│   │   ├── Events/
│   │   │   └── InvoiceStatusChanged.php
│   │   └── Exceptions/
│   │       ├── InvoiceExpiredException.php
│   │       └── InvoiceAlreadyPaidException.php
│   │
│   └── Payment/
│       ├── Models/
│       │   └── Payment.php
│       └── Services/
│           └── BlockchainMonitorService.php
│
├── Application/
│   ├── Commands/
│   │   └── CreateInvoice/
│   │       ├── CreateInvoiceCommand.php  # DTO с данными
│   │       └── CreateInvoiceHandler.php  # бизнес-логика
│   └── Queries/
│       └── GetInvoices/
│           └── GetInvoicesQuery.php
│
├── Infrastructure/
│   ├── Repositories/
│   │   └── EloquentInvoiceRepository.php
│   └── External/
│       ├── GoRatesClient.php           # HTTP клиент к Go сервису
│       └── EtherscanClient.php         # Мониторинг ETH транзакций
│
└── Http/
    ├── Controllers/
    │   └── Api/
    │       ├── Auth/
    │       │   ├── RegisterController.php
    │       │   └── LoginController.php
    │       └── Invoice/
    │           ├── CreateInvoiceController.php
    │           └── ListInvoicesController.php
    └── Middleware/
        └── EnsureMerchantActive.php
```

---

### 4. Sanctum scopes (abilities) для этого проекта

```php
// Полный список:
const ABILITIES = [
    'merchant:invoices:create',
    'merchant:invoices:read',
    'merchant:profile:read',
    'merchant:profile:update',
    'merchant:keys:rotate',
];

// При регистрации даёшь все скоупы
// Для ограниченных интеграций — только нужные
```

---

## Plan на 22 дня

### Неделя 1 (дни 1-7): Фундамент

**День 1-2: Setup**
- `laravel new payment-gateway`
- Установить Sanctum: `composer require laravel/sanctum`
- Опубликовать конфиг: `php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"`
- Запустить миграции из этого проекта
- Настроить `config/auth.php` (добавить guard `merchant`)
- Создать `.env` с адресами кошельков:
  ```
  WALLET_BTC=bc1q...
  WALLET_ETH=0x...
  WALLET_USDT=T...
  GO_RATES_URL=http://localhost:8080
  ETHERSCAN_API_KEY=...
  ```

**День 3-4: Merchant Auth**
- `Merchant.php` модель (уже создана в этом проекте)
- `MerchantStatus.php` enum
- `RegisterController` — регистрация + выдача токена
- `LoginController` — логин + выдача токена  
- `ProfileController` — ротация ключа
- Feature тесты: register, login, rotate

**День 5-7: Invoice создание**
- `Invoice.php` модель, `InvoiceStatus.php` enum
- `GoRatesClient.php` — HTTP запрос к Go сервису за курсами
- `CreateInvoiceHandler.php` — конвертация USD → crypto, фиксация курса
- `CreateInvoiceController.php`
- Тест: создание инвойса с фиксацией курса
- QR-код: пакет `endroid/qr-code`

### Неделя 2 (дни 8-14): Blockchain + Jobs

**День 8-9: Queue + Etherscan**
- Настроить Redis queue driver
- `EtherscanClient.php` — запрос к API Etherscan
- `CheckInvoicePaymentJob.php` — Queue Job каждые 30 сек
- Логика: находим входящую транзакцию → обновляем статус

**День 10-11: Статусная машина**
- `InvoiceStatusService.php` — переходы: pending → confirming → confirmed → settled
- `InvoiceExpireJob.php` — проверка TTL 30 мин
- `InvoiceStatusChanged.php` event
- `SendMerchantNotification.php` listener

**День 12-14: Notifications**
- `InvoiceConfirmedNotification.php` — extends Notification, via mail
- Шаблон письма: сумма, валюта, tx_hash, ссылка
- Тесты для job: mock Etherscan API, проверка переходов статуса

### Неделя 3 (дни 15-19): API + History

**День 15-16: История инвойсов**
- `ListInvoicesController` с фильтрами: status, currency, date_from, date_to
- Пагинация 20/страница
- `InvoiceResource.php` — JSON трансформация
- CSV экспорт: `league/csv` или встроенный Response::streamDownload

**День 17-18: Rate Limiting**
- `ThrottleRequests` middleware для 60 req/min на API ключ
- Или кастомный middleware через Redis: `RateLimitByApiKey`
- `config/rate-limiting.php`

**День 19: Unit тесты**
- Тест конвертации суммы (изолированный, без HTTP)
- Feature тест создания инвойса (с mock Go сервиса)
- Тест ротации ключа

### Дни 20-22: Полировка и документация

**День 20:** Обработка edge cases
- Что если Go сервис недоступен? → 503 с понятной ошибкой
- Что если инвойс уже оплачен? → 409 Conflict
- Что если валюта неверная? → 422 Validation

**День 21:** README + Postman коллекция  
**День 22:** Буфер / исправление найденных проблем

---

## Ключевые технические решения

### Почему UUID как primary key у Merchant/Invoice?
- Безопасность: мерчант не может угадать чужой ID по инкременту
- Можно генерировать на клиенте перед вставкой
- `$table->uuid('id')->primary()` + трейт `HasUuids` в модели

### Как хранить курс
```php
// В InvoiceService при создании:
$rates = $this->goRatesClient->getRates();  // ['BTC' => 65000.0, ...]
$rate = $rates[$currency];
$amountCrypto = $amountUsd / $rate;

// Сохраняем rate_at_creation — курс ЗАФИКСИРОВАН навсегда
// Это защищает мерчанта от волатильности за время TTL
```

### Как устроен EtherscanClient
```php
// Проверяем входящие транзакции на адрес кошелька:
// GET https://api.etherscan.io/api
//   ?module=account&action=txlist
//   &address={wallet_address}
//   &startblock={last_checked_block}
//   &sort=asc
//   &apikey={ETHERSCAN_API_KEY}
```

### Confirmations — минимум для учебного проекта
```php
const CONFIRMATIONS_REQUIRED = [
    'ETH'  => 12,
    'USDT' => 19,  // TRC-20 через Tron, но для упрощения через Etherscan ERC-20
    'BTC'  => 1,   // Для учебного проекта, в проде — 3+
];
```

---

## Первые команды для старта

```bash
# 1. Новый проект
composer create-project laravel/laravel payment-gateway
cd payment-gateway

# 2. Sanctum
composer require laravel/sanctum
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"

# 3. Доп. пакеты
composer require endroid/qr-code league/csv

# 4. Скопировать файлы миграций из этого проекта в database/migrations/

# 5. Запустить миграции
php artisan migrate

# 6. Создать структуру DDD
mkdir -p app/Domain/Merchant/Models
mkdir -p app/Domain/Merchant/Services
mkdir -p app/Domain/Invoice/Models
mkdir -p app/Domain/Invoice/Services
mkdir -p app/Domain/Invoice/Events
mkdir -p app/Domain/Payment/Models
mkdir -p app/Application/Commands/CreateInvoice
mkdir -p app/Infrastructure/External
```
