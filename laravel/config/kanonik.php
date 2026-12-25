<?php

return [
    // Peta kanonik proyek (Fase 0/1). 1 urusan = 1 pintu = 1 nama kanonik.
    // Status: dokumen keputusan; belum semua modul dimigrasikan ke schema B.

    'peta' => 'B', // si_sekolah (target kanonik)
    'sekolah_mode' => 'single', // 1 sekolah

    'jenjang' => ['PAUD', 'TK', 'SD', 'SMP', 'SMA', 'SMK'],

    'level_user' => [
        1 => 'Super Admin',
        2 => 'Admin',
        3 => 'Guru/Staf',
        4 => 'Siswa',
        5 => 'Orang Tua',
    ],

    'group_level' => ['admin', 'user_biasa'],

    // Modul dobel: pilih kanonik.
    'modul_kanonik' => [
        'pengguna' => ['kanonik' => '/admin/users', 'duplikat' => ['/admin/data-user']],
        'kelas' => ['kanonik' => '/admin/classes', 'duplikat' => ['/admin/data-kelas']],
        'role' => ['kanonik' => '/admin/roles', 'duplikat' => ['/admin/roll'], 'catatan' => 'istilah baku role, bukan roll'],
    ],
];
