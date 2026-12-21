<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** All SQL for the users table. Every query is a prepared statement (SQL injection protection). */
final class User
{
    public static function findByEmail(string $email): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public static function findById(int $id): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM users WHERE user_id = ? LIMIT 1');
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public static function emailExists(string $email): bool
    {
        $st = Database::pdo()->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        return (bool) $st->fetchColumn();
    }

    /** Insert a new member and return the new user_id. */
    public static function create(array $d, string $passwordHash, string $role = 'member'): int
    {
        $st = Database::pdo()->prepare(
            'INSERT INTO users (full_name, email, contact_no, address, postcode, city, state, password_hash, role)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $d['full_name'], $d['email'], $d['contact_no'], $d['address'],
            $d['postcode'], $d['city'], $d['state'], $passwordHash, $role,
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function updateProfile(int $id, array $d): void
    {
        $st = Database::pdo()->prepare(
            'UPDATE users SET full_name = ?, contact_no = ?, address = ?, postcode = ?, city = ?, state = ?
             WHERE user_id = ?'
        );
        $st->execute([$d['full_name'], $d['contact_no'], $d['address'], $d['postcode'], $d['city'], $d['state'], $id]);
    }

    public static function updatePassword(int $id, string $hash): void
    {
        $st = Database::pdo()->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
        $st->execute([$hash, $id]);
    }

    public static function touchLogin(int $id): void
    {
        $st = Database::pdo()->prepare('UPDATE users SET last_login_at = NOW() WHERE user_id = ?');
        $st->execute([$id]);
    }
}
