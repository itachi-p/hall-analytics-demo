<?php

use App\Http\Controllers\HallImportSimulationController;
use App\Http\Controllers\MachinesController;
use App\Http\Controllers\MembersController;
use App\Http\Controllers\ReplayController;
use App\Http\Controllers\ResultsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/results');

Route::get('/results', [ResultsController::class, 'index'])->name('results.index');
Route::post('/results/hall-import-simulation', [HallImportSimulationController::class, 'store'])->name('results.hall-import-simulation');
Route::get('/machines', [MachinesController::class, 'index'])->name('machines.index');
Route::get('/members', [MembersController::class, 'index'])->name('members.index');
Route::get('/replay', [ReplayController::class, 'create'])->name('replay.create');
Route::post('/replay', [ReplayController::class, 'store'])->middleware('throttle:10,1')->name('replay.store');
