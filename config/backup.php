<?php

/*
| Nightly copy of the database, kept outside Railway (App\Console\Commands\BackupDatabase).
| Off until BACKUP_DISK is set. Setup and restore steps: docs/DEPLOYMENT.md, "Backups".
*/
return [

    // "r2-backups" on the live site. Never a public disk: the copy holds customer details.
    'disk' => env('BACKUP_DISK'),

    // How many nightly copies to keep.
    'keep' => 30,
];
