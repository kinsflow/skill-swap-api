# SkillSwap API

A peer-to-peer skill exchange platform API built with Laravel, implementing a time-weighted credit system for skill trading.

## Features

- **User Management**: Registration, authentication (JWT), profile management
- **Skill Catalog**: Categories and skills with providers/seekers
- **Matching System**: Algorithm-based skill matching with weighted scoring
- **Session Management**: Complete session lifecycle (request, confirm, start, complete, cancel)
- **Credit System**: Time-weighted credits with platform fees
- **Escrow**: Transactional credit holds with automatic releases
- **Reviews & Reputation**: Multi-dimensional rating system
- **Disputes**: Conflict resolution workflow

## Tech Stack

- **Framework**: Laravel 11
- **Authentication**: JWT (tymon/jwt-auth)
- **Database**: MySQL/PostgreSQL with UUIDs
- **Architecture**: Clean Architecture with SOLID principles

## Installation

```bash
# Clone the repository
git clone <repository-url>
cd skill-swap-api

# Install dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Generate JWT secret
php artisan jwt:secret

# Run migrations
php artisan migrate

# Start the development server
php artisan serve
```

## Project Structure

```
app/
├── Enums/              # All enum definitions (UserStatus, SessionStatus, etc.)
├── Exceptions/         # Exception handlers
├── Http/
│   ├── Controllers/    # Thin controllers (Api/V1/)
│   ├── Middleware/     # Custom middleware
│   ├── Requests/       # Form request validation
│   └── Resources/      # API resources for JSON responses
├── Models/             # Eloquent models with relationships
├── Providers/          # Service providers
└── Services/           # Business logic services
    ├── CreditEngine.php     # Credit calculations
    ├── EscrowService.php    # Escrow operations
    ├── MatchingService.php  # Match algorithm
    ├── SessionService.php   # Session lifecycle
    ├── ReviewService.php    # Review handling
    └── ReputationService.php # Reputation calculations
```

## API Endpoints

### Authentication
- `POST /api/v1/auth/register` - Register new user
- `POST /api/v1/auth/login` - Login
- `POST /api/v1/auth/refresh` - Refresh token
- `POST /api/v1/auth/logout` - Logout
- `POST /api/v1/auth/forgot-password` - Request password reset
- `POST /api/v1/auth/reset-password` - Reset password
- `POST /api/v1/auth/verify-email` - Verify email

### Users
- `GET /api/v1/users/me` - Get current user
- `PATCH /api/v1/users/me` - Update current user
- `GET /api/v1/users/{username}` - Get public profile

### Skills
- `GET /api/v1/categories` - List categories
- `GET /api/v1/skills` - List skills
- `GET /api/v1/skills/{slug}/providers` - Get skill providers

### Matching
- `POST /api/v1/matches/search` - Find matches
- `POST /api/v1/matches` - Create match request
- `POST /api/v1/matches/{id}/respond` - Respond to match

### Sessions
- `POST /api/v1/sessions` - Create session
- `POST /api/v1/sessions/{id}/confirm` - Confirm session
- `POST /api/v1/sessions/{id}/start` - Start session
- `POST /api/v1/sessions/{id}/complete` - Complete session
- `POST /api/v1/sessions/{id}/cancel` - Cancel session

### Wallet
- `GET /api/v1/wallet` - Get wallet balance
- `GET /api/v1/wallet/transactions` - Get transactions

## Credit System

- 1 credit = 1 hour of instruction
- Time-weighted discounts for longer sessions (5-20%)
- 10% platform fee on teacher earnings
- New user bonus: 2 credits
- Email verification bonus: 0.5 credits

## Escrow Lifecycle

1. **Pending**: Session requested, credits validated
2. **Held**: Session confirmed, credits moved to escrow
3. **Released**: Session completed, credits transferred to teacher
4. **Refunded**: Session cancelled, credits returned to learner

## Architecture Principles

- **Controllers are thin**: Delegate to services
- **Business logic in services**: Single responsibility
- **Credit ledger is immutable**: Transactions are append-only
- **Escrow is transactional**: Atomic operations with database locks

## License

MIT License
