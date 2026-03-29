<?php
namespace App\Models;

use App\Core\Model;

/**
 * Vote Model
 * Handles vote recording and tallying
 */
class Vote extends Model
{
    protected string $table = 'score';
    protected string $primaryKey = 'id';

    // Position columns in the score table
    private array $positionColumns = [
        'president' => 'President',
        'vice_pres' => 'Vice President',
        'secretary' => 'Secretary',
        'treasurer' => 'Treasurer',
        'auditor' => 'Auditor',
        'representative' => 'Representative'
    ];

    /**
     * Submit stock votes to score_stocks table
     */
    public function submitStockVotes(string $schoolID, array $stockVotes): bool
    {
        foreach ($stockVotes as $vote) {
            if (!empty($vote['candidate']) && (int)$vote['stocks'] > 0) {
                $sql = "INSERT INTO score_stocks (schoolID, position, candidate_name, stocks) VALUES (?, ?, ?, ?)";
                $this->db->query($sql, [
                    $schoolID,
                    $vote['position'],
                    $vote['candidate'],
                    (int) $vote['stocks']
                ]);
            }
        }
        return true;
    }

    /**
     * Get stock votes by position (SUM of stocks)
     */
    public function getStockVotesByPosition(string $position): array
    {
        $sql = "SELECT candidate_name as candidate, SUM(stocks) as votes
                FROM score_stocks
                WHERE position = ?
                GROUP BY candidate_name
                ORDER BY votes DESC";

        return $this->db->fetchAll($sql, [$position]);
    }

    /**
     * Get overall stock votes (all positions combined, SUM of stocks)
     */
    public function getOverallStockVotes(): array
    {
        $sql = "SELECT candidate_name as candidate, SUM(stocks) as votes
                FROM score_stocks
                GROUP BY candidate_name
                ORDER BY votes DESC";

        $results = $this->db->fetchAll($sql);
        $overallResults = [];
        foreach ($results as $row) {
            $overallResults[$row['candidate']] = (int) $row['votes'];
        }
        return $overallResults;
    }

    /**
     * Get stock winners per position
     */
    public function getStockWinners(): array
    {
        $winners = [];
        foreach ($this->positionColumns as $column => $title) {
            $sql = "SELECT candidate_name as candidate, SUM(stocks) as votes
                    FROM score_stocks
                    WHERE position = ?
                    GROUP BY candidate_name
                    ORDER BY votes DESC
                    LIMIT 1";

            $result = $this->db->fetch($sql, [$title]);

            if ($result) {
                $photo = $this->getCandidatePhoto($result['candidate']);
                $winners[$title] = [
                    'candidate' => $result['candidate'],
                    'votes' => (int) $result['votes'],
                    'photo' => $photo
                ];
            }
        }
        return $winners;
    }

    /**
     * Get total stocks cast
     */
    public function getTotalStocks(): int
    {
        $sql = "SELECT COALESCE(SUM(stocks), 0) as total FROM score_stocks";
        $result = $this->db->fetch($sql);
        return (int) ($result['total'] ?? 0);
    }

    /**
     * Get stock votes for a specific voter
     */
    public function getStockVotesBySchoolID(string $schoolID): array
    {
        $sql = "SELECT position, candidate_name, stocks FROM score_stocks WHERE schoolID = ?";
        return $this->db->fetchAll($sql, [$schoolID]);
    }

    /**
     * Reset all stock votes
     */
    public function resetAllStockVotes(): bool
    {
        $sql = "DELETE FROM score_stocks";
        $this->db->query($sql);
        return true;
    }

    /**
     * Auto-create score_stocks table if missing
     */
    public static function createStockTable(): void
    {
        $db = \App\Core\Database::getInstance();
        $db->query("CREATE TABLE IF NOT EXISTS `score_stocks` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `schoolID` varchar(50) NOT NULL,
            `position` varchar(100) NOT NULL,
            `candidate_name` varchar(255) NOT NULL,
            `stocks` int(11) NOT NULL DEFAULT 1,
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_schoolID` (`schoolID`),
            KEY `idx_position` (`position`),
            KEY `idx_candidate` (`candidate_name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    /**
     * Check if voter has already voted
     */
    public function hasVoted(string $schoolID): bool
    {
        $sql = "SELECT 1 FROM {$this->table} WHERE schoolID = ? LIMIT 1";
        return $this->db->fetch($sql, [$schoolID]) !== null;
    }

    /**
     * Get vote record by school ID
     */
    public function getBySchoolID(string $schoolID): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE schoolID = ?";
        return $this->db->fetch($sql, [$schoolID]);
    }

    /**
     * Submit a vote
     */
    public function submitVote(string $schoolID, array $votes): bool
    {
        // Double-check user hasn't voted
        if ($this->hasVoted($schoolID)) {
            return false;
        }

        date_default_timezone_set('Asia/Manila');
        $voteTime = date("F j, Y | h:i A");

        $sql = "INSERT INTO {$this->table}
                (schoolID, president, vice_pres, secretary, treasurer, auditor, representative, vote_time, vote_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'submitted')";

        $this->db->query($sql, [
            $schoolID,
            $votes['president'] ?? '',
            $votes['vice_pres'] ?? '',
            $votes['secretary'] ?? '',
            $votes['treasurer'] ?? '',
            $votes['auditor'] ?? '',
            $votes['representative'] ?? '',
            $voteTime
        ]);

        return true;
    }

    /**
     * Save vote (not yet final submitted)
     */
    public function saveVote(string $schoolID, array $votes): bool
    {
        date_default_timezone_set('Asia/Manila');
        $voteTime = date("F j, Y | h:i A");

        $sql = "INSERT INTO {$this->table}
                (schoolID, president, vice_pres, secretary, treasurer, auditor, representative, vote_time, vote_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'saved')";

        $this->db->query($sql, [
            $schoolID,
            $votes['president'] ?? '',
            $votes['vice_pres'] ?? '',
            $votes['secretary'] ?? '',
            $votes['treasurer'] ?? '',
            $votes['auditor'] ?? '',
            $votes['representative'] ?? '',
            $voteTime
        ]);

        return true;
    }

    /**
     * Finalize saved vote
     */
    public function finalizeVote(string $schoolID): bool
    {
        $sql = "UPDATE {$this->table} SET vote_status = 'submitted' WHERE schoolID = ?";
        $stmt = $this->db->query($sql, [$schoolID]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Get vote status
     */
    public function getVoteStatus(string $schoolID): ?string
    {
        $vote = $this->getBySchoolID($schoolID);
        return $vote['vote_status'] ?? null;
    }

    /**
     * Get vote counts by position
     */
    public function getVotesByPosition(string $position): array
    {
        $column = array_search($position, $this->positionColumns);
        if (!$column) {
            $column = strtolower(str_replace(' ', '_', $position));
        }

        $sql = "SELECT `{$column}` as candidate, COUNT(*) as votes
                FROM {$this->table}
                WHERE `{$column}` != '' AND `{$column}` IS NOT NULL
                GROUP BY `{$column}`
                ORDER BY votes DESC";

        return $this->db->fetchAll($sql);
    }

    /**
     * Get overall vote counts (all positions combined)
     */
    public function getOverallVotes(): array
    {
        $overallResults = [];

        foreach (array_keys($this->positionColumns) as $column) {
            $sql = "SELECT `{$column}` as candidate, COUNT(*) as votes
                    FROM {$this->table}
                    WHERE `{$column}` != '' AND `{$column}` IS NOT NULL
                    GROUP BY `{$column}`";

            $results = $this->db->fetchAll($sql);

            foreach ($results as $row) {
                $candidate = $row['candidate'];
                if (!isset($overallResults[$candidate])) {
                    $overallResults[$candidate] = 0;
                }
                $overallResults[$candidate] += (int) $row['votes'];
            }
        }

        arsort($overallResults);
        return $overallResults;
    }

    /**
     * Get time series voting activity (hourly)
     */
    public function getVotingTimeSeries(): array
    {
        $sql = "SELECT HOUR(created_at) as hour, COUNT(*) as count
                FROM {$this->table}
                GROUP BY hour
                ORDER BY hour";

        $results = $this->db->fetchAll($sql);

        $labels = [];
        $counts = [];

        foreach ($results as $row) {
            $labels[] = sprintf("%02d:00", $row['hour']);
            $counts[] = (int) $row['count'];
        }

        return ['labels' => $labels, 'counts' => $counts];
    }

    /**
     * Get total votes cast
     */
    public function getTotalVotes(): int
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";
        $result = $this->db->fetch($sql);
        return (int) ($result['count'] ?? 0);
    }

    /**
     * Get position columns
     */
    public function getPositionColumns(): array
    {
        return $this->positionColumns;
    }

    /**
     * Reset all votes
     */
    public function resetAllVotes(): bool
    {
        $sql = "DELETE FROM {$this->table}";
        $this->db->query($sql);
        return true;
    }

    /**
     * Get all votes for export
     */
    public function getAllVotesForExport(): array
    {
        $sql = "SELECT schoolID, president, vice_pres, secretary, treasurer, auditor, representative,
                       vote_time, vote_status, created_at
                FROM {$this->table}
                ORDER BY created_at DESC";

        return $this->db->fetchAll($sql);
    }

    /**
     * Get all school IDs that have voted (for lookup)
     */
    public function getVotedSchoolIDs(): array
    {
        $sql = "SELECT schoolID FROM {$this->table}";
        $results = $this->db->fetchAll($sql);

        $lookup = [];
        foreach ($results as $row) {
            $lookup[$row['schoolID']] = true;
        }

        return $lookup;
    }

    /**
     * Get winning candidates per position
     */
    public function getWinners(): array
    {
        $winners = [];

        foreach ($this->positionColumns as $column => $title) {
            $sql = "SELECT `{$column}` as candidate, COUNT(*) as votes
                    FROM {$this->table}
                    WHERE `{$column}` != '' AND `{$column}` IS NOT NULL
                    GROUP BY `{$column}`
                    ORDER BY votes DESC
                    LIMIT 1";

            $result = $this->db->fetch($sql);

            if ($result) {
                // Try to get photo from candidate table
                $photo = $this->getCandidatePhoto($result['candidate']);

                $winners[$title] = [
                    'candidate' => $result['candidate'],
                    'votes' => (int) $result['votes'],
                    'photo' => $photo
                ];
            }
        }

        return $winners;
    }

    /**
     * Get candidate photo by name
     */
    private function getCandidatePhoto(string $candidateName): ?string
    {
        $sql = "SELECT photo FROM candidate WHERE CONCAT(fname, ' ', IFNULL(mname, ''), ' ', lname) LIKE ?
                OR CONCAT(fname, ' ', lname) LIKE ? LIMIT 1";
        $result = $this->db->fetch($sql, ["%{$candidateName}%", "%{$candidateName}%"]);
        return $result['photo'] ?? null;
    }
}
