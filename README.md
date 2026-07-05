# Monica CRM — Backend Intern Assignment

## Favorite & Notes Feature Implementation

This repository contains the implementation of a **Favorite & Notes** feature for the Monica CRM project, extending the existing Contact module with new API endpoints and database fields.

## Project Overview

Monica is an open-source personal CRM built with Laravel. This assignment adds:

- **Favorite contacts** — Mark/unmark contacts as favorites
- **Personal notes** — Add/update personal notes for contacts
- **Contact search & filtering** — Filter by favorite status and search by name
- **Statistics API** — Get summary statistics for contacts

## Tech Stack

- **Framework:** Laravel 11
- **Database:** MySQL/MariaDB (SQLite for local dev)
- **Auth:** Laravel Sanctum (API tokens)
- **PHP:** 8.3+

## Setup Instructions

### Prerequisites

- PHP 8.3+
- Composer
- Node.js & NPM
- MySQL/MariaDB or SQLite

### Installation

```bash
# Clone the repository
git clone <your-repo-url> monica-intern
cd monica-intern

# Checkout the assignment branch
git checkout envobyte-intern-assignment

# Install PHP dependencies
composer install

# Install Node dependencies
npm install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Configure database in .env
# For SQLite:
# DB_CONNECTION=sqlite
# DB_DATABASE=/path/to/database.sqlite

# Run migrations
php artisan migrate

# Seed the database
php artisan db:seed

# Start the development server
php artisan serve
```

## Implementation Approach

### Database Changes

Added two new columns to the `contacts` table via migration:

- `is_favorite` (boolean, default: false) — Global favorite status for the contact
- `personal_note` (nullable text) — Personal note for the contact

**Migration file:** `database/migrations/2026_07_05_000000_add_favorite_and_note_to_contacts.php`

### API Endpoints

All endpoints require authentication via Sanctum API tokens.

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/contacts` | List all contacts (supports `?favorite=1` and `?search=term`) |
| `GET` | `/api/contacts/favorites` | List favorite contacts |
| `GET` | `/api/contacts/stats` | Get contact statistics |
| `GET` | `/api/contacts/{id}` | Get a single contact |
| `POST` | `/api/contacts/{id}/favorite` | Mark contact as favorite |
| `DELETE` | `/api/contacts/{id}/favorite` | Remove favorite status |
| `PATCH` | `/api/contacts/{id}/favorite` | Toggle favorite status |
| `PUT` | `/api/contacts/{id}/note` | Update personal note |

### Files Created/Modified

| File | Description |
|------|-------------|
| `database/migrations/2026_07_05_000000_add_favorite_and_note_to_contacts.php` | Migration for new fields |
| `app/Models/Contact.php` | Added `is_favorite` and `personal_note` to fillable and casts |
| `app/Domains/Vault/ManageContact/Api/Controllers/ContactApiController.php` | New API controller |
| `app/Http/Resources/ContactResource.php` | New API resource for contacts |
| `routes/api.php` | Added contact API routes |
| `tests/Unit/Domains/Vault/ManageContact/Api/Controllers/ContactApiControllerTest.php` | Feature tests |

### Search & Filtering

The `GET /api/contacts` endpoint supports:

- `?favorite=1` — Filter only favorited contacts
- `?search=john` — Search by first or last name (LIKE query)
- `?favorite=1&search=john` — Combined filtering
- Pagination continues working (default 10 per page)
- Existing sorting by `last_updated_at` is maintained

### Statistics Endpoint

`GET /api/contacts/stats` returns:

```json
{
    "total_contacts": 125,
    "favorite_contacts": 18,
    "contacts_with_notes": 42
}
```

Uses efficient COUNT queries — no models loaded into memory.

## Assumptions

1. **Global favorite status:** The `is_favorite` field on the contacts table is a global flag (not per-user like the existing `contact_vault_user` pivot table). This matches the assignment requirements.

2. **Simple personal note:** The personal note is stored as plain text, not rich text or HTML.

3. **Contact scoping:** All API endpoints scope contacts to the authenticated user's account vaults, ensuring users can only access their own contacts.

4. **Follows existing patterns:** The implementation follows Monica's existing coding conventions:
   - Extends `ApiController` base class
   - Uses `auth:sanctum` middleware
   - Returns `JsonResource` responses
   - Uses `abilities:read/write` middleware for authorization

## Limitations & Trade-offs

1. **Global vs per-user favorite:** The existing Monica codebase has a per-user favorite system via the `contact_vault_user` pivot table. This implementation adds a separate global `is_favorite` flag as specified in the assignment. In a production scenario, you might want to reconcile these approaches.

2. **Search simplicity:** The search uses basic LIKE queries. For production, you might want to use Laravel Scout (already configured in Monica) for full-text search.

3. **No caching:** Statistics queries run directly against the database. For high-traffic scenarios, consider caching.

## Tests

Feature tests are located in:
`tests/Unit/Domains/Vault/ManageContact/Api/Controllers/ContactApiControllerTest.php`

### Test Coverage

- ✅ List contacts
- ✅ Get single contact
- ✅ Mark contact as favorite
- ✅ Remove favorite from contact
- ✅ Toggle favorite status
- ✅ Update personal note
- ✅ Clear personal note
- ✅ Filter contacts by favorite
- ✅ Search contacts by name
- ✅ Combined filtering and search
- ✅ Get statistics
- ✅ List favorite contacts
- ✅ 404 for nonexistent contact

### Running Tests

```bash
php artisan test tests/Unit/Domains/Vault/ManageContact/Api/Controllers/ContactApiControllerTest.php
```

## Estimated Time

**~5 hours** — Implementation, testing, and documentation.

## License

This project is based on [Monica CRM](https://github.com/monicahq/monica), which is licensed under the AGPL v3.0.
# backend-assignment-task
# backend-assignment-task
