<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Vote;
use App\Models\Voter;
use App\Models\Candidate;
use App\Models\VotingSession;
use App\Models\ActivityLog;

/**
 * VotingController
 * Handles the voting process
 */
class VotingController extends Controller
{
    private Vote $voteModel;
    private Voter $voterModel;
    private Candidate $candidateModel;
    private VotingSession $sessionModel;

    public function __construct()
    {
        $this->voteModel = new Vote();
        $this->voterModel = new Voter();
        $this->candidateModel = new Candidate();
        $this->sessionModel = new VotingSession();
    }

    /**
     * Show voting form
     */
    public function showForm(): void
    {
        $this->requireAuth();

        // Check if voting is active
        if (!$this->sessionModel->isActive()) {
            $this->setFlash('error', 'Voting is currently closed by the administrator.');
            $this->redirect('/dashboard');
            return;
        }

        $schoolID = $_SESSION['schoolID'];
        $department = $_SESSION['department'] ?? 'SHS';

        // Check if already voted
        if ($this->voteModel->hasVoted($schoolID)) {
            $_SESSION['voted_name'] = $_SESSION['full_name'] ?? '';
            $_SESSION['voted_id'] = $schoolID;
            $this->redirect('/vote/already-voted');
            return;
        }

        // Map department to candidate department
        $departmentMap = [
            'Elementary' => 'Elementary',
            'Junior High School' => 'JHS',
            'Senior High School' => 'SHS',
            'College' => 'College'
        ];
        $mappedDept = $departmentMap[$department] ?? 'SHS';

        // Get candidates grouped by position
        $candidatesByPosition = $this->candidateModel->getGroupedByPosition($mappedDept);

        // Get voter name and max stocks
        $voterName = $_SESSION['full_name'] ?? '';
        $maxStocks = $_SESSION['max_stocks'] ?? 1;

        $this->viewPartial('voting/form', [
            'pageTitle' => 'Cast Your Vote',
            'department' => $department,
            'voterName' => $voterName,
            'candidatesByPosition' => $candidatesByPosition,
            'maxStocks' => $maxStocks,
            'csrf_token' => $this->generateCsrf()
        ]);
    }

    /**
     * Submit vote
     */
    public function submit(): void
    {
        $this->requireAuth();

        // Check if voting is active
        if (!$this->sessionModel->isActive()) {
            $this->setFlash('error', 'Voting is currently closed.');
            $this->redirect('/dashboard');
            return;
        }

        $schoolID = $_SESSION['schoolID'];
        $voterTable = $_SESSION['table'] ?? null;

        // Double-check if already voted
        if ($this->voteModel->hasVoted($schoolID)) {
            $this->setFlash('error', 'You have already voted.');
            $this->redirect('/vote/already-voted');
            return;
        }

        $maxStocks = (int) ($_SESSION['max_stocks'] ?? 1);
        $positionMap = [
            'president' => 'President',
            'vice_pres' => 'Vice President',
            'secretary' => 'Secretary',
            'treasurer' => 'Treasurer',
            'auditor' => 'Auditor',
            'representative' => 'Representative'
        ];

        $stockVotes = [];
        $votes = [];

        if ($maxStocks > 1) {
            // STOCK VOTING: multiple candidates per position via stock[field][candidate] = amount
            $stockData = $_POST['stock'] ?? [];

            foreach ($positionMap as $field => $positionTitle) {
                $candidateStocks = $stockData[$field] ?? [];
                $topCandidate = '';
                $topStocks = 0;
                $positionTotal = 0;

                foreach ($candidateStocks as $candidateName => $amount) {
                    $amount = max(0, min((int) $amount, $maxStocks));
                    $positionTotal += $amount;

                    if ($amount > 0) {
                        $stockVotes[] = [
                            'position' => $positionTitle,
                            'candidate' => $candidateName,
                            'stocks' => $amount
                        ];

                        // Track top candidate for legacy score table
                        if ($amount > $topStocks) {
                            $topStocks = $amount;
                            $topCandidate = $candidateName;
                        }
                    }
                }

                // Clamp total per position
                if ($positionTotal > $maxStocks) {
                    $this->setFlash('error', "Stock limit exceeded for {$positionTitle}.");
                    $this->redirect('/vote');
                    return;
                }

                $votes[$field] = $topCandidate;
            }
        } else {
            // NORMAL VOTING: single candidate per position via radio buttons
            foreach ($positionMap as $field => $positionTitle) {
                $candidate = $this->post($field, '');
                $votes[$field] = $candidate;

                if (!empty($candidate)) {
                    $stockVotes[] = [
                        'position' => $positionTitle,
                        'candidate' => $candidate,
                        'stocks' => 1
                    ];
                }
            }
        }

        // Submit the vote
        if ($this->voteModel->submitVote($schoolID, $votes)) {
            // Save stock votes
            Vote::createStockTable();
            $this->voteModel->submitStockVotes($schoolID, $stockVotes);
            // Log the vote to activity log
            $fullName = $_SESSION['full_name'] ?? $schoolID;
            (new ActivityLog())->log($schoolID, $fullName, 'student', 'Submitted Vote');

            // Set cookie for confirmation page
            setcookie("myvote", $schoolID, time() + (86400 * 30), "/");

            // Mark voter as voted
            if ($voterTable) {
                $this->voterModel->markAsVoted($voterTable, $schoolID);
            }

            // Clear session but keep cookie
            session_destroy();

            // Redirect to confirmation
            header("Location: " . APP_URL . "/vote/confirmation");
            exit;
        } else {
            $this->setFlash('error', 'Failed to submit vote. Please try again.');
            $this->redirect('/vote');
        }
    }

    /**
     * Show vote confirmation
     */
    public function confirmation(): void
    {
        $schoolID = $_COOKIE['myvote'] ?? null;

        if (!$schoolID) {
            // Start session if needed
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $this->setFlash('error', 'No vote record found.');
            $this->redirect('/login');
            return;
        }

        $vote = $this->voteModel->getBySchoolID($schoolID);

        if (!$vote) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $this->setFlash('error', 'Vote record not found.');
            $this->redirect('/login');
            return;
        }

        // Get stock votes for this voter
        Vote::createStockTable();
        $stockVotes = $this->voteModel->getStockVotesBySchoolID($schoolID);

        // Render without layout for confirmation page
        $this->viewPartial('voting/confirmation', [
            'vote' => $vote,
            'stockVotes' => $stockVotes,
            'csrf_token' => ''
        ]);
    }

    /**
     * Show already voted page
     */
    public function alreadyVoted(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $voterName = $_SESSION['voted_name'] ?? null;
        $voterId = $_SESSION['voted_id'] ?? null;

        // If no session data, check cookie and look up voter info
        if (!$voterName && !$voterId && isset($_COOKIE['myvote'])) {
            $voterId = $_COOKIE['myvote'];
            $voter = $this->voterModel->findBySchoolID($voterId);
            if ($voter) {
                $voterName = $voter['full_name'];
            }
        }

        // Clear the session data after getting it
        unset($_SESSION['voted_name'], $_SESSION['voted_id']);

        $this->viewPartial('voting/already_voted', [
            'voterName' => $voterName,
            'voterId' => $voterId
        ]);
    }

    /**
     * Finalize a saved vote
     */
    public function finalize(): void
    {
        $schoolID = $_COOKIE['myvote'] ?? null;

        if (!$schoolID) {
            $this->redirect('/login');
            return;
        }

        $this->voteModel->finalizeVote($schoolID);

        // Clear session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_destroy();

        // Redirect to already voted page
        header("Location: " . APP_URL . "/vote/already-voted");
        exit;
    }
}
