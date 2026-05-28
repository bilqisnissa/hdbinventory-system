<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ApprovalWebhookController;

Route::post('/webhook/approval', [ApprovalWebhookController::class, 'handle'])
    ->name('webhook.approval');