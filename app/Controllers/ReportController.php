<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Vote;
use App\Models\Voter;
use App\Models\Candidate;

/**
 * ReportController
 * Handles voting results and reports
 */
class ReportController extends Controller
{
    private Vote $voteModel;
    private Voter $voterModel;
    private Candidate $candidateModel;

    public function __construct()
    {
        $this->voteModel = new Vote();
        $this->voterModel = new Voter();
        $this->candidateModel = new Candidate();
    }

    /**
     * Main results page
     */
    public function index(): void
    {
        $this->requireAdmin();

        $positions = $this->voteModel->getPositionColumns();
        $results = [];

        foreach ($positions as $column => $title) {
            $results[$title] = $this->voteModel->getStockVotesByPosition($title);
        }

        $winners = $this->voteModel->getStockWinners();
        $totalVotes = $this->voteModel->getTotalVotes();
        $totalVoters = $this->voterModel->countAll();
        $participationRate = $totalVoters > 0 ? round(($totalVotes / $totalVoters) * 100, 1) : 0;

        $this->view('reports/index', [
            'pageTitle' => 'Voting Results',
            'results' => $results,
            'winners' => $winners,
            'totalVotes' => $totalVotes,
            'totalVoters' => $totalVoters,
            'participationRate' => $participationRate,
            'csrf_token' => $this->generateCsrf()
        ]);
    }

    /**
     * Results by position
     */
    public function byPosition(string $position): void
    {
        $this->requireAdmin();

        $votes = $this->voteModel->getVotesByPosition($position);

        $this->json([
            'position' => $position,
            'results' => $votes
        ]);
    }

    /**
     * Export results to CSV
     */
    public function export(): void
    {
        $this->requireAdmin();

        $votes = $this->voteModel->getAllVotesForExport();

        // Set headers for CSV download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="voting_results_' . date('Y-m-d') . '.csv"');

        $output = fopen('php://output', 'w');

        // Header row
        fputcsv($output, [
            'School ID',
            'President',
            'Vice President',
            'Secretary',
            'Treasurer',
            'Auditor',
            'Representative',
            'Vote Time',
            'Status',
            'Created At'
        ]);

        // Data rows
        foreach ($votes as $vote) {
            fputcsv($output, [
                $vote['schoolID'],
                $vote['president'],
                $vote['vice_pres'],
                $vote['secretary'],
                $vote['treasurer'],
                $vote['auditor'],
                $vote['representative'],
                $vote['vote_time'],
                $vote['vote_status'],
                $vote['created_at']
            ]);
        }

        fclose($output);
        exit;
    }
}
