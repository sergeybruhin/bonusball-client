# bonusball-client

Framework-agnostic PHP HTTP client for the [BonusBall API](https://bonusball.ru) — a loyalty bonus-points platform. Manage clients and their bonus balances from any PHP application.

## Requirements

- PHP 8.4+
- [guzzlehttp/guzzle](https://github.com/guzzle/guzzle) ^7.0

## Installation

```bash
composer require sergeybruhin/bonusball-client
```

## Quick Start

```php
use BonusBall\Client\BonusBallClient;
use BonusBall\Client\Dto\Input\CreateClientInput;
use BonusBall\Client\Dto\Input\CreateTransactionInput;
use BonusBall\Client\Enums\TransactionType;

$client = BonusBallClient::create(
    baseUrl: 'https://bonusball.ru',
    token: 'your-project-token',
);

// Create a client
$member = $client->clients()->create(
    new CreateClientInput(name: 'Ivan Petrov', email: 'ivan@example.com', phone: '+79001234567'),
);

// Add bonus points
$tx = $client->transactions()->create(
    $member->uuid,
    new CreateTransactionInput(type: TransactionType::Add, amount: 500, reasonUuid: 'reason-uuid'),
);

echo $tx->balanceAfter; // 500
```

## Authentication

Project tokens are issued by a platform admin via `POST /api/v1/admin/projects/{uuid}/tokens`. Pass the plaintext token to `BonusBallClient::create()` — it is sent as a `Authorization: Bearer` header on every request.

## API

### Creating the client

```php
$client = BonusBallClient::create(
    baseUrl: 'https://bonusball.ru', // base URL of the BonusBall API
    token: 'your-project-token',     // project API token
    timeout: 10,                     // HTTP timeout in seconds (default: 10)
);
```

---

### Clients

```php
$clients = $client->clients();
```

#### `create(CreateClientInput): ClientDto`

Register a new client in the bonus programme.

```php
$member = $client->clients()->create(new CreateClientInput(
    name: 'Ivan Petrov',          // required
    externalId: 'crm-user-42',   // optional — your system's ID for this person
    email: 'ivan@example.com',   // optional
    phone: '+79001234567',        // optional
));

echo $member->uuid;    // BonusBall UUID — store this for future calls
echo $member->balance; // 0
```

#### `find(string $uuid): ClientDto`

Look up an existing client by their BonusBall UUID.

```php
$member = $client->clients()->find('019602a0-0000-7000-8000-000000000001');

echo $member->name;
echo $member->balance; // current bonus balance
```

**`ClientDto` properties:**

| Property | Type | Description |
|---|---|---|
| `uuid` | `string` | BonusBall UUID |
| `name` | `string` | Full name |
| `externalId` | `?string` | Your system's ID |
| `email` | `?string` | Email address |
| `phone` | `?string` | Phone number |
| `balance` | `int` | Current bonus balance |

---

### Transactions

```php
$transactions = $client->transactions();
```

#### `create(string $clientUuid, CreateTransactionInput): TransactionDto`

Record a bonus transaction for a client. Always go through this method — never write balance directly.

```php
use BonusBall\Client\Enums\TransactionType;

// Add bonuses (e.g. after a purchase)
$tx = $client->transactions()->create($clientUuid, new CreateTransactionInput(
    type: TransactionType::Add,
    amount: 200,
    reasonUuid: 'reason-uuid',
    notes: 'Purchase #1234',   // optional
));

// Redeem bonuses
$tx = $client->transactions()->create($clientUuid, new CreateTransactionInput(
    type: TransactionType::Reduce,
    amount: 100,
    reasonUuid: 'reason-uuid',
));

// Correct balance (positive or negative delta)
$tx = $client->transactions()->create($clientUuid, new CreateTransactionInput(
    type: TransactionType::Correct,
    amount: -50,
    reasonUuid: 'reason-uuid',
));
```

**`TransactionType` values:**

| Case | Value | Description |
|---|---|---|
| `TransactionType::Add` | `add` | Add bonus points |
| `TransactionType::Reduce` | `reduce` | Redeem / deduct points (amount must not exceed balance) |
| `TransactionType::Correct` | `correct` | Adjust balance by a signed delta |

#### `listByClient(string $clientUuid, int $page = 1): PaginatedResult<TransactionDto>`

Paginated transaction history for a specific client.

```php
$page = $client->transactions()->listByClient($clientUuid, page: 1);

foreach ($page->items as $tx) {
    echo "{$tx->type->value}: {$tx->amount} → balance {$tx->balanceAfter}";
}

echo $page->total;       // total number of transactions
echo $page->lastPage;    // last page number
```

#### `list(int $page = 1): PaginatedResult<TransactionDto>`

Paginated list of all transactions for the authenticated project.

```php
$page = $client->transactions()->list(page: 2);
```

**`TransactionDto` properties:**

| Property | Type | Description |
|---|---|---|
| `uuid` | `string` | Transaction UUID |
| `type` | `TransactionType` | `Add`, `Reduce`, or `Correct` |
| `amount` | `int` | Signed amount (negative for Reduce/Correct-down) |
| `balanceBefore` | `int` | Client balance before this transaction |
| `balanceAfter` | `int` | Client balance after this transaction |
| `notes` | `?string` | Optional description |
| `reason` | `?ReasonDto` | Reason details |
| `clientUuid` | `?string` | Client UUID |
| `projectUuid` | `?string` | Project UUID |
| `createdAt` | `\DateTimeImmutable` | When the transaction was recorded |

**`PaginatedResult` properties:**

| Property | Type |
|---|---|
| `items` | `TransactionDto[]` |
| `currentPage` | `int` |
| `lastPage` | `int` |
| `perPage` | `int` |
| `total` | `int` |

---

### Reasons

Transaction reasons are lookup values managed by the platform admin. A reason's `applicable_type` controls which transaction types can use it.

```php
$reasons = $client->reasons();
```

#### `list(): ReasonDto[]`

Returns all active transaction reasons.

```php
$reasons = $client->reasons()->list();

foreach ($reasons as $reason) {
    echo "{$reason->name} ({$reason->applicableType->value})";
}
```

**`ReasonDto` properties:**

| Property | Type | Description |
|---|---|---|
| `uuid` | `string` | Reason UUID — pass this as `reasonUuid` when creating transactions |
| `name` | `string` | Human-readable name |
| `slug` | `string` | URL-friendly identifier |
| `applicableType` | `ApplicableType` | Which transaction types may use this reason |
| `isActive` | `bool` | Only active reasons are returned by this endpoint |

**`ApplicableType` values:**

| Case | Value | Use with |
|---|---|---|
| `ApplicableType::Add` | `add` | `TransactionType::Add` only |
| `ApplicableType::Reduce` | `reduce` | `TransactionType::Reduce` only |
| `ApplicableType::Both` | `both` | Any transaction type |

---

## Exception Handling

All methods throw exceptions on HTTP errors. Catch the base `BonusBallException` to handle any error, or catch specific subclasses for fine-grained control.

```php
use BonusBall\Client\Exceptions\AuthenticationException;
use BonusBall\Client\Exceptions\BonusBallException;
use BonusBall\Client\Exceptions\NotFoundException;
use BonusBall\Client\Exceptions\UnprocessableException;

try {
    $tx = $client->transactions()->create($clientUuid, $input);
} catch (AuthenticationException $e) {
    // 401 — token is invalid or missing
} catch (NotFoundException $e) {
    // 404 — client UUID or reason UUID does not exist
} catch (UnprocessableException $e) {
    // 422 — validation failed (e.g. insufficient balance)
    foreach ($e->errors() as $field => $messages) {
        echo "{$field}: " . implode(', ', $messages);
    }
} catch (BonusBallException $e) {
    // any other API error
    echo $e->statusCode;
    echo $e->getMessage();
}
```

| Exception | HTTP status | When |
|---|---|---|
| `AuthenticationException` | 401 | Token is invalid or not provided |
| `NotFoundException` | 404 | Resource (client, reason) does not exist |
| `UnprocessableException` | 422 | Validation failed — exposes `errors(): array` |
| `BonusBallException` | any | Base class for all client exceptions |

---

## Testing

Use Guzzle's `MockHandler` to stub HTTP responses without making real requests.

```php
use BonusBall\Client\BonusBallClient;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

$mock = new MockHandler([
    new Response(200, [], json_encode([
        'data' => [
            'uuid'        => '019602a0-0000-7000-8000-000000000001',
            'name'        => 'Ivan Petrov',
            'external_id' => null,
            'email'       => 'ivan@example.com',
            'phone'       => '+79001234567',
            'balance'     => 500,
        ],
    ])),
]);

$http = new Client(['handler' => HandlerStack::create($mock)]);
$client = new BonusBallClient($http);

$member = $client->clients()->find('019602a0-0000-7000-8000-000000000001');
// $member->balance === 500
```

### Running the package tests

```bash
composer install
./vendor/bin/phpunit
```

---

## License

MIT
