<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Order alerts
    |--------------------------------------------------------------------------
    |
    | Where the shop is told about new and cancelled orders. Falls back to the
    | address the site sends mail from.
    |
    */

    'order_alert_email' => env('ORDER_ALERT_EMAIL') ?: env('MAIL_FROM_ADDRESS'),

];
