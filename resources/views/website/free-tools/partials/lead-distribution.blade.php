<div class="ft-panel-heading">
    <span class="ft-panel-step">01</span>
    <div><h2>Split leads across your reps</h2><p>Upload a CSV and assign rows in round-robin order.</p></div>
</div>

<div class="ft-field">
    <label for="distribution-file">Lead CSV file <span>*</span></label>
    <input class="ft-input ft-file-input" id="distribution-file" type="file" accept=".csv,text/csv" data-distribution-file>
    <small class="ft-help">Processed locally in this browser. Up to 10 MB.</small>
</div>
<div class="ft-field">
    <label for="distribution-reps">Sales rep names <span>*</span></label>
    <textarea class="ft-textarea" id="distribution-reps" rows="3" placeholder="One name per line or separated by commas" data-distribution-reps></textarea>
</div>
<div class="ft-tool-actions">
    <span class="ft-status" data-distribution-status aria-live="polite">Select a CSV and add at least one rep.</span>
    <button class="ft-btn ft-btn-primary" type="button" data-distribution-run>Distribute leads</button>
</div>
<div class="ft-result-meta" data-distribution-summary aria-live="polite"></div>
<div class="ft-distribution-results" data-distribution-results>
    <div class="ft-empty-state">Your rep-specific downloads will appear here.</div>
</div>
<p class="ft-inline-note">Rows are assigned one by one in the order they appear. This tool creates CSV downloads only; it does not email or assign leads inside your CRM.</p>
