<div class="ft-panel-heading">
    <span class="ft-panel-step">01</span>
    <div><h2>Prepare individual chats</h2><p>Each message opens separately in WhatsApp for you to review.</p></div>
</div>

<div class="ft-field">
    <label for="bulk-wa-template">Message template</label>
    <textarea class="ft-textarea" id="bulk-wa-template" rows="4" data-bulk-wa-template>Hi @name, thanks for getting in touch. How can I help?</textarea>
    <small class="ft-help">Use <code>@name</code> or <code>{{ '{' }}{{ '{' }}name{{ '}' }}{{ '}' }}</code> to personalise with each contact’s name.</small>
</div>
<div class="ft-field">
    <div class="ft-field-label-row"><label>Contacts</label><button class="ft-btn ft-btn-quiet" type="button" data-bulk-add>+ Add contact</button></div>
    <div class="ft-table-wrap ft-contact-table-wrap">
        <table class="ft-table ft-contact-table">
            <thead><tr><th>Name</th><th>Phone with country code</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody data-bulk-contacts>
                <tr class="ft-contact-row">
                    <td><input class="ft-input" type="text" placeholder="Name" aria-label="Contact name" data-bulk-name></td>
                    <td><input class="ft-input" type="tel" placeholder="+91 98765 43210" aria-label="Phone with country code" data-bulk-phone></td>
                    <td><button class="ft-icon-button" type="button" aria-label="Remove contact" data-bulk-remove>×</button></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<div class="ft-field">
    <label for="bulk-wa-paste">Or paste a contact list</label>
    <textarea class="ft-textarea" id="bulk-wa-paste" rows="3" placeholder="Name, +91 98765 43210&#10;Asha, +91 91234 56789" data-bulk-paste></textarea>
    <small class="ft-help">One contact per line, with name and phone separated by a comma.</small>
    <button class="ft-btn ft-btn-quiet" type="button" data-bulk-import>Import pasted contacts</button>
</div>
<div class="ft-tool-actions">
    <span class="ft-status" data-bulk-status aria-live="polite">Add contacts, then prepare their chat links.</span>
    <button class="ft-btn ft-btn-primary" type="button" data-bulk-prepare>Prepare WhatsApp chats</button>
</div>
<div class="ft-bulk-results" data-bulk-results>
    <div class="ft-empty-state">Your individual WhatsApp links will appear here.</div>
</div>
<p class="ft-inline-note"><strong>Manual sending only:</strong> click each Open WhatsApp link, review the message, then send it yourself. No one-click or automated bulk sending is performed. Respect opt-in and WhatsApp policies.</p>
