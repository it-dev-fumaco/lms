#!/bin/bash

if [ ! -f database/local.sqlite ]; then
    touch database/local.sqlite
fi

php artisan migrate:fresh --database=local
