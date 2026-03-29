<div class="candidates-page" style="padding: 20px;">
    <!-- Page Header -->
    <div class="page-header">
        <h2><i class="glyphicon glyphicon-user"></i> Candidate Management</h2>
        <p class="text-muted">Add, edit, or remove candidates for the election</p>
    </div>

    <!-- Add Candidate -->
    <div class="card">
        <div class="add-section">
            <div class="dropdown" style="display: inline-block;">
                <button class="btn btn-success dropdown-toggle" type="button" data-toggle="dropdown">
                    <i class="glyphicon glyphicon-plus"></i> Add New Candidate <span class="caret"></span>
                </button>
                <ul class="dropdown-menu">
                    <li><a href="#" onclick="openAddModal('Elementary'); return false;">Elementary</a></li>
                    <li><a href="#" onclick="openAddModal('JHS'); return false;">JHS</a></li>
                    <li><a href="#" onclick="openAddModal('SHS'); return false;">SHS</a></li>
                    <li><a href="#" onclick="openAddModal('College'); return false;">College</a></li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Filter by Department -->
    <div class="card">
        <div class="filter-section">
            <label><i class="glyphicon glyphicon-filter"></i> Filter by Department:</label>
            <select id="deptFilter" class="form-control" style="width: 200px; display: inline-block; margin-left: 10px;" onchange="filterTable()">
                <option value="">All Departments</option>
                <option value="Elementary">Elementary</option>
                <option value="JHS">JHS</option>
                <option value="SHS">SHS</option>
                <option value="College">College</option>
            </select>
            <span class="badge" style="margin-left: 15px; background: #667eea; font-size: 14px;">
                Total: <?= count($candidates) ?> candidates
            </span>
        </div>
    </div>

    <!-- Candidate List -->
    <div class="card">
        <h4><i class="glyphicon glyphicon-list"></i> Candidate List</h4>

        <?php if (empty($candidates)): ?>
            <div class="empty-state">
                <i class="glyphicon glyphicon-inbox"></i>
                <p>No candidates added yet.</p>
                <p class="text-muted">Click on a department button above to add candidates.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="candidateTable">
                    <thead>
                        <tr>
                            <th width="80">Photo</th>
                            <th>Full Name</th>
                            <th>Position</th>
                            <th>Party</th>
                            <th>Department</th>
                            <th>Gender</th>
                            <th width="150">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($candidates as $index => $candidate): ?>
                            <tr data-dept="<?= htmlspecialchars($candidate['department']) ?>">
                                <td>
                                    <img src="<?= APP_URL ?>/candidate/<?= htmlspecialchars($candidate['photo'] ?? 'default.png') ?>"
                                         class="candidate-photo"
                                         onerror="this.src='<?= APP_URL ?>/images/default-avatar.png'">
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($candidate['fname'] . ' ' . ($candidate['mname'] ? $candidate['mname'][0] . '. ' : '') . $candidate['lname']) ?></strong>
                                    <?php if ($candidate['year']): ?>
                                        <br><small class="text-muted"><?= htmlspecialchars($candidate['year']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><span class="position-badge"><?= htmlspecialchars($candidate['position']) ?></span></td>
                                <td><?= htmlspecialchars($candidate['party']) ?></td>
                                <td><span class="dept-badge dept-<?= strtolower($candidate['department']) ?>"><?= htmlspecialchars($candidate['department']) ?></span></td>
                                <td><?= htmlspecialchars($candidate['gender']) ?></td>
                                <td>
                                    <button class="btn btn-primary btn-sm" onclick="openViewModal(<?= $index ?>)" title="View Details">
                                        <i class="glyphicon glyphicon-eye-open"></i>
                                    </button>
                                    <button class="btn btn-info btn-sm" onclick="openEditModal(<?= $index ?>)" title="Edit">
                                        <i class="glyphicon glyphicon-pencil"></i>
                                    </button>
                                    <form method="POST" action="<?= APP_URL ?>/admin/candidates/delete/<?= $candidate['candidateID'] ?>"
                                          style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this candidate?')">
                                        <input type="hidden" name="_token" value="<?= $csrf_token ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" title="Delete">
                                            <i class="glyphicon glyphicon-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- View Candidate Detail Modal -->
<div class="modal fade" id="viewModal" tabindex="-1" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header view-modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="glyphicon glyphicon-user"></i> Candidate Details</h4>
            </div>
            <div class="modal-body">
                <div class="view-profile text-center">
                    <img id="view_photo" src="" class="view-photo" onerror="this.src='<?= APP_URL ?>/images/default-avatar.png'">
                    <h3 id="view_name" class="view-name"></h3>
                    <span id="view_position_badge" class="position-badge"></span>
                </div>

                <div class="view-details">
                    <div class="detail-row">
                        <span class="detail-label"><i class="glyphicon glyphicon-flag"></i> Party</span>
                        <span id="view_party" class="detail-value"></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="glyphicon glyphicon-education"></i> Department</span>
                        <span id="view_department" class="detail-value"></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="glyphicon glyphicon-calendar"></i> Year / Course</span>
                        <span id="view_year" class="detail-value"></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="glyphicon glyphicon-heart"></i> Gender</span>
                        <span id="view_gender" class="detail-value"></span>
                    </div>
                </div>

                <div id="view_platform_section" class="view-section">
                    <h5><i class="glyphicon glyphicon-bullhorn"></i> Platform</h5>
                    <p id="view_platform" class="view-text"></p>
                </div>

                <div id="view_reason_section" class="view-section">
                    <h5><i class="glyphicon glyphicon-comment"></i> Reason for Running</h5>
                    <p id="view_reason" class="view-text"></p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Add Candidate Modal -->
<div class="modal fade" id="addModal" tabindex="-1" role="dialog">
    <div class="modal-dialog">
        <form method="POST" action="<?= APP_URL ?>/admin/candidates/store" enctype="multipart/form-data" class="modal-content">
            <input type="hidden" name="_token" value="<?= $csrf_token ?>">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="glyphicon glyphicon-plus"></i> Add Candidate - <span id="departmentLabel"></span></h4>
            </div>
            <div class="modal-body">
                <input type="hidden" name="department" id="departmentInput">

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Position <span class="text-danger">*</span></label>
                            <select name="position" class="form-control" required>
                                <option value="">-- Select Position --</option>
                                <option value="PRESIDENT">President</option>
                                <option value="VICE PRESIDENT">Vice President</option>
                                <option value="SECRETARY">Secretary</option>
                                <option value="TREASURER">Treasurer</option>
                                <option value="AUDITOR">Auditor</option>
                                <option value="REPRESENTATIVE">Representative</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Party <span class="text-danger">*</span></label>
                            <input type="text" name="party" class="form-control" placeholder="e.g. Independent" required>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>First Name <span class="text-danger">*</span></label>
                            <input type="text" name="fname" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Middle Name</label>
                            <input type="text" name="mname" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Last Name <span class="text-danger">*</span></label>
                            <input type="text" name="lname" class="form-control" required>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Gender <span class="text-danger">*</span></label>
                            <select name="gender" class="form-control" required>
                                <option value="">-- Select Gender --</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Year/Course</label>
                            <input type="text" name="year" class="form-control" placeholder="e.g. Grade 6 / BSIT 3rd Year">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Platform</label>
                    <textarea name="platform" class="form-control" rows="2" placeholder="Candidate's platform/goals..."></textarea>
                </div>

                <div class="form-group">
                    <label>Photo</label>
                    <input type="file" name="photo" class="form-control" accept="image/*">
                    <small class="text-muted">Accepted formats: JPG, PNG, GIF (Max 5MB)</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success"><i class="glyphicon glyphicon-ok"></i> Save Candidate</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Candidate Modal -->
<div class="modal fade" id="editModal" tabindex="-1" role="dialog">
    <div class="modal-dialog">
        <form method="POST" id="editForm" enctype="multipart/form-data" class="modal-content">
            <input type="hidden" name="_token" value="<?= $csrf_token ?>">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="glyphicon glyphicon-pencil"></i> Edit Candidate</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Position <span class="text-danger">*</span></label>
                            <select name="position" id="edit_position" class="form-control" required>
                                <option value="PRESIDENT">President</option>
                                <option value="VICE PRESIDENT">Vice President</option>
                                <option value="SECRETARY">Secretary</option>
                                <option value="TREASURER">Treasurer</option>
                                <option value="AUDITOR">Auditor</option>
                                <option value="REPRESENTATIVE">Representative</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Party <span class="text-danger">*</span></label>
                            <input type="text" name="party" id="edit_party" class="form-control" required>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>First Name <span class="text-danger">*</span></label>
                            <input type="text" name="fname" id="edit_fname" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Middle Name</label>
                            <input type="text" name="mname" id="edit_mname" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Last Name <span class="text-danger">*</span></label>
                            <input type="text" name="lname" id="edit_lname" class="form-control" required>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Gender <span class="text-danger">*</span></label>
                            <select name="gender" id="edit_gender" class="form-control" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Year/Course</label>
                            <input type="text" name="year" id="edit_year" class="form-control">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Platform</label>
                    <textarea name="platform" id="edit_platform" class="form-control" rows="2"></textarea>
                </div>

                <div class="form-group">
                    <label>Change Photo (optional)</label>
                    <input type="file" name="photo" class="form-control" accept="image/*">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success"><i class="glyphicon glyphicon-ok"></i> Update</button>
            </div>
        </form>
    </div>
</div>


<script>
var candidatesData = <?= json_encode(array_values($candidates), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

function openViewModal(index) {
    var data = candidatesData[index];
    if (!data) return;

    var fullName = data.fname + ' ' + (data.mname ? data.mname + ' ' : '') + data.lname;
    var photoUrl = data.photo ? '<?= APP_URL ?>/candidate/' + data.photo : '<?= APP_URL ?>/images/default-avatar.png';

    document.getElementById('view_photo').src = photoUrl;
    document.getElementById('view_name').textContent = fullName;
    document.getElementById('view_position_badge').textContent = data.position;
    document.getElementById('view_party').textContent = data.party || 'N/A';
    document.getElementById('view_department').textContent = data.department || 'N/A';
    document.getElementById('view_year').textContent = data.year || 'N/A';
    document.getElementById('view_gender').textContent = data.gender || 'N/A';

    var platformSection = document.getElementById('view_platform_section');
    var reasonSection = document.getElementById('view_reason_section');

    if (data.platform && data.platform.trim()) {
        document.getElementById('view_platform').textContent = data.platform;
        platformSection.style.display = 'block';
    } else {
        platformSection.style.display = 'none';
    }

    if (data.reason && data.reason.trim()) {
        document.getElementById('view_reason').textContent = data.reason;
        reasonSection.style.display = 'block';
    } else {
        reasonSection.style.display = 'none';
    }

    $('#viewModal').modal('show');
}

function openAddModal(dept) {
    document.getElementById('departmentInput').value = dept;
    document.getElementById('departmentLabel').textContent = dept;
    $('#addModal').modal('show');
}

function openEditModal(index) {
    var data = candidatesData[index];
    if (!data) return;

    document.getElementById('editForm').action = '<?= APP_URL ?>/admin/candidates/update/' + data.candidateID;
    document.getElementById('edit_position').value = data.position;
    document.getElementById('edit_party').value = data.party;
    document.getElementById('edit_fname').value = data.fname;
    document.getElementById('edit_mname').value = data.mname || '';
    document.getElementById('edit_lname').value = data.lname;
    document.getElementById('edit_gender').value = data.gender;
    document.getElementById('edit_year').value = data.year || '';
    document.getElementById('edit_platform').value = data.platform || '';
    $('#editModal').modal('show');
}

function filterTable() {
    var filter = document.getElementById('deptFilter').value;
    var rows = document.querySelectorAll('#candidateTable tbody tr');

    rows.forEach(function(row) {
        if (!filter || row.getAttribute('data-dept') === filter) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}
</script>
