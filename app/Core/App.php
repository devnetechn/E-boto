<?php
namespace App\Core;

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\VotingController;
use App\Controllers\CandidateController;
use App\Controllers\VoterController;
use App\Controllers\ReportController;

/**
 * Application Bootstrap Class
 * Initializes the application and routes
 */
class App
{
    private Router $router;

    public function __construct()
    {
        $this->router = new Router();
        $this->registerRoutes();
    }

    /**
     * Register all application routes
     */
    private function registerRoutes(): void
    {
        // Authentication Routes
        $this->router->get('/login', [AuthController::class, 'showLogin']);
        $this->router->post('/login', [AuthController::class, 'login']);
        $this->router->get('/logout', [AuthController::class, 'logout']);
        $this->router->any('/', [AuthController::class, 'showLogin']);

        // Mobile App API
        $this->router->post('/api/app-login', [AuthController::class, 'appLogin']);

        // Dashboard Routes
        $this->router->get('/dashboard', [DashboardController::class, 'index']);
        $this->router->post('/dashboard/change-password', [DashboardController::class, 'changePassword']);
        $this->router->get('/admin', [DashboardController::class, 'admin']);
        $this->router->get('/admin/dashboard', [DashboardController::class, 'admin']);
        $this->router->post('/admin/toggle-voting', [DashboardController::class, 'toggleVoting']);
        $this->router->post('/admin/reset-votes', [DashboardController::class, 'resetVotes']);
        $this->router->get('/admin/hall-of-fame', [DashboardController::class, 'hallOfFame']);
        $this->router->post('/admin/log-activity', [DashboardController::class, 'logActivity']);

        // Voting Routes
        $this->router->get('/vote', [VotingController::class, 'showForm']);
        $this->router->post('/vote', [VotingController::class, 'submit']);
        $this->router->get('/vote/confirmation', [VotingController::class, 'confirmation']);
        $this->router->get('/vote/already-voted', [VotingController::class, 'alreadyVoted']);

        // Live Results
        $this->router->get('/live-results', [DashboardController::class, 'liveResults']);
        $this->router->get('/api/vote-results', [DashboardController::class, 'apiVoteResults']);

        // Broadcast / Live Stream Routes
        $this->router->get('/admin/broadcast', [DashboardController::class, 'broadcast']);
        $this->router->get('/live-stream', [DashboardController::class, 'liveStream']);
        $this->router->post('/api/broadcast/start', [DashboardController::class, 'broadcastStart']);
        $this->router->post('/api/broadcast/stop', [DashboardController::class, 'broadcastStop']);
        $this->router->get('/api/broadcast/status', [DashboardController::class, 'broadcastStatus']);
        $this->router->post('/api/broadcast/join', [DashboardController::class, 'broadcastJoin']);
        $this->router->get('/api/broadcast/students', [DashboardController::class, 'broadcastStudents']);
        $this->router->post('/api/broadcast/answer', [DashboardController::class, 'broadcastAnswer']);
        $this->router->get('/api/broadcast/answer', [DashboardController::class, 'broadcastGetAnswer']);
        $this->router->post('/api/broadcast/connected', [DashboardController::class, 'broadcastConnected']);

        // Candidate Routes
        $this->router->get('/admin/candidates', [CandidateController::class, 'index']);
        $this->router->get('/admin/candidates/create', [CandidateController::class, 'create']);
        $this->router->post('/admin/candidates/store', [CandidateController::class, 'store']);
        $this->router->get('/admin/candidates/edit/{id}', [CandidateController::class, 'edit']);
        $this->router->post('/admin/candidates/update/{id}', [CandidateController::class, 'update']);
        $this->router->post('/admin/candidates/delete/{id}', [CandidateController::class, 'delete']);

        // Voter Routes
        $this->router->get('/admin/voters', [VoterController::class, 'index']);
        $this->router->get('/admin/voters/upload', [VoterController::class, 'showUpload']);
        $this->router->post('/admin/voters/upload', [VoterController::class, 'upload']);
        $this->router->get('/admin/voters/create', [VoterController::class, 'create']);
        $this->router->post('/admin/voters/store', [VoterController::class, 'store']);
        $this->router->post('/admin/voters/delete/{id}', [VoterController::class, 'delete']);
        $this->router->post('/admin/voters/bulk-delete', [VoterController::class, 'bulkDelete']);
        $this->router->post('/admin/voters/update', [VoterController::class, 'update']);

        // Report Routes
        $this->router->get('/admin/results', [ReportController::class, 'index']);
        $this->router->get('/admin/results/position/{position}', [ReportController::class, 'byPosition']);
        $this->router->get('/admin/results/export', [ReportController::class, 'export']);
    }

    /**
     * Run the application
     */
    public function run(): void
    {
        $this->router->dispatch();
    }
}
