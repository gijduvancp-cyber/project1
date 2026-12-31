# ADETTO — Project1

Single-store clothing retail system: Admin Panel, Online Store and POS, with one MySQL inventory and sales database.

## Architecture

- PHP 8.3+ / Laravel 13, Filament 5, Livewire, Tailwind CSS 4
- MySQL 8.4 LTS (InnoDB), UTF-8, UTC, UZS
- SQL-first initial database installation using **mysqli** in db.php; Laravel/Filament use their standard internal database driver.
- Modular monolith with one online cashier workflow in the Filament admin. Historical offline sales remain preserved.
- One warehouse, pooled inventory per color with selectable size-specific SKUs and barcodes; website reservations, offline allocations, returns and payments. Average cost is retained where purchase cost is known.

## Initial setup

Start with the [documentation index](docs/index.md), [Windows/XAMPP guide](docs/windows-xampp.md), or [database specification](docs/database.md). The initial installation is deliberately CLI-only. Never serve the repository root over HTTP; use Laravel's public/ directory.

For new product intake and upgrades to existing databases, read the [simplified store workflow](docs/simplified-store-workflow.md).

D6 prepares the interfaces and guides for [E1 verification](docs/phase-e1-checklist.md). Hosting follows in E2.
