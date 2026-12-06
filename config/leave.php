<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Certificate of Leave Credits Signatory
    |--------------------------------------------------------------------------
    |
    | The officer whose name and position are printed under the Certificate of
    | Leave Credits. Update these when the HRMO changes.
    |
    */

    'certificate' => [
        'signatory_name' => env('LEAVE_CERTIFICATE_SIGNATORY_NAME', 'FAMELA C. DACURON, MPA'),
        'signatory_title' => env('LEAVE_CERTIFICATE_SIGNATORY_TITLE', 'HRMO III'),
    ],

];
