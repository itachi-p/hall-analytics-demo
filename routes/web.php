<?php

use App\Http\Controllers\MachinesController;
use App\Http\Controllers\MembersController;
use App\Http\Controllers\ReplayController;
use App\Http\Controllers\ResultsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/results');

Route::get('/results', [ResultsController::class, 'index'])->name('results.index');
Route::get('/machines', [MachinesController::class, 'index'])->name('machines.index');
Route::get('/members', [MembersController::class, 'index'])->name('members.index');
Route::get('/replay', [ReplayController::class, 'create'])->name('replay.create');
Route::post('/replay', [ReplayController::class, 'store'])->name('replay.store');
