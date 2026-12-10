<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Server-side enforcement of the nine field rules in the assessment brief (Section 5).
 * The JavaScript in public/assets/js/auth.js mirrors these rules for instant feedback,
 * but ONLY this class is trusted: hiding errors in the browser is not security.
 */
final class UserValidator
{
    public const STATES = [
        'Johor', 'Kedah', 'Kelantan', 'Melaka', 'Negeri Sembilan', 'Pahang', 'Perak', 'Perlis',
        'Pulau Pinang', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu',
        'Kuala Lumpur', 'Labuan', 'Putrajaya',
    ];

    /** @return array{0: array, 1: array} [clean values, errors keyed by field] */
    public static function registration(array $in): array
    {
        [$clean, $errors] = self::profile($in);

        $email = strtolower(trim((string) ($in['email'] ?? '')));
        if ($email === '' || strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address of up to 100 characters.';
        }
        $clean['email'] = $email;

        $pwError = self::password((string) ($in['password'] ?? ''), (string) ($in['password_confirm'] ?? ''), 'password_confirm');
        $errors = $errors + $pwError;

        return [$clean, $errors];
    }

    /** Name, contact number and the address block (used by registration and profile edit). */
    public static function profile(array $in): array
    {
        $errors = [];
        $clean  = [
            'full_name'  => trim((string) ($in['full_name'] ?? '')),
            'contact_no' => trim((string) ($in['contact_no'] ?? '')),
            'address'    => trim((string) ($in['address'] ?? '')),
            'postcode'   => trim((string) ($in['postcode'] ?? '')),
            'city'       => trim((string) ($in['city'] ?? '')),
            'state'      => trim((string) ($in['state'] ?? '')),
        ];

        // Full name: 3-100 characters; letters, spaces and ' - . @ / only
        $len = mb_strlen($clean['full_name']);
        if ($len < 3 || $len > 100 || !preg_match('/^[\p{L} \'\-.@\/]+$/u', $clean['full_name'])) {
            $errors['full_name'] = "Full name must be 3 to 100 characters: letters, spaces and ' - . @ / only.";
        }

        // Malaysian mobile: 01 plus 8-9 digits, +60 may replace the leading 0
        if (!preg_match('/^(\+?60|0)1\d{8,9}$/', $clean['contact_no'])) {
            $errors['contact_no'] = 'Enter a Malaysian mobile number, for example 0128765432 or +60128765432.';
        }

        // Delivery address: 10-200 characters, no control characters
        $alen = mb_strlen($clean['address']);
        if ($alen < 10 || $alen > 200 || preg_match('/[\x00-\x1F\x7F]/', $clean['address'])) {
            $errors['address'] = 'Address must be 10 to 200 characters.';
        }

        if (!preg_match('/^\d{5}$/', $clean['postcode'])) {
            $errors['postcode'] = 'Postcode must be exactly 5 digits.';
        }

        if (!preg_match('/^[\p{L} \'\-.]{2,60}$/u', $clean['city'])) {
            $errors['city'] = 'Enter a city of 2 to 60 letters.';
        }

        if (!in_array($clean['state'], self::STATES, true)) {
            $errors['state'] = 'Choose a state from the list.';
        }

        return [$clean, $errors];
    }

    /**
     * Password: 10-64 characters with upper case, lower case, number and special character;
     * confirmation must match. Returns errors keyed by field (empty array when valid).
     */
    public static function password(string $pw, string $confirm, string $confirmField = 'password_confirm'): array
    {
        $errors = [];
        $len = mb_strlen($pw);
        if ($len < 10 || $len > 64) {
            $errors['password'] = 'Password must be 10 to 64 characters long.';
        } elseif (strlen($pw) > 72) {
            $errors['password'] = 'Password is too long once encoded. Use fewer special characters.'; // bcrypt reads 72 bytes only
        } elseif (!preg_match('/[A-Z]/', $pw) || !preg_match('/[a-z]/', $pw)
            || !preg_match('/[0-9]/', $pw) || !preg_match('/[^A-Za-z0-9\s]/', $pw)) {
            $errors['password'] = 'Password needs an upper case letter, a lower case letter, a number and a special character.';
        }
        if (!hash_equals($pw, $confirm)) {
            $errors[$confirmField] = 'The confirmation does not match the password.';
        }
        return $errors;
    }

    public static function hash(string $password): string
    {
        $cost = (int) (\App\Core\Config::get('BCRYPT_COST', '12'));
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => $cost]);
    }
}
