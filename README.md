## Requirements

- Docker and Docker Compose

## Installation

1. Extract the project files to your desired location

2. Copy environment file:
```bash
cp .env.example .env
```

3. Update the `.env` file with your configuration:
```env
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=wallet_db
DB_USERNAME=wallet_user
DB_PASSWORD=dbpassword

REDIS_HOST=redis
REDIS_PORT=6379
```

4. Start the Docker containers:
```bash
docker-compose up -d
```

5. Install dependencies:
```bash
docker-compose exec app composer install
```

6. Generate application key:
```bash
docker-compose exec app php artisan key:generate
```

7. Run migrations:
```bash
docker-compose exec app php artisan migrate
```

8. (Optional) Seed the database:
```bash
docker-compose exec app php artisan db:seed
```

The API will be available at `http://localhost:8080`

## API Documentation

### Base URL
```
http://localhost:8080/api/v1
```

### Postman Collection

A complete Postman collection is included in the project: `Digital_Wallet_API.postman_collection.json`

To use it:
1. Open Postman
2. Click "Import" button
3. Select the `Digital_Wallet_API.postman_collection.json` file
4. The collection will be imported with all endpoints organized in folders
5. The `base_url` variable is pre-configured to `http://localhost:8080/api/v1`
6. After login/register, the `auth_token` will be automatically saved and used for authenticated requests

### Authentication

All protected endpoints require authentication using Bearer tokens.

#### Register
```http
POST /api/v1/auth/register
Content-Type: application/json

{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123"
}
```

#### Login
```http
POST /api/v1/auth/login
Content-Type: application/json

{
    "email": "john@example.com",
    "password": "password123"
}
```

#### Get Current User
```http
GET /api/v1/auth/me
Authorization: Bearer {token}
```

#### Logout
```http
POST /api/v1/auth/logout
Authorization: Bearer {token}
```

### Wallet Endpoints

#### List Wallets
```http
GET /api/v1/wallets
Authorization: Bearer {token}
```

#### Create Wallet
```http
POST /api/v1/wallets
Authorization: Bearer {token}
Content-Type: application/json

{
    "currency": "TRY"
}
```

#### Get Wallet Balance
```http
GET /api/v1/wallets/{wallet_id}/balance
Authorization: Bearer {token}
```

#### Get Wallet Transactions
```http
GET /api/v1/wallets/{wallet_id}/transactions
Authorization: Bearer {token}
```

### Transaction Endpoints

#### Deposit
```http
POST /api/v1/transactions/deposit
Authorization: Bearer {token}
Content-Type: application/json

{
    "wallet_id": "uuid",
    "amount": 500.00,
    "currency": "TRY"
}
```

#### Withdraw
```http
POST /api/v1/transactions/withdraw
Authorization: Bearer {token}
Content-Type: application/json

{
    "wallet_id": "uuid",
    "amount": 200.00,
    "currency": "TRY"
}
```

#### Transfer
```http
POST /api/v1/transactions/transfer
Authorization: Bearer {token}
Content-Type: application/json

{
    "from_wallet_id": "uuid",
    "to_wallet_id": "uuid",
    "amount": 100.00
}
```

#### Refund Transaction
```http
POST /api/v1/transactions/{transaction_id}/refund
Authorization: Bearer {token}
```

#### Get Transaction Details
```http
GET /api/v1/transactions/{transaction_id}
Authorization: Bearer {token}
```

### Admin Endpoints

#### List All Transactions
```http
GET /api/v1/admin/transactions
Authorization: Bearer {token}
```

#### Get Pending Review Transactions
```http
GET /api/v1/admin/transactions/pending-review
Authorization: Bearer {token}
```

#### Approve Transaction
```http
POST /api/v1/admin/transactions/{transaction_id}/approve
Authorization: Bearer {token}
```

#### Reject Transaction
```http
POST /api/v1/admin/transactions/{transaction_id}/reject
Authorization: Bearer {token}
Content-Type: application/json

{
    "reason": "Suspicious activity detected"
}
```

#### Get Statistics
```http
GET /api/v1/admin/statistics
Authorization: Bearer {token}
```

## Rate Limiting

- **API Endpoints**: 60 requests per minute per user
- **Transfer Endpoints**: 10 requests per minute per user
- **Auth Endpoints**: 5 requests per minute per IP

## Fraud Detection

The system includes multiple fraud detection rules:

- **Rapid Transfers**: Detects multiple transfers in a short time period
- **Daily Limit Warning**: Monitors daily transaction limits
- **Night Transactions**: Flags transactions during unusual hours
- **New Account Large Transactions**: Detects large transactions from new accounts
- **Same IP Different Account**: Identifies transactions from same IP across different accounts

Fraud alerts are automatically generated and can be reviewed by administrators.

## Database Structure

### Main Tables

- `users` - User accounts with role-based access
- `wallets` - User wallets with multi-currency support
- `transactions` - All transaction records
- `transfers` - Transfer transactions between wallets
- `fraud_alerts` - Fraud detection alerts
- `wallet_blocks` - Wallet blocking audit trail

## Testing

Run the test suite:

```bash
docker-compose exec app php artisan test
```
