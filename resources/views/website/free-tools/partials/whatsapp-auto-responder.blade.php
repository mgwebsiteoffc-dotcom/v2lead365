<div class="ft-panel-heading">
    <span class="ft-panel-step">01</span>
    <div><h2>Draft a reply rule</h2><p>Save a local configuration draft and test it against sample text.</p></div>
</div>

<div class="ft-field">
    <label for="responder-trigger-type">When should this rule match?</label>
    <select class="ft-select" id="responder-trigger-type" data-responder-trigger-type>
        <option value="contains">Message contains a phrase</option>
        <option value="equals">Message matches exactly</option>
        <option value="starts">Message starts with a phrase</option>
        <option value="new-conversation">New conversation</option>
    </select>
</div>
<div class="ft-field" data-responder-trigger-wrap>
    <label for="responder-trigger">Trigger phrase</label>
    <input class="ft-input" id="responder-trigger" type="text" placeholder="e.g. brochure" data-responder-trigger>
</div>
<div class="ft-field">
    <label for="responder-reply">Reply message</label>
    <textarea class="ft-textarea" id="responder-reply" rows="4" placeholder="Hi {{ '{' }}{{ '{' }}name{{ '}' }}{{ '}' }}, thanks for your message…" data-responder-reply></textarea>
    <small class="ft-help">Use <code>{{ '{' }}{{ '{' }}name{{ '}' }}{{ '}' }}</code> for the contact name in a sample preview.</small>
</div>
<div class="ft-tool-actions">
    <span class="ft-status" data-responder-status aria-live="polite">Add a trigger and reply to save a draft.</span>
    <button class="ft-btn ft-btn-primary" type="button" data-responder-add>Add rule</button>
</div>
<div class="ft-rule-list" data-responder-rules>
    <div class="ft-empty-state">No rules added yet.</div>
</div>

<div class="ft-divider"></div>
<div class="ft-panel-heading ft-panel-heading-small">
    <span class="ft-panel-step">02</span>
    <div><h2>Test a sample enquiry</h2><p>Preview the first matching reply; nothing is sent.</p></div>
</div>
<div class="ft-form-grid">
    <div class="ft-field">
        <label for="responder-test-name">Sample contact name</label>
        <input class="ft-input" id="responder-test-name" type="text" value="Asha" data-responder-test-name>
    </div>
    <div class="ft-field">
        <label for="responder-test-message">Sample incoming message</label>
        <input class="ft-input" id="responder-test-message" type="text" placeholder="Can you share the brochure?" data-responder-test-message>
    </div>
</div>
<div class="ft-tool-actions">
    <span class="ft-status" data-responder-test-status aria-live="polite">Add one or more rules to test a reply.</span>
    <button class="ft-btn ft-btn-secondary" type="button" data-responder-test>Preview match</button>
    <button class="ft-btn ft-btn-quiet" type="button" data-responder-export disabled>Download JSON</button>
</div>
<pre class="ft-output ft-responder-preview" data-responder-preview aria-live="polite">A matched reply will appear here.</pre>
<p class="ft-inline-note"><strong>Configuration draft only:</strong> this tool does not connect to WhatsApp Business, create an active automation, or send messages. Exported rules must be reviewed and configured through an authorised integration.</p>
