<section id="learn" class="py-5">
    <div class="container">
        <div class="row align-items-center justify-content-between mt-5">
            <div class="col-md-4">
                <img src="/img/progr.svg" class="img-fluid w-75 d-none d-md-block" alt="">
            </div>
            <div class="col-md offset-md-1">
              <h3 class="mb-3">Welcome Master!</h3>
              <p>Staff page: <a href="<?php echo base_url() . 'index.php/staff'; ?>" class="text-decoration-none">Staff Page</a></p>
              <p>Admin page: <a href="<?php echo base_url() . 'index.php/admin'; ?>" class="text-decoration-none">Admin Page</a></p>
              <p>Member page: <a href="<?php echo base_url() . 'index.php/member'; ?>" class="text-decoration-none">Member Page</a></p>
              <p>Membership Report: <a href="<?php echo base_url() . 'index.php/master-mem-rep'; ?>" class="text-decoration-none">Membership Report</a></p>
              <p>Add / Edit Members: <a href="<?php echo base_url() . 'index.php/members'; ?>" class="text-decoration-none">MDARC Members</a></p>
              <p>Add MDARC Member: <a href="<?php echo base_url() . 'index.php/add-mem'; ?>" class="text-decoration-none">Add a Member</a></p>
              <p>FAQs: <a href="<?php echo base_url() . 'index.php/master-faqs'; ?>" class="text-decoration-none">FAQs Editing</a></p>
              <p>Add / Edit Portal Users: <a href="<?php echo base_url() . 'index.php/edit-users'; ?>" class="text-decoration-none">Portal Users</a></p>
              <p>Database backup: <a href="<?php echo base_url() . 'index.php/db-backup'; ?>" id="save-db-backup" class="text-decoration-none" data-backup-url="<?php echo base_url() . 'index.php/db-backup'; ?>">Save Database Backup</a></p>
              <p id="save-db-backup-status" class="small text-muted mb-0"></p>
            </div>
        </div>
    </div>
</section>
<script>
(function () {
    var link = document.getElementById('save-db-backup');
    var statusEl = document.getElementById('save-db-backup-status');
    if (!link) {
        return;
    }

    function setStatus(msg) {
        if (statusEl) {
            statusEl.textContent = msg;
        }
    }

    function pad(n) {
        return String(n).padStart(2, '0');
    }

    function defaultFileName() {
        var d = new Date();
        return 'mdarc-backup-' + d.getFullYear() + pad(d.getMonth() + 1) + pad(d.getDate()) +
            '-' + pad(d.getHours()) + pad(d.getMinutes()) + pad(d.getSeconds()) + '.sql';
    }

    function filenameFromResponse(resp, fallback) {
        var disp = resp.headers.get('Content-Disposition') || '';
        var match = /filename\*?=(?:UTF-8''|")?([^\";]+)/i.exec(disp);
        if (match && match[1]) {
            return decodeURIComponent(match[1].replace(/"/g, ''));
        }
        return fallback;
    }

    async function pickSaveHandle(suggestedName) {
        if (typeof window.showSaveFilePicker !== 'function') {
            return null;
        }
        var opts = {
            suggestedName: suggestedName,
            startIn: 'documents',
            types: [{
                description: 'SQL dump',
                accept: { 'application/sql': ['.sql'] }
            }]
        };
        try {
            return await window.showSaveFilePicker(opts);
        } catch (err) {
            if (err && err.name === 'AbortError') {
                throw err;
            }
            delete opts.types;
            return await window.showSaveFilePicker(opts);
        }
    }

    function downloadBlob(blob, filename) {
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
    }

    link.addEventListener('click', async function (e) {
        e.preventDefault();
        var suggestedName = defaultFileName();
        var handle = null;

        try {
            handle = await pickSaveHandle(suggestedName);
        } catch (err) {
            if (err && err.name === 'AbortError') {
                setStatus('Backup cancelled.');
                return;
            }
            handle = null;
        }

        setStatus('Creating database backup...');
        try {
            var resp = await fetch(link.getAttribute('data-backup-url'), {
                credentials: 'same-origin'
            });
            if (!resp.ok) {
                throw new Error('Backup request failed');
            }
            var contentType = resp.headers.get('Content-Type') || '';
            if (contentType.indexOf('text/html') !== -1) {
                throw new Error('Backup request failed');
            }
            var blob = await resp.blob();
            var filename = filenameFromResponse(resp, suggestedName);

            if (handle) {
                var writable = await handle.createWritable();
                await writable.write(blob);
                await writable.close();
                setStatus('Database backup saved.');
            } else {
                downloadBlob(blob, filename);
                setStatus('Database backup download started.');
            }
        } catch (err) {
            setStatus('Database backup failed.');
        }
    });
})();
</script>
