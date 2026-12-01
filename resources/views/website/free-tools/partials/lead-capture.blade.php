<div class="ft-panel-heading">
    <span class="ft-panel-step">01</span>
    <div><h2>Design a simple lead form</h2><p>Preview the fields and export the HTML markup.</p></div>
</div>

<div class="ft-field">
    <label for="capture-business">Business name</label>
    <input class="ft-input" id="capture-business" type="text" placeholder="Your business" data-capture-business>
</div>
<div class="ft-field">
    <label for="capture-title">Form heading</label>
    <input class="ft-input" id="capture-title" type="text" value="Get the guide" data-capture-title>
</div>
<div class="ft-field">
    <label for="capture-button">Button label</label>
    <input class="ft-input" id="capture-button" type="text" value="Send me the details" data-capture-button>
</div>
<div class="ft-field">
    <label for="capture-action">Submission endpoint URL <span>optional</span></label>
    <input class="ft-input" id="capture-action" type="url" placeholder="https://your-site.com/submit" data-capture-action>
    <small class="ft-help">Use an endpoint you control. Leave blank to create an unconnected form shell.</small>
</div>
<div class="ft-tool-actions">
    <span class="ft-status" data-capture-status aria-live="polite">Update the fields to preview your form.</span>
    <button class="ft-btn ft-btn-primary" type="button" data-capture-generate>Generate HTML</button>
</div>
<div class="ft-capture-preview" data-capture-preview aria-label="Form preview">
    <span class="ft-preview-label">Preview</span>
    <h3 data-capture-preview-title>Get the guide</h3>
    <p data-capture-preview-business>Your business</p>
    <div class="ft-preview-field"><span>Full name</span><i></i></div>
    <div class="ft-preview-field"><span>Email address</span><i></i></div>
    <div class="ft-preview-field"><span>Phone number</span><i></i></div>
    <span class="ft-btn ft-btn-primary" data-capture-preview-button>Send me the details</span>
</div>
<div class="ft-output-block">
    <div class="ft-output-heading"><strong>HTML markup</strong><div><button class="ft-btn ft-btn-quiet" type="button" data-capture-copy disabled>Copy</button><button class="ft-btn ft-btn-quiet" type="button" data-capture-download disabled>Download .html</button></div></div>
    <textarea class="ft-code-output" rows="12" readonly data-capture-output placeholder="Generated markup will appear here."></textarea>
</div>
<p class="ft-inline-note">This exports front-end HTML only. It does not host a form, collect submissions, or send email. Connect a secure submission endpoint or use the Lead365 form builder to receive leads.</p>
