<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Vote;
use App\Models\Voter;
use App\Models\Candidate;
use App\Models\VotingSession;
use App\Models\HallOfFame;
use App\Models\ActivityLog;
use App\Models\Broadcast;

/**
 * DashboardController
 * Handles student and admin dashboards
 */
class DashboardController extends Controller
{
    private Vote $voteModel;
    private Voter $voterModel;
    private Candidate $candidateModel;
    private VotingSession $sessionModel;
    private Broadcast $broadcastModel;

    public function __construct()
    {
        $this->voteModel = new Vote();
        $this->voterModel = new Voter();
        $this->candidateModel = new Candidate();
        $this->sessionModel = new VotingSession();
        $this->broadcastModel = new Broadcast();
    }

    /**
     * Student dashboard / index
     */
    public function index(): void
    {
        $this->requireAuth();

        // Redirect admin/staff to admin dashboard
        if ($this->isAdmin() || $this->isStaff()) {
            $this->redirect('/admin');
            return;
        }

        $isVotingActive = $this->sessionModel->isActive();

        $this->view('dashboard/student', [
            'pageTitle' => 'Dashboard',
            'isVotingActive' => $isVotingActive,
            'user' => $this->getUser(),
            'csrf_token' => $this->generateCsrf()
        ]);
    }

    /**
     * Change student password
     */
    public function changePassword(): void
    {
        $this->requireAuth();

        if (!$this->validateCsrf()) {
            $this->setFlash('error', 'Invalid request. Please try again.');
            $this->redirect('/dashboard');
        }

        $currentPassword = $this->post('current_password', '');
        $newPassword = $this->post('new_password', '');
        $confirmPassword = $this->post('confirm_password', '');

        // Validate new password length
        if (strlen($newPassword) < 6) {
            $this->setFlash('error', 'New password must be at least 6 characters.');
            $this->redirect('/dashboard');
        }

        // Validate confirm password match
        if ($newPassword !== $confirmPassword) {
            $this->setFlash('error', 'New password and confirm password do not match.');
            $this->redirect('/dashboard');
        }

        $table = $_SESSION['table'] ?? '';
        $schoolID = $_SESSION['schoolID'] ?? '';

        // Verify current password
        $voter = $this->voterModel->findInTable($table, $schoolID);
        if (!$voter || $currentPassword !== $voter['password']) {
            $this->setFlash('error', 'Current password is incorrect.');
            $this->redirect('/dashboard');
        }

        // Update password
        if ($this->voterModel->changePassword($table, $schoolID, $newPassword)) {
            $this->setFlash('success', 'Password changed successfully.');
        } else {
            $this->setFlash('error', 'Failed to change password. Please try again.');
        }

        $this->redirect('/dashboard');
    }

    /**
     * Admin dashboard
     */
    public function admin(): void
    {
        $this->requireAdmin();

        $isVotingActive = $this->sessionModel->isActive();
        $currentPosition = $this->get('position', 'all');

        // Get vote results (stock-based)
        $positions = $this->voteModel->getPositionColumns();
        Vote::createStockTable();

        if ($currentPosition === 'all') {
            $overallResults = $this->voteModel->getOverallStockVotes();
        } else {
            $positionTitle = $positions[$currentPosition] ?? $currentPosition;
            $votesByPosition = $this->voteModel->getStockVotesByPosition($positionTitle);
            $overallResults = [];
            foreach ($votesByPosition as $vote) {
                $overallResults[$vote['candidate']] = (int) $vote['votes'];
            }
        }

        // Get party distribution
        $partyData = $this->candidateModel->getPartyDistribution();

        // Get time series data
        $timeSeries = $this->voteModel->getVotingTimeSeries();

        // Statistics
        $totalVoters = $this->voterModel->countAll();
        $totalVotes = $this->voteModel->getTotalVotes();

        // Recent activity log
        $activityLog = new ActivityLog();
        $activities = $activityLog->getRecent(30);

        // Build a lookup of who has voted (schoolID => true)
        $voterVoteStatus = $this->voteModel->getVotedSchoolIDs();

        // Count not voted
        $notVotedCount = $totalVoters - $totalVotes;

        $this->view('dashboard/admin', [
            'pageTitle' => 'Admin Dashboard',
            'isVotingActive' => $isVotingActive,
            'currentPosition' => $currentPosition,
            'positions' => $positions,
            'overallResults' => $overallResults,
            'partyData' => $partyData,
            'timeLabels' => $timeSeries['labels'],
            'timeCounts' => $timeSeries['counts'],
            'totalVoters' => $totalVoters,
            'totalVotes' => $totalVotes,
            'activities' => $activities,
            'voterVoteStatus' => $voterVoteStatus,
            'notVotedCount' => $notVotedCount,
            'csrf_token' => $this->generateCsrf()
        ]);
    }

    /**
     * Toggle voting session
     */
    public function toggleVoting(): void
    {
        $this->requireAdmin();

        $action = $this->post('action');

        if ($action === 'start') {
            $this->sessionModel->start();
            $this->setFlash('success', 'Voting session has been started.');
        } elseif ($action === 'end') {
            $this->sessionModel->end();
            $this->setFlash('success', 'Voting session has been ended.');
        }

        $this->redirect('/admin');
    }

    /**
     * New Election - Save winners and reset votes
     */
    public function resetVotes(): void
    {
        $this->requireAdmin();

        $department = 'ALL';

        // Save winners to Hall of Fame before resetting (stock-based)
        $hallOfFame = new HallOfFame();
        $winners = $this->voteModel->getStockWinners();
        $currentYear = (int) date('Y');

        // Only save if there are votes
        if (!empty($winners)) {
            $hallOfFame->saveWinners($currentYear, $department, $winners);
        }

        // Delete all vote records
        $this->voteModel->resetAllVotes();
        $this->voteModel->resetAllStockVotes();

        // Reset voter statuses
        $this->voterModel->resetAllStatus();

        $this->setFlash('success', "Winners saved to Hall of Fame ({$currentYear}). All votes and voter statuses have been reset.");
        $this->redirect('/admin');
    }

    /**
     * Live results page for students
     */
    public function liveResults(): void
    {
        $this->requireAuth();

        $this->view('dashboard/live_results', [
            'pageTitle' => 'Live Results',
            'positions' => $this->voteModel->getPositionColumns()
        ]);
    }

    /**
     * API endpoint for real-time vote results (JSON)
     */
    public function apiVoteResults(): void
    {
        $this->requireAuth();

        header('Content-Type: application/json');

        $positions = $this->voteModel->getPositionColumns();
        $results = [];

        foreach ($positions as $column => $title) {
            $votesByPosition = $this->voteModel->getStockVotesByPosition($title);
            $results[$title] = $votesByPosition;
        }

        $totalVotes = $this->voteModel->getTotalVotes();
        $totalStocks = $this->voteModel->getTotalStocks();
        $totalVoters = $this->voterModel->countAll();

        echo json_encode([
            'results' => $results,
            'totalVotes' => $totalVotes,
            'totalStocks' => $totalStocks,
            'totalVoters' => $totalVoters,
            'timestamp' => date('h:i:s A')
        ]);
        exit;
    }

    /**
     * Log activity via AJAX (for PDF downloads, etc.)
     */
    public function logActivity(): void
    {
        $this->requireAuth();

        $action = $this->post('action', '');
        $details = $this->post('details', '');

        if (!empty($action)) {
            $user = $this->getUser();
            (new ActivityLog())->log(
                $user['schoolID'],
                $user['full_name'] ?? $user['schoolID'],
                $user['role'],
                $action,
                $details ?: null
            );
        }

        $this->json(['success' => true]);
    }

    /**
     * Hall of Fame page
     */
    public function hallOfFame(): void
    {
        $this->requireAdmin();

        $hallOfFame = new HallOfFame();
        $currentDepartment = $this->get('department', null);

        // Validate department filter
        if ($currentDepartment && !in_array($currentDepartment, HallOfFame::DEPARTMENTS)) {
            $currentDepartment = null;
        }

        $records = $hallOfFame->getAllGroupedByYear($currentDepartment);

        $this->view('dashboard/hall_of_fame', [
            'pageTitle' => 'Hall of Fame',
            'records' => $records,
            'departments' => HallOfFame::DEPARTMENTS,
            'currentDepartment' => $currentDepartment,
            'csrf_token' => $this->generateCsrf()
        ]);
    }

    /**
     * Admin broadcast monitoring page
     */
    public function broadcast(): void
    {
        $this->requireAdmin();

        // Auto-create tables on first visit
        Broadcast::createTables();

        $this->view('dashboard/broadcast', [
            'pageTitle' => 'Live Stream Monitor'
        ]);
    }

    /**
     * Student livestream camera page
     */
    public function liveStream(): void
    {
        $this->requireAuth();

        $this->view('dashboard/livestream', [
            'pageTitle' => 'Live Stream'
        ]);
    }

    /**
     * API: Start broadcast session
     */
    public function broadcastStart(): void
    {
        $this->requireAdmin();

        $user = $this->getUser();
        $this->broadcastModel->start($user['schoolID']);
        $this->json(['success' => true]);
    }

    /**
     * API: Stop broadcast session
     */
    public function broadcastStop(): void
    {
        $this->requireAdmin();

        $this->broadcastModel->stop();
        $this->json(['success' => true]);
    }

    /**
     * API: Check broadcast session status
     */
    public function broadcastStatus(): void
    {
        $this->requireAuth();

        $this->json([
            'active' => $this->broadcastModel->isActive(),
            'viewers' => $this->broadcastModel->getViewerCount()
        ]);
    }

    /**
     * API: Student joins broadcast with SDP offer
     */
    public function broadcastJoin(): void
    {
        $this->requireAuth();

        $input = json_decode(file_get_contents('php://input'), true);
        $studentId = $input['student_id'] ?? '';
        $studentName = $input['student_name'] ?? '';
        $offer = $input['offer'] ?? '';

        // Validate
        if (empty($studentId) || empty($offer)) {
            $this->json(['success' => false, 'error' => 'Missing student_id or offer'], 400);
            return;
        }

        // SDP size limit (64KB)
        if (strlen($offer) > 65536) {
            $this->json(['success' => false, 'error' => 'Offer too large'], 400);
            return;
        }

        if (!$this->broadcastModel->isActive()) {
            $this->json(['success' => false, 'error' => 'No active session'], 400);
            return;
        }

        $this->broadcastModel->addStudent($studentId, $studentName, $offer);
        $this->json(['success' => true]);
    }

    /**
     * API: Admin gets students with pending offers
     */
    public function broadcastStudents(): void
    {
        $this->requireAdmin();

        $students = $this->broadcastModel->getStudentsWithOffers();
        $this->json(['students' => $students]);
    }

    /**
     * API: Admin stores answer for a student
     */
    public function broadcastAnswer(): void
    {
        $this->requireAdmin();

        $input = json_decode(file_get_contents('php://input'), true);
        $studentId = $input['student_id'] ?? '';
        $answer = $input['answer'] ?? '';

        if (empty($studentId) || empty($answer)) {
            $this->json(['success' => false, 'error' => 'Missing data'], 400);
            return;
        }

        if (strlen($answer) > 65536) {
            $this->json(['success' => false, 'error' => 'Answer too large'], 400);
            return;
        }

        $this->broadcastModel->setAnswer($studentId, $answer);
        $this->json(['success' => true]);
    }

    /**
     * API: Student gets their answer (GET)
     */
    public function broadcastGetAnswer(): void
    {
        $this->requireAuth();

        $studentId = $this->get('student_id', '');
        if (empty($studentId)) {
            $this->json(['answer' => null]);
            return;
        }

        $result = $this->broadcastModel->getAnswer($studentId);
        $this->json(['answer' => $result['answer'] ?? null]);
    }

    /**
     * API: Mark peer as connected
     */
    public function broadcastConnected(): void
    {
        $this->requireAuth();

        $input = json_decode(file_get_contents('php://input'), true);
        $studentId = $input['student_id'] ?? '';

        if (!empty($studentId)) {
            $this->broadcastModel->markConnected($studentId);
        }

        $this->json(['success' => true]);
    }

}
