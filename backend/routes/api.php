<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CompetitionController;
use App\Http\Controllers\Api\AdminPaymentController;
use App\Http\Controllers\Api\AdminQuestionController;
use App\Http\Controllers\Api\QuestionImportController;
use App\Http\Controllers\Api\QuizController;
use App\Http\Controllers\Api\LeaderboardController;
use App\Http\Controllers\Api\AdminWinnerController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\AdminNotificationController;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\MyCompetitionController;
use App\Http\Controllers\Api\AdminCategoryController;


// PUBLIC ROUTES

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/competitions', [CompetitionController::class, 'index']);

Route::get('/competitions/{competitionId}/leaderboard', [LeaderboardController::class, 'index']);
Route::get('/competitions/{competitionId}/winners', [AdminWinnerController::class, 'publicIndex']);


// AUTHENTICATED USER ROUTES

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // User competitions and quizzes
    Route::get('/my-competitions', [MyCompetitionController::class, 'index']);
    Route::post('/competitions/{competitionId}/start', [QuizController::class, 'start']);
    Route::post('/attempts/{attemptId}/submit', [QuizController::class, 'submit']);

    // User payments
    Route::get('/payment-instructions/{competitionId}', [PaymentController::class, 'instructions']);
    Route::post('/payments', [PaymentController::class, 'store']);
    Route::get('/my-payments', [PaymentController::class, 'history']);

    // User notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::put('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllRead']);


    // ADMIN ROUTES
    Route::prefix('admin')->group(function () {

        // Dashboard
        Route::get('/dashboard', [AdminDashboardController::class, 'index']);
        Route::get('/competitions', [CompetitionController::class, 'adminIndex']);
        // Categories
        Route::get('/categories', [AdminCategoryController::class, 'index']);
        Route::post('/categories', [AdminCategoryController::class, 'store']);
        Route::put('/categories/{id}', [AdminCategoryController::class, 'update']);
        Route::delete('/categories/{id}', [AdminCategoryController::class, 'destroy']);

        // Competitions
        Route::post('/competitions', [CompetitionController::class, 'store']);
        Route::put('/competitions/{id}', [CompetitionController::class, 'update']);
        Route::delete('/competitions/{id}', [CompetitionController::class, 'destroy']);

        // Questions
        Route::get('/questions', [AdminQuestionController::class, 'index']);
        Route::post('/questions', [AdminQuestionController::class, 'store']);
        Route::put('/questions/{id}', [AdminQuestionController::class, 'update']);
        Route::delete('/questions/{id}', [AdminQuestionController::class, 'destroy']);
        Route::post('/competition-questions', [AdminQuestionController::class, 'assignToCompetition']);
        Route::post('/questions/import', [QuestionImportController::class, 'import']);

        // Payments
        Route::get('/payments', [AdminPaymentController::class, 'index']);
        Route::post('/payments/{id}/approve', [AdminPaymentController::class, 'approve']);
        Route::post('/payments/{id}/reject', [AdminPaymentController::class, 'reject']);

        // Users
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::get('/users/{id}', [AdminUserController::class, 'show']);

        // Notifications
        Route::post('/notifications', [AdminNotificationController::class, 'store']);

        // Winners
        Route::get('/winners', [AdminWinnerController::class, 'index']);
        Route::post('/competitions/{competitionId}/select-winners', [AdminWinnerController::class, 'select']);

    });

});
