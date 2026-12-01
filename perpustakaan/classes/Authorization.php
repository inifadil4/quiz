<?php

class Authorization
{
    
    private const PERMISSIONS = [
        'admin'  => ['*'],
        'member' => ['book.view', 'loan.view', 'loan.create', 'loan.return'],
    ];

    public static function role(): string
    {
        return Auth::user()['role'] ?? 'guest';
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function can(string $permission): bool
    {
        $list = self::PERMISSIONS[self::role()] ?? [];
        return in_array('*', $list, true) || in_array($permission, $list, true);
    }

    // Untuk halaman yang wajib punya izin tertentu.
    public static function require(string $permission): void
    {
        if (!self::can($permission)) {
            http_response_code(403);
            exit('403 - Akses ditolak.');
        }
    }

    // Anggota hanya boleh menyentuh data pinjaman miliknya sendiri.
    public static function ownsLoan(?array $loan): bool
    {
        if (self::isAdmin()) return true;
        return $loan !== null && (int) $loan['member_id'] === (int) (Auth::user()['member_id'] ?? -1);
    }
}