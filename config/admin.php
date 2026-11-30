<?php

return [
    'user_emails' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('ADMIN_USER_EMAILS', ''))
    ))),
];