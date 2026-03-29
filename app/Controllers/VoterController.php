<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Voter;

/**
 * VoterController
 * Handles voter management and import
 */
class VoterController extends Controller
{
    private Voter $voterModel;

    public function __construct()
    {
        $this->voterModel = new Voter();
    }

    /**
     * List all voters
     */
    public function index(): void
    {
        $this->requireStaff();

        $selectedDept = $this->get('dept', '');
        $voters = $this->voterModel->getAllWithStatus($selectedDept ?: null);

        $this->view('voters/index', [
            'pageTitle' => 'Voters',
            'voters' => $voters,
            'selectedDept' => $selectedDept,
            'csrf_token' => $this->generateCsrf()
        ]);
    }

    /**
     * Show upload form
     */
    public function showUpload(): void
    {
        $this->requireStaff();

        $this->view('voters/upload', [
            'pageTitle' => 'Upload Voters',
            'csrf_token' => $this->generateCsrf()
        ]);
    }

    /**
     * Handle file upload
     */
    public function upload(): void
    {
        $this->requireStaff();

        $department = $this->post('department');

        if (!$department || !in_array($department, ['voters_elementary', 'voters_jhs', 'voters_shs', 'voters_college'])) {
            $this->setFlash('error', 'Invalid department selected.');
            $this->redirect('/admin/voters/upload');
            return;
        }

        if (!isset($_FILES['import_file']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK) {
            $this->setFlash('error', 'Please select a valid file to upload.');
            $this->redirect('/admin/voters/upload');
            return;
        }

        $file = $_FILES['import_file'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($extension, ['xls', 'xlsx', 'csv'])) {
            $this->setFlash('error', 'Invalid file type. Please upload Excel or CSV only.');
            $this->redirect('/admin/voters/upload');
            return;
        }

        // Check if PhpSpreadsheet is available
        $autoloadPath = APP_ROOT . '/vendor/autoload.php';
        if (!file_exists($autoloadPath)) {
            $this->setFlash('error', 'PhpSpreadsheet library not installed. Please run: composer require phpoffice/phpspreadsheet');
            $this->redirect('/admin/voters/upload');
            return;
        }

        require_once $autoloadPath;

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file['tmp_name']);
            $data = $spreadsheet->getActiveSheet()->toArray();

            $insertedCount = 0;
            $skippedCount = 0;

            // Skip header row (start from index 1)
            for ($i = 1; $i < count($data); $i++) {
                $row = $data[$i];

                $schoolID = trim($row[0] ?? '');
                $password = trim($row[1] ?? '');
                $status = isset($row[2]) && trim($row[2]) === '1' ? 1 : 1; // Default to can vote
                $fullName = trim($row[3] ?? '');
                $course = trim($row[4] ?? '');
                $year = trim($row[5] ?? '');
                $maxStocks = !empty($row[6]) ? max(1, (int) trim($row[6])) : 1;

                if (empty($schoolID) || empty($password)) {
                    $skippedCount++;
                    continue;
                }

                // Check for duplicates
                if ($this->voterModel->existsInTable($department, $schoolID)) {
                    $skippedCount++;
                    continue;
                }

                // Insert voter
                $this->voterModel->createVoter($department, [
                    'schoolID' => $schoolID,
                    'password' => $password,
                    'status' => $status,
                    'full_name' => $fullName,
                    'course' => $course,
                    'year' => $year,
                    'max_stocks' => $maxStocks
                ]);

                $insertedCount++;
            }

            $this->setFlash('success', "Upload complete. Inserted: {$insertedCount}, Skipped: {$skippedCount}");
        } catch (\Exception $e) {
            $this->setFlash('error', 'Error processing file: ' . $e->getMessage());
        }

        $this->redirect('/admin/voters/upload');
    }

    /**
     * Show create form
     */
    public function create(): void
    {
        $this->requireStaff();

        $this->view('voters/form', [
            'pageTitle' => 'Add Voter',
            'csrf_token' => $this->generateCsrf()
        ]);
    }

    /**
     * Store new voter (manual insert)
     */
    public function store(): void
    {
        $this->requireStaff();

        $department = $this->post('department');
        $schoolID = trim($this->post('schoolID', ''));
        $password = trim($this->post('password', ''));
        $fullName = trim($this->post('full_name', ''));
        $course = trim($this->post('course', ''));
        $year = trim($this->post('year', ''));
        $status = (int) $this->post('status', 1);
        $maxStocks = max(1, (int) $this->post('max_stocks', 1));

        if (empty($department) || empty($schoolID) || empty($password)) {
            $this->setFlash('error', 'Please fill in all required fields.');
            $this->redirect('/admin/voters/upload');
            return;
        }

        // Check for duplicates
        if ($this->voterModel->existsInTable($department, $schoolID)) {
            $this->setFlash('error', 'School ID already exists in this department.');
            $this->redirect('/admin/voters/upload');
            return;
        }

        $this->voterModel->createVoter($department, [
            'schoolID' => $schoolID,
            'password' => $password,
            'status' => $status,
            'full_name' => $fullName,
            'course' => $course,
            'year' => $year,
            'max_stocks' => $maxStocks
        ]);

        $this->setFlash('success', 'Voter added successfully!');
        $this->redirect('/admin/voters');
    }

    /**
     * Delete voter
     */
    public function delete(string $schoolID): void
    {
        $this->requireStaff();

        $department = $this->post('department');
        $schoolID = urldecode($schoolID);

        // Get table from department display name
        $tableMap = [
            'College' => 'voters_college',
            'Senior High' => 'voters_shs',
            'Junior High' => 'voters_jhs',
            'Elementary' => 'voters_elementary'
        ];

        $table = $tableMap[$department] ?? null;

        if ($table) {
            $this->voterModel->deleteVoter($table, $schoolID);
            $this->setFlash('success', 'Voter deleted successfully.');
        } else {
            $this->setFlash('error', 'Invalid department.');
        }

        $this->redirect('/admin/voters');
    }

    /**
     * Bulk delete voters
     */
    public function bulkDelete(): void
    {
        $this->requireStaff();

        $voters = $this->post('voters');

        if (empty($voters) || !is_array($voters)) {
            $this->setFlash('error', 'No voters selected.');
            $this->redirect('/admin/voters');
            return;
        }

        $deleted = $this->voterModel->bulkDelete($voters);

        $this->setFlash('success', "{$deleted} voter(s) deleted successfully.");
        $this->redirect('/admin/voters');
    }

    /**
     * Update voter (AJAX)
     */
    public function update(): void
    {
        $this->requireStaff();

        $originalID = $this->post('originalID');
        $newID = $this->post('schoolID');
        $fullName = $this->post('full_name');
        $course = $this->post('course', '');
        $year = $this->post('year', '');
        $department = $this->post('department');
        $maxStocks = $this->post('max_stocks', null);

        // Get table from department
        $tableMap = [
            'College' => 'voters_college',
            'Senior High' => 'voters_shs',
            'Junior High' => 'voters_jhs',
            'Elementary' => 'voters_elementary'
        ];

        $table = $tableMap[$department] ?? null;

        if (!$table) {
            $this->setFlash('error', 'Invalid department.');
            $this->redirect('/admin/voters');
            return;
        }

        $updateData = [
            'schoolID' => $newID,
            'full_name' => $fullName,
            'course' => $course,
            'year' => $year
        ];
        if ($maxStocks !== null) {
            $updateData['max_stocks'] = max(1, (int) $maxStocks);
        }

        $success = $this->voterModel->updateVoter($table, $originalID, $updateData);

        if ($success) {
            $this->setFlash('success', 'Voter updated successfully.');
        } else {
            $this->setFlash('error', 'Failed to update voter.');
        }

        $this->redirect('/admin/voters');
    }
}
