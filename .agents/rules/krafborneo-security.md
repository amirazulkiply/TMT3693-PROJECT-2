# KrafBorneo security rules (Member 1: Auth, Profile and Security)

- Every database query must be a PDO prepared statement with bound values. Never build SQL by joining strings.
- Every value printed into HTML must go through `e()`. Never echo `$_GET`, `$_POST` or database text directly.
- Every route that changes data is POST and is protected by the central CSRF check in `public/index.php`. Forms include `<?= Csrf::field() ?>`; fetch calls send the `X-CSRF-Token` header.
- Every protected controller action calls `AuthMiddleware::requireLogin()` or `AuthMiddleware::requireRole('admin')` on its first line.
- Passwords are hashed with `UserValidator::hash()` (bcrypt) and checked with `password_verify()`. Never log, echo or store a plain password.
- Validate on the client for feedback and again on the server in `app/Services/UserValidator.php`. The server is the only trusted check.
- Errors are logged to `storage/logs/app.log` and shown to visitors as a generic message. Never print exceptions, SQL or file paths.
- No inline `<script>` or `style=""` attributes: the Content-Security-Policy blocks them. Put code in `public/assets/js` and `public/assets/css`.
- Explain every change you make in simple comments so a student can describe the code in the viva.
