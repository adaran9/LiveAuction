# LiveAuction project rules

- Every piece of work in this project follows `docs/workflow.md`. The approved plan is `docs/plan-liveauction.md`.
- All business logic lives in `app/Services`, one class per area, named `<WhatItDoes>Service`, each implementing `app/Interfaces/<Name>ServiceInterface`.
- Interface bindings only in `app/Providers/ServicesServiceProvider.php` (`$bindings`).
- Controllers are thin: FormRequest validation, one service call, Inertia response or redirect. No Eloquent models in controllers (no route model binding: take `int $id`).
- Models hold only relations, casts and scopes.
- Money: integer cents in DB and services; whole dollars only in FormRequests (input) and Vue (display).
- No package installs without the user's approval.
