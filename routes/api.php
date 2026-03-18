<?php

use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadNoteController;
use Illuminate\Support\Facades\Route;

Route::get('/leads', [LeadController::class, 'index']);

Route::post('/leads/{lead}/notes', [LeadNoteController::class, 'store']);

