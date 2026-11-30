<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Post Voucher Adjustments (إذن الإضافة وإذن الصرف)
    |--------------------------------------------------------------------------
    |
    | Disabled explicitly until the target offsetting accounts for
    | receiving_voucher and delivery_voucher are approved.
    |
    */
    'post_voucher_adjustments' => env('ACCOUNTING_POST_VOUCHER_ADJUSTMENTS', false),
];
