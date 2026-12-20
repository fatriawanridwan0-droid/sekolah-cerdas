<?php

namespace App\Support;

class LegacyPassword
{
    /**
     * Verifikasi hash bcrypt yang dibuat bcryptjs (Node).
     * password_verify PHP menerima prefix $2a/$2b, sedangkan BcryptHasher Laravel
     * menolak prefix selain $2y. Helper ini memakai verifikasi native PHP tanpa
     * mengubah hash yang tersimpan.
     */
    public static function check(string $plain, ?string $hash): bool
    {
        if (! $hash) {
            return false;
        }
        return password_verify($plain, $hash);
    }
}
