<div class="ft-panel-heading">
    <span class="ft-panel-step">01</span>
    <div><h2>Open a lead export</h2><p>Choose a CSV file from your device. It stays on this page.</p></div>
</div>

<label class="ft-upload" for="lead-csv-file">
    <input id="lead-csv-file" type="file" accept=".csv,text/csv" data-csv-file>
    <span class="ft-upload-icon" aria-hidden="true">↥</span>
    <strong>Select a CSV file</strong>
    <small>CSV format · up to 10 MB</small>
</label>

<div class="ft-field">
    <label for="lead-csv-search">Search rows</label>
    <input class="ft-input" id="lead-csv-search" type="search" placeholder="Name, email, phone…" data-csv-search disabled>
</div>

<div class="ft-tool-actions">
    <span class="ft-status" data-csv-status aria-live="polite">No file selected yet.</span>
    <button class="ft-btn ft-btn-primary" type="button" data-csv-download disabled>Download filtered CSV</button>
</div>

<div class="ft-result-meta" data-csv-count aria-live="polite"></div>
<div class="ft-table-wrap" data-csv-table>
    <div class="ft-empty-state">Your lead rows will appear here after you choose a CSV export.</div>
</div>
