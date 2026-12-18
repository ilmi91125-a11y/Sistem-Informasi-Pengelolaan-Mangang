<?php

namespace App\Support;

/** Daftar program studi yang berlaku. Tambah/ubah di sini bila ada program studi baru. */
class Prodi
{
    public const DAFTAR = ['Sistem Informasi', 'Matematika'];

    /**
     * Cocokkan isian bebas ke nama resmi (tanpa membedakan huruf besar/kecil dan spasi berlebih).
     * Mengembalikan null bila tidak dikenal.
     */
    public static function kanonik(string $nilai): ?string
    {
        $kunci = mb_strtolower(preg_replace('/\s+/', ' ', trim($nilai)));
        foreach (self::DAFTAR as $prodi) {
            if (mb_strtolower($prodi) === $kunci) {
                return $prodi;
            }
        }

        return null;
    }
}
