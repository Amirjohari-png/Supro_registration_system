<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/supro/index.html');
Route::redirect('/login', '/supro/auth.php')->name('login');
