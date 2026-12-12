<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Eligibility Validity
    |--------------------------------------------------------------------------
    |
    | Number of days an eligibility verification result stays valid before
    | the policy is considered to have expired coverage for claim creation.
    |
    */

    'eligibility_ttl_days' => (int) env('INSURANCE_ELIGIBILITY_TTL_DAYS', 30),

];
