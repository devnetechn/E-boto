<div class="upload-page" style="padding: 20px;">
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <h4>Upload Voters from File</h4>
                <p class="text-muted">Import voters using Excel or CSV file</p>

                <form action="<?= APP_URL ?>/admin/voters/upload" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="_token" value="<?= $csrf_token ?>">

                    <div class="form-group">
                        <label>Department</label>
                        <select name="department" class="form-control" required>
                            <option value="">-- Select Department --</option>
                            <option value="voters_elementary">Elementary</option>
                            <option value="voters_jhs">JHS</option>
                            <option value="voters_shs">SHS</option>
                            <option value="voters_college">College</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Choose File (.xlsx, .xls, .csv)</label>
                        <input type="file" name="import_file" class="form-control" accept=".xlsx,.xls,.csv" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Upload File</button>
                </form>

                <div class="format-info">
                    <strong>Required Format:</strong>
                    <code>schoolID, password, status, full_name, course, year, max_stocks</code>
                    <br><small class="text-muted">status: 1 = can vote, 0 = already voted | max_stocks: optional (default 1)</small>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <h4>Add Single Voter</h4>
                <p class="text-muted">Manually add one voter</p>

                <form action="<?= APP_URL ?>/admin/voters/store" method="POST">
                    <input type="hidden" name="_token" value="<?= $csrf_token ?>">

                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>School ID</label>
                                <input type="text" name="schoolID" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Password</label>
                                <input type="text" name="password" class="form-control" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>

                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Course</label>
                                <input type="text" name="course" class="form-control">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Year</label>
                                <input type="text" name="year" class="form-control">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label>Department</label>
                                <select name="department" class="form-control" required>
                                    <option value="">-- Select --</option>
                                    <option value="voters_elementary">Elementary</option>
                                    <option value="voters_jhs">JHS</option>
                                    <option value="voters_shs">SHS</option>
                                    <option value="voters_college">College</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="1" selected>Can Vote</option>
                                    <option value="0">Already Voted</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label>Max Stocks</label>
                                <input type="number" name="max_stocks" class="form-control" min="1" value="1">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-success btn-block">Add Voter</button>
                </form>
            </div>
        </div>
    </div>

    <div class="text-center" style="margin-top: 10px;">
        <a href="<?= APP_URL ?>/admin/voters" class="btn btn-default">Back to Voters List</a>
    </div>
</div>
