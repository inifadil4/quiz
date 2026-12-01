<?php

class Auth extends BaseModel
{
    protected function tableName(): string
    {
        return 'users';
    }

    // Session
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
            session_start();
        }
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            header('Location: login.php');
            exit;
        }
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    // Register
    public function create(array $d): bool
    {
        $name  = trim($d['name'] ?? '');
        $email = strtolower(trim($d['email'] ?? ''));
        $pass  = $d['password'] ?? '';

        if ($name === '') { $this->addError('Nama wajib diisi.'); return false; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $this->addError('Format email tidak valid.'); return false; }
        if (strlen($pass) < 6) { $this->addError('Password minimal 6 karakter.'); return false; }
        if ($pass !== ($d['confirm'] ?? '')) { $this->addError('Konfirmasi password tidak sama.'); return false; }

        try {
            $st = $this->db->prepare('SELECT id FROM users WHERE email = ?');
            $st->execute([$email]);
            if ($st->fetch()) { $this->addError('Email sudah terdaftar.'); return false; }

            $this->db->beginTransaction();

            
            $st = $this->db->prepare('SELECT id FROM members WHERE email = ?');
            $st->execute([$email]);
            $memberId = $st->fetchColumn();
            if (!$memberId) {
                $this->db->prepare('INSERT INTO members (name, email) VALUES (?, ?)')->execute([$name, $email]);
                $memberId = (int) $this->db->lastInsertId();
            }

            // Akun pertama otomatis jadi admin.
            $first = (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0;

            $this->db->prepare('INSERT INTO users (member_id, name, email, password, role) VALUES (?,?,?,?,?)')
                ->execute([$memberId, $name, $email, password_hash($pass, PASSWORD_DEFAULT), $first ? 'admin' : 'member']);

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            $this->addError('Registrasi gagal, coba lagi.');
            return false;
        }
    }

    public function update(int $id, array $d): bool
    {
        if (trim($d['name'] ?? '') === '') { $this->addError('Nama wajib diisi.'); return false; }
        return $this->db->prepare('UPDATE users SET name = ? WHERE id = ?')->execute([trim($d['name']), $id]);
    }

    // Login
    public function login(string $email, string $pass): bool
    {
        $st = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([strtolower(trim($email))]);
        $u = $st->fetch();

        if (!$u || !password_verify($pass, $u['password'])) {
            $this->addError('Email atau password salah.');
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'        => (int) $u['id'],
            'name'      => $u['name'],
            'email'     => $u['email'],
            'role'      => $u['role'],
            'member_id' => (int) ($u['member_id'] ?? 0),
        ];
        return true;
    }
}