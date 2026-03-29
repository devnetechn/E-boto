<div class="container" style="padding-top: 20px;">
    <h4 class="text-center">All Voters (Searchable)</h4>

    <!-- Search -->
    <div class="row">
        <div class="col-md-6 col-md-offset-3">
            <input type="text" id="searchInput" class="form-control" placeholder="Search by any detail..." style="margin-bottom: 15px;">
        </div>
    </div>

    <!-- Voters Table -->
    <form id="bulkDeleteForm" method="POST" action="<?= APP_URL ?>/admin/voters/bulk-delete"
          onsubmit="return confirm('Delete selected voters?');">
        <input type="hidden" name="_token" value="<?= $csrf_token ?>">

        <div class="table-responsive">
            <div class="text-right" style="margin-bottom: 10px;">
                <button type="submit" class="btn btn-danger">Delete Selected</button>
                <a href="<?= APP_URL ?>/admin/voters/upload" class="btn btn-success">Add Voters</a>
                <button type="button" id="exportVotersExcel" class="btn btn-info">Export to Excel</button>
                <button type="button" id="exportVotersCsv" class="btn btn-default">Export to CSV</button>
            </div>

            <table class="table table-bordered table-hover" id="votersTable">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="checkAll"></th>
                        <th>School ID</th>
                        <th>Full Name</th>
                        <th>Course</th>
                        <th>Year</th>
                        <th>Stocks</th>
                        <th>Status</th>
                        <th>Department</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($voters as $voter): ?>
                        <tr class="main-row">
                            <td>
                                <input type="checkbox" class="voterCheckbox" name="voters[]"
                                       value="<?= htmlspecialchars($voter['schoolID']) ?>|<?= htmlspecialchars($voter['department']) ?>">
                            </td>
                            <td><?= htmlspecialchars($voter['schoolID']) ?></td>
                            <td><?= htmlspecialchars($voter['full_name']) ?></td>
                            <td><?= htmlspecialchars($voter['course'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($voter['year'] ?? '-') ?></td>
                            <td><span class="label label-info"><?= (int)($voter['max_stocks'] ?? 1) ?></span></td>
                            <td>
                                <?php $labelClass = ($voter['vote_status'] === 'Voted') ? 'success' : 'default'; ?>
                                <span class="label label-<?= $labelClass ?>"><?= $voter['vote_status'] ?></span>
                            </td>
                            <td><?= htmlspecialchars($voter['department']) ?></td>
                            <td>
                                <button type="button" class="btn btn-info btn-sm editBtn"
                                        data-id="<?= htmlspecialchars($voter['schoolID']) ?>"
                                        data-name="<?= htmlspecialchars($voter['full_name']) ?>"
                                        data-course="<?= htmlspecialchars($voter['course'] ?? '') ?>"
                                        data-year="<?= htmlspecialchars($voter['year'] ?? '') ?>"
                                        data-dept="<?= htmlspecialchars($voter['department']) ?>"
                                        data-stocks="<?= (int)($voter['max_stocks'] ?? 1) ?>">
                                    Edit
                                </button>
                                <form method="POST" action="<?= APP_URL ?>/admin/voters/delete/<?= urlencode($voter['schoolID']) ?>"
                                      style="display: inline;" onsubmit="return confirm('Delete this voter?');">
                                    <input type="hidden" name="_token" value="<?= $csrf_token ?>">
                                    <input type="hidden" name="department" value="<?= htmlspecialchars($voter['department']) ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </form>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Edit Voter Info</h4>
            </div>
            <form id="editVoterForm" method="POST" action="<?= APP_URL ?>/admin/voters/update">
                <input type="hidden" name="_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="originalID" id="originalSchoolID">
                <input type="hidden" name="department" id="editDepartment">
                <div class="modal-body">
                    <div class="form-group">
                        <label>School ID</label>
                        <input type="text" class="form-control" name="schoolID" id="editSchoolID">
                    </div>
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" class="form-control" name="full_name" id="editFullName">
                    </div>
                    <div class="form-group">
                        <label>Course</label>
                        <input type="text" class="form-control" name="course" id="editCourse">
                    </div>
                    <div class="form-group">
                        <label>Year</label>
                        <input type="text" class="form-control" name="year" id="editYear">
                    </div>
                    <div class="form-group">
                        <label>Max Stocks</label>
                        <input type="number" class="form-control" name="max_stocks" id="editMaxStocks" min="1" value="1">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Save Changes</button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Wait for jQuery to be available
    var checkJQuery = setInterval(function() {
        if (typeof $ !== 'undefined') {
            clearInterval(checkJQuery);
            initVotersPage();
        }
    }, 50);
});

function initVotersPage() {
    var rows = $("#votersTable tbody tr.main-row");
    var limit = 10;

    // Initial state: show first 10 only
    function applyLimit() {
        rows.each(function(index) {
            if (index >= limit) {
                $(this).addClass('hidden-row');
            } else {
                $(this).removeClass('hidden-row');
            }
        });
    }
    applyLimit();

    function debounce(fn, delay) {
        var timer;
        return function() {
            var args = arguments;
            var context = this;
            clearTimeout(timer);
            timer = setTimeout(function() { fn.apply(context, args); }, delay);
        };
    }

    $("#searchInput").on("keyup", debounce(function() {
        var value = $(this).val().toLowerCase().trim();

        if (value === "") {
            // No search - reset to show first 10
            rows.removeClass('hidden-row');
            applyLimit();
        } else {
            // Searching - show all matches, no limit
            rows.each(function() {
                var row = $(this);
                var text = row.text().toLowerCase();
                if (text.indexOf(value) > -1) {
                    row.removeClass('hidden-row');
                } else {
                    row.addClass('hidden-row');
                }
            });
        }
    }, 200));

    // Edit button click
    $(".editBtn").click(function() {
        var btn = $(this);
        $("#originalSchoolID").val(btn.data('id'));
        $("#editSchoolID").val(btn.data('id'));
        $("#editFullName").val(btn.data('name'));
        $("#editCourse").val(btn.data('course'));
        $("#editYear").val(btn.data('year'));
        $("#editDepartment").val(btn.data('dept'));
        $("#editMaxStocks").val(btn.data('stocks') || 1);
        $("#editModal").modal("show");
    });

    // Check all checkbox
    $("#checkAll").click(function() {
        $(".voterCheckbox").prop('checked', this.checked);
    });

    // Export voters to Excel
    $("#exportVotersExcel").click(function() {
        var voterData = [];
        rows.each(function() {
            var cells = $(this).find('td');
            voterData.push({
                'School ID': cells.eq(1).text().trim(),
                'Full Name': cells.eq(2).text().trim(),
                'Course': cells.eq(3).text().trim(),
                'Year': cells.eq(4).text().trim(),
                'Max Stocks': cells.eq(5).text().trim(),
                'Status': cells.eq(6).text().trim(),
                'Department': cells.eq(7).text().trim()
            });
        });

        if (typeof XLSX === 'undefined') {
            // Load XLSX library dynamically
            var script = document.createElement('script');
            script.src = 'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js';
            script.onload = function() { exportExcel(voterData); };
            document.head.appendChild(script);
        } else {
            exportExcel(voterData);
        }
    });

    function exportExcel(voterData) {
        var wb = XLSX.utils.book_new();
        var ws = XLSX.utils.json_to_sheet(voterData);
        XLSX.utils.book_append_sheet(wb, ws, "Voters");
        XLSX.writeFile(wb, "voters_list_<?= date('Y-m-d') ?>.xlsx");
    }

    // Export voters to CSV
    $("#exportVotersCsv").click(function() {
        var csv = 'School ID,Full Name,Course,Year,Max Stocks,Status,Department\n';
        rows.each(function() {
            var cells = $(this).find('td');
            csv += '"' + cells.eq(1).text().trim() + '",';
            csv += '"' + cells.eq(2).text().trim() + '",';
            csv += '"' + cells.eq(3).text().trim() + '",';
            csv += '"' + cells.eq(4).text().trim() + '",';
            csv += '"' + cells.eq(5).text().trim() + '",';
            csv += '"' + cells.eq(6).text().trim() + '",';
            csv += '"' + cells.eq(7).text().trim() + '"\n';
        });

        var blob = new Blob([csv], { type: 'text/csv' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'voters_list_<?= date('Y-m-d') ?>.csv';
        a.click();
        URL.revokeObjectURL(url);
    });
}
</script>
