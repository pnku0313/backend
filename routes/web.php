<?php

use Illuminate\Support\Facades\Route;

Route::get('/clear-cache', function () {

    $exitCode = Artisan::call('optimize:clear');
	$exitCode = Artisan::call('config:clear');
	$exitCode = Artisan::call('cache:clear');
    return 'Cache Clear Successfully'; //Return anything
});

//create symlink
Route::get('/symlink', function () {
    $exitCode = Artisan::call('storage:link');
    return 'Symlink Created Successfully'; //Return anything
});


Route::get('/', function () {
    return view('welcome');
});
