# Project1 — Retail Management System

Single-store clothing retail system: Admin Panel, Online Store and POS, with one MySQL inventory and sales database.

## Architecture

- PHP 8.3+ / Laravel 13, Filament 5, Livewire, Tailwind CSS 4
- MySQL 8.4 LTS (InnoDB), UTF-8, UTC, UZS
- SQL-first initial database installation using **mysqli** in db.php; Laravel/Filament use their standard internal database driver.
- Modular monolith; POS offline synchronization is planned, not yet implemented.
- One warehouse, per-color/size inventory and barcode, weighted-average cost; website reservations, offline allocations, returns, split payments.

## Initial setup

See [setup instructions](docs/setup.md) and [database specification](docs/database.md). The initial installation is deliberately CLI-only. Never serve the repository root over HTTP; use Laravel's public/ directory.

This milestone builds the database and project foundation, not the complete shop. Business workflows, admin resources, checkout, provider integrations and actual offline POS are later milestones.
