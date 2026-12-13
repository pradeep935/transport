<?php

return [
    // Command that scans one file and exits with 1 when it is infected, e.g. "clamdscan --fdpass --no-summary".
    // Empty means uploads are not scanned.
    'scanner' => env('FILE_SCANNER'),
];
