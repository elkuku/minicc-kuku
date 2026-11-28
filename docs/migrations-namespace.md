# Migrations moved to `App\Migrations`

The doctrine-migrations-bundle recipe 3.7 moved the migrations from `migrations/`
(namespace `DoctrineMigrations`) to `src/Migrations` (namespace `App\Migrations`).

Doctrine records the migrations it ran by class name, in the
`doctrine_migration_versions` table. Every existing database still lists them as
`DoctrineMigrations\Version...`. Without a fix, Doctrine sees the 25 existing
migrations as new, and `bin/deploy` runs them all again.

## Before the first deploy with this change

Run this once on **every** existing database (prod, and any local copy), before
`bin/deploy` runs `doctrine:migrations:migrate`:

```bash
php bin/console dbal:run-sql "UPDATE doctrine_migration_versions SET version = CONCAT('App\\\\Migrations\\\\', SUBSTRING(version, 20)) WHERE LEFT(version, 19) = 'DoctrineMigrations\\\\'"
```

On Plesk, use the PHP binary from `bin/deploy.env`, with `APP_ENV=prod`. It can
run before or after `git pull`, as long as it runs before `bin/deploy`.

- It keeps the `executed_at` dates.
- Running it again changes 0 rows.
- Check the result: `php bin/console doctrine:migrations:status` must show
  25 executed, 0 new and 0 "executed unavailable".

New databases (CI, `doctrine:database:create` + `migrate`) need nothing.

## Undo

```bash
php bin/console dbal:run-sql "UPDATE doctrine_migration_versions SET version = CONCAT('DoctrineMigrations\\\\', SUBSTRING(version, 16)) WHERE LEFT(version, 15) = 'App\\\\Migrations\\\\'"
```
