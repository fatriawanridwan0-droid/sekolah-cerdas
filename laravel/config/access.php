<?php

return [
    // Fallback ke users.role hanya untuk akun yang belum memiliki role RBAC.
    // Dapat dimatikan saat masa transisi berakhir.
    'legacy_fallback' => (bool) env('ACCESS_LEGACY_FALLBACK', true),
];
