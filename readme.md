### MiniCC KuKu

 internal...

Project page: [elkuku.github.io/minicc-kuku](https://elkuku.github.io/minicc-kuku/), with the [code coverage report](https://elkuku.github.io/minicc-kuku/coverage/) of the latest `master`.
It is published by the GitHub Pages workflow after CI passes on `master`.

## Database

<!-- doctrine-mermaid:start -->
```mermaid
---
title: "Database"
---
erDiagram
    contract["Contract (contract)"] {
        integer id PK "generated"
        integer store_number
        string(150) inq_nombreapellido
        string gender "enum Gender"
        string(11) inq_ci
        string(50) destination
        float val_alq
        float val_garantia
        date_immutable date
        integer cnt_lanfort
        integer cnt_neon
        integer cnt_switch
        integer cnt_toma
        integer cnt_ventana
        integer cnt_llaves
        integer cnt_med_agua
        integer cnt_med_elec
        string(50) med_electrico
        string(50) med_agua
        text(65535) text
    }
    deposit["Deposit (deposit)"] {
        integer id PK "generated"
        date_immutable date
        string(150) document
        decimal(13,2) amount
        integer entity_id FK "nullable"
    }
    payment_method["PaymentMethod (payment_method)"] {
        integer id PK "generated"
        string(150) name
    }
    store["Store (store)"] {
        integer id PK "generated"
        integer user_id FK "nullable"
        string(50) destination
        float(10,0) val_alq
        integer cnt_lanfort
        integer cnt_neon
        integer cnt_switch
        integer cnt_toma
        integer cnt_ventana
        integer cnt_llaves
        integer cnt_med_agua
        string(50) med_agua
        integer cnt_med_elec
        string(50) med_electrico
    }
    transaction["Transaction (transaction)"] {
        integer id PK "generated"
        string type "enum TransactionType"
        date_immutable date
        decimal(13,2) amount
        integer(20) document "nullable"
        integer dep_id "nullable"
        integer recipe_no "nullable"
        string(255) comment "nullable"
        integer store_id FK
        integer user_id FK
        integer method_id FK
        integer deposit_id FK, UK "nullable"
    }
    user["User (user)"] {
        integer id PK "generated"
        string(255) email UK
        string(40) name
        string(50) role "enum UserRole"
        string gender "enum Gender"
        string(50) inq_ci
        string(13) inq_ruc "nullable"
        string(25) telefono "nullable"
        string(25) telefono2 "nullable"
        string(255) direccion "nullable"
        string(100) google_id "nullable"
        boolean is_active "nullable"
    }
    deposit |o--o| transaction : "deposit / transaction"
    payment_method |o--o{ deposit : "entity"
    payment_method ||--o{ transaction : "method"
    store ||--o{ transaction : "store"
    user |o--o{ store : "user / stores"
    user ||--o{ transaction : "user"
```
<!-- doctrine-mermaid:end -->

After you change an entity, update the diagram with

```shell
composer db-diagram
```

## Deploy

Update the code on the server, then run `bin/deploy` in the project folder. It turns maintenance mode on before `composer install` and off after the migrations, but only if `bin/console about` succeeds. If maintenance mode was already on from `bin/maintenance`, it stays on.

If a step fails, the deploy stops and the site stays in maintenance mode. Fix the problem and run `bin/deploy` again.

While maintenance mode is on, `public/index.php` answers every request with the static page `templates/maintenance.html` and status 503, except requests from the IP addresses or CIDR ranges given to `on` (e.g. your own, to check the site). Turn it on or off by hand, or show its status:

```shell
bin/maintenance on [IP|CIDR ...]
bin/maintenance off
bin/maintenance status
```

`bin/deploy`, `bin/maintenance` and `bin/maintenance.php` come from [elkuku/symfony-utils](https://github.com/elkuku/symfony-utils); don't edit them here. `bin/deploy`, `bin/install`, `bin/start` and `bin/stop` run the scripts of that package from `vendor/`, so `composer update elkuku/symfony-utils` updates them (a new deploy script takes effect one deploy later). Only when a release changes the stubs or the maintenance scripts, get them with `composer recipes:install elkuku/symfony-utils --force --reset`.
