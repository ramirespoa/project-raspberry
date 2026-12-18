<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | CSV source
    |--------------------------------------------------------------------------
    |
    | Fixed path relative to the application storage. Never derived from
    | user input. Overridable in tests via config()->set(...).
    |
    */

    'csv_path' => storage_path('app/data/Movielist.csv'),

    'max_file_bytes' => 10_000_000,

    'max_rows' => 100_000,

    'max_title_length' => 500,

    'max_producers_field_length' => 2_000,

    'max_producers_per_movie' => 50,

    'max_producer_name_length' => 200,

    'year_min' => 1900,

    'year_max' => 2100,

];
