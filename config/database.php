<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| HostelConnect Database Configuration
|--------------------------------------------------------------------------
| Automatically selects the correct database depending on the environment.
| Local development: XAMPP
| Live production: InfinityFree
|--------------------------------------------------------------------------
*/

// Detect the current hosting environment
$isLocalhost = in_array(
    strtolower($_SERVER['HTTP_HOST'] ?? ''),
    ['localhost', '127.0.0.1'],
    true
);

if ($isLocalhost) {

    /*
    |--------------------------------------------------------------------------
    | LOCAL XAMPP DATABASE
    |--------------------------------------------------------------------------
    */

    $host = '127.0.0.1';
    $port = '3306';
    $dbname = 'hostelconnect_db';
    $username = 'root';
    $password = '';

} else {

    /*
    |--------------------------------------------------------------------------
    | INFINITYFREE LIVE DATABASE
    |--------------------------------------------------------------------------
    */

    $host = 'sql213.infinityfree.com';
    $port = '3306';
    $dbname = 'if0_43597736_hostelconnect';
    $username = 'if0_43597736';

    // Set this to your actual InfinityFree database password.
    $password = 'NanaAkwasi1';

}


/*
|--------------------------------------------------------------------------
| Establish PDO Database Connection
|--------------------------------------------------------------------------
*/

try {

    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {

    // Record the actual error privately.
    error_log(
        'HostelConnect Database Connection Failed: ' . $e->getMessage()
    );

    // Display a safe message to visitors.
    http_response_code(500);

    exit('Unable to connect to the database. Please try again later.');

}