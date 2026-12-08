# Code style

- PHP 8.2+, `declare(strict_types=1);` at the top of every PHP file, PSR-12 style, namespaces under `App\`.
- Controllers stay thin: read input, call a validator or model, choose a response. SQL lives only in `app/Models`.
- Plain JavaScript (no frameworks) in `public/assets/js`, one `'use strict'` IIFE per file, `textContent` instead of `innerHTML`.
- Commit messages start with the module name, for example `auth: add session regeneration after login`.
