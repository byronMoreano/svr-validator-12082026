<?php

return [
    'enabled' => env('SVR_WINDOWS_WORKER', env('APP_ENV') === 'local'),
    'php' => env('SVR_WORKER_PHP'),
    'queues' => env('SVR_WORKER_QUEUES', 'high,default,low'),
];
