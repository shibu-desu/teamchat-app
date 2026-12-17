<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ThreadController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::get('/register', [RegisterController::class, 'showForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/channels', [ChannelController::class, 'index'])->name('channels.index');
    Route::get('/channels/create', [ChannelController::class, 'create'])->name('channels.create');
    Route::post('/channels', [ChannelController::class, 'store'])->name('channels.store');
    Route::get('/channels/{channel}', [ChannelController::class, 'show'])->name('channels.show');
    Route::get('/channels/{channel}/edit', [ChannelController::class, 'edit'])->name('channels.edit');
    Route::patch('/channels/{channel}', [ChannelController::class, 'update'])->name('channels.update');
    Route::delete('/channels/{channel}', [ChannelController::class, 'destroy'])->name('channels.destroy');

    Route::get('/channels/{channel}/members', [MemberController::class, 'index'])->name('members.index');
    Route::post('/channels/{channel}/members', [MemberController::class, 'store'])->name('members.store');
    Route::get('/channels/{channel}/members/{user}/remove-confirm', [MemberController::class, 'removeConfirm'])->name('members.remove-confirm');
    Route::delete('/channels/{channel}/members/{user}', [MemberController::class, 'destroy'])->name('members.destroy');

    Route::post('/channels/{channel}/messages', [MessageController::class, 'store'])->name('messages.store');
    Route::patch('/channels/{channel}/messages/{message}', [MessageController::class, 'update'])->name('messages.update');
    Route::get('/channels/{channel}/messages/{message}/delete-confirm', [MessageController::class, 'deleteConfirm'])->name('messages.delete-confirm');
    Route::delete('/channels/{channel}/messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');

    Route::get('/channels/{channel}/messages/{message}/thread', [ThreadController::class, 'show'])->name('threads.show');
    Route::post('/channels/{channel}/messages/{message}/replies', [ThreadController::class, 'store'])->name('replies.store');
});
