<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Candidate;

/**
 * CandidateController
 * Handles candidate CRUD operations
 */
class CandidateController extends Controller
{
    private Candidate $candidateModel;

    public function __construct()
    {
        $this->candidateModel = new Candidate();
    }

    /**
     * List all candidates
     */
    public function index(): void
    {
        $this->requireAdmin();

        $candidates = $this->candidateModel->all();

        $this->view('candidates/index', [
            'pageTitle' => 'Manage Candidates',
            'candidates' => $candidates,
            'csrf_token' => $this->generateCsrf()
        ]);
    }

    /**
     * Show create form
     */
    public function create(): void
    {
        $this->requireAdmin();

        $this->view('candidates/form', [
            'pageTitle' => 'Add Candidate',
            'candidate' => null,
            'csrf_token' => $this->generateCsrf()
        ]);
    }

    /**
     * Store new candidate
     */
    public function store(): void
    {
        $this->requireAdmin();

        $data = [
            'position' => $this->post('position'),
            'party' => $this->post('party'),
            'fname' => $this->post('fname'),
            'mname' => $this->post('mname', ''),
            'lname' => $this->post('lname'),
            'gender' => $this->post('gender'),
            'year' => $this->post('year', ''),
            'platform' => $this->post('platform', ''),
            'reason' => $this->post('reason', ''),
            'department' => $this->post('department', 'SHS')
        ];

        // Handle photo upload
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $photo = $this->handlePhotoUpload($_FILES['photo']);
            if ($photo) {
                $data['photo'] = $photo;
            }
        }

        $this->candidateModel->createCandidate($data);

        $this->setFlash('success', 'Candidate added successfully!');
        $this->redirect('/admin/candidates');
    }

    /**
     * Show edit form
     */
    public function edit(string $id): void
    {
        $this->requireAdmin();

        $candidate = $this->candidateModel->find((int) $id);

        if (!$candidate) {
            $this->setFlash('error', 'Candidate not found.');
            $this->redirect('/admin/candidates');
            return;
        }

        $this->view('candidates/form', [
            'pageTitle' => 'Edit Candidate',
            'candidate' => $candidate,
            'csrf_token' => $this->generateCsrf()
        ]);
    }

    /**
     * Update candidate
     */
    public function update(string $id): void
    {
        $this->requireAdmin();

        $candidate = $this->candidateModel->find((int) $id);

        if (!$candidate) {
            $this->setFlash('error', 'Candidate not found.');
            $this->redirect('/admin/candidates');
            return;
        }

        $data = [
            'position' => $this->post('position'),
            'party' => $this->post('party'),
            'fname' => $this->post('fname'),
            'mname' => $this->post('mname', ''),
            'lname' => $this->post('lname'),
            'gender' => $this->post('gender'),
            'year' => $this->post('year', ''),
            'platform' => $this->post('platform', ''),
            'reason' => $this->post('reason', '')
        ];

        // Handle photo upload
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $photo = $this->handlePhotoUpload($_FILES['photo']);
            if ($photo) {
                // Delete old photo
                if (!empty($candidate['photo'])) {
                    $oldPath = APP_ROOT . '/public/candidate/' . $candidate['photo'];
                    if (file_exists($oldPath)) {
                        unlink($oldPath);
                    }
                }
                $data['photo'] = $photo;
            }
        }

        $this->candidateModel->updateCandidate((int) $id, $data);

        $this->setFlash('success', 'Candidate updated successfully!');
        $this->redirect('/admin/candidates');
    }

    /**
     * Delete candidate
     */
    public function delete(string $id): void
    {
        $this->requireAdmin();

        $photo = $this->candidateModel->deleteCandidate((int) $id);

        // Delete photo file
        if ($photo) {
            $photoPath = APP_ROOT . '/public/candidate/' . $photo;
            if (file_exists($photoPath)) {
                unlink($photoPath);
            }
        }

        $this->setFlash('success', 'Candidate deleted successfully!');
        $this->redirect('/admin/candidates');
    }

    /**
     * Handle photo upload
     */
    private function handlePhotoUpload(array $file): ?string
    {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $maxSize = 5 * 1024 * 1024; // 5MB

        if (!in_array($file['type'], $allowedTypes)) {
            return null;
        }

        if ($file['size'] > $maxSize) {
            return null;
        }

        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('candidate_') . '.' . $extension;
        $uploadPath = APP_ROOT . '/public/candidate/' . $filename;

        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            return $filename;
        }

        return null;
    }
}
