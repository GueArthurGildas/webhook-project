<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\userListController;


Route::get('/', UserListController::class)->name('user.list');




