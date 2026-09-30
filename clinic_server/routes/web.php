<?php

use App\Models\System\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/test', function () {
    $user = User::query()
        ->select(['id', 'username', 'real_name', 'status'])
        ->where('status', 1)
        ->first();

    return response()->json([
        'message' => '成功',
        'data' => $user,
    ]);
});
