<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Local backup (audit C2)
    |--------------------------------------------------------------------------
    |
    | `php artisan alochok:backup` zips the database plus uploaded
    | files into the path below and keeps the newest N archives.
    | This is LOCAL only: where backups go offsite (another server,
    | cloud storage, Moin's PC) is Moin's decision and is NOT set up
    | yet — BACKUP_OFFSITE_* stay empty until he decides. A backup
    | that lives only on the same server does not survive losing
    | that server.
    |
    */

    // Empty = storage/app/backups (never web-accessible).
    'path' => env('BACKUP_PATH'),

    // How many archives to keep; older ones are deleted.
    'keep' => (int) env('BACKUP_KEEP', 14),

    // Uploaded-file roots included in the archive. Private documents
    // (NID/certificates) and public uploads (photos, blog images).
    'private_path' => env('BACKUP_PRIVATE_PATH', storage_path('app/private')),
    'public_path' => env('BACKUP_PUBLIC_PATH', storage_path('app/public')),

    // Offsite destination — pending Moin's decision, do not invent.
    'offsite' => [
        'driver' => env('BACKUP_OFFSITE_DRIVER'),
        'target' => env('BACKUP_OFFSITE_TARGET'),
    ],

];
