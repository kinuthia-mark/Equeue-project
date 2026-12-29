<?php

return [
    /*
     | Minutes per person, used for wait estimates until a service has real
     | history. After that, the average of its most recent tickets is used.
     */
    'default_service_minutes' => (int) env('QUEUE_DEFAULT_SERVICE_MINUTES', 5),

    // How many recent tickets the average service time is based on.
    'average_sample_size' => 20,

    // Names and emails are removed from tickets older than this many days.
    'keep_customer_details_days' => 30,

    // Which example business `php artisan db:seed` creates: clinic or repairs.
    'demo_business' => env('DEMO_BUSINESS', 'clinic'),
];
