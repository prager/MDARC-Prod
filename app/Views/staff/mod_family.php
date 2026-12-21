<!-- Parent Details Modal updated -->
<div class="modal fade" id="parentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Family Details</h5>
                <button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
            <div id="parent-loading" class="text-muted">Loading…</div>
            <div id="parent-error" class="alert alert-danger d-none"></div>

            <h6 class="mt-3">Paying Member</h6>
            <div id="parent-data" class="d-none">
                <div class="row g-2 mb-3">
                <div class="col-sm-2"><strong>ID:</strong> <span id="p-id"></span></div>
                <div class="col-sm-4"><strong>Name:</strong> <span id="p-fname"></span>  <span id="p-lname"></span></div>
                <div class="col-sm-5"><strong>Email:</strong> <span id="p-email"></span></div>
                </div>

                <h6 class="mt-3">Family Members</h6>
                <div id="childrenEmpty" class="alert alert-warning d-none mb-2">No family members found.</div>
                <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead class="table-light">
                    <tr>
                        <th>ID</th><th>Name</th><th>Callsign</th><th>Email</th>
                        <th>License</th><th>Mem Since</th>
                    </tr>
                    </thead>
                    <tbody id="childrenBody"></tbody>
                </table>
                </div>
            </div>
            </div>
            <div class="modal-footer">
            <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
