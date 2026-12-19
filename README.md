# Lao Library

A library management system built with Laravel 13, Blade and SQLite.

## Features

| # | Feature | Where |
|---|---------|-------|
| 1 | **Dashboard** with live totals (books, copies, categories, members, available, borrowed, overdue), a 6-month borrowing chart, books by category, most borrowed, recent loans and recently added books | `/dashboard` |
| 2 | **Advanced book search & filters**: search title / author / ISBN, filter by category, year and availability, sort by title / author / newest / year, pagination, clear filters. All filters combine. | `/books` |
| 3 | **Category management** (admin): add, rename, search, book counts. A category that still has books can only be deleted after moving its books to another category. | `/categories` |
| 4 | **Borrowing & returns**: lend a book to a member with a due date, copies go down and up automatically (inside database transactions), overdue detection with days overdue, search and status/date filters, double-return protection | `/borrowings` |
| 5 | **Activity log** (admin): searchable record of book, category, borrowing, return and role changes | `/activity` |
| 6 | **Members** (admin): search, view borrowing history per member, change roles | `/members` |
| 7 | **Richer books**: ISBN (unique), publisher, description, total / available copies, cover upload with live preview | `/books/create` |

Also: a new Lao design (forest green / ivory), responsive sidebar layout, confirmation dialogs, empty states, and all book pages now require sign-in (they were public before).

## Roles

* **Admin**: everything, including categories, members, the activity log and deleting books.
* **Staff** (default for new registrations): books, lending and returns.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite      # skip if it already exists
php artisan migrate                 # additive migrations, keeps existing data
php artisan storage:link            # needed to show book covers
php artisan serve
```

Open http://127.0.0.1:8000. To create sample accounts and books on a fresh database run `php artisan db:seed`
(admin@example.com / staff@example.com, password: `password`).

> Do **not** use `migrate:fresh` on a database you want to keep. The new migrations only add columns and tables.

## Tests

```bash
php artisan test
```

The suite covers permissions, book CRUD and validation, search + filters together, category safe-delete, borrowing / returning
(inventory counts, double return, no copies left), overdue calculation, dashboard numbers and the activity log.
