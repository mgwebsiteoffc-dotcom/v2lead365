<div class="ft-panel-heading">
    <span class="ft-panel-step">01</span>
    <div><h2>Tell us about your site</h2><p>Describe your real data practices; the output is only a starting draft.</p></div>
</div>

<div class="ft-form-grid" data-policy-form>
    <div class="ft-field">
        <label for="policy-company">Business or website name <span>*</span></label>
        <input class="ft-input" id="policy-company" type="text" placeholder="e.g. Acme Studio" required data-policy-company>
    </div>
    <div class="ft-field">
        <label for="policy-email">Privacy contact email <span>*</span></label>
        <input class="ft-input" id="policy-email" type="email" placeholder="privacy@example.com" required data-policy-email>
    </div>
    <div class="ft-field">
        <label for="policy-website">Website URL</label>
        <input class="ft-input" id="policy-website" type="url" placeholder="https://example.com" data-policy-website>
    </div>
    <div class="ft-field">
        <label for="policy-location">Business location</label>
        <input class="ft-input" id="policy-location" type="text" placeholder="City, country" data-policy-location>
    </div>
    <div class="ft-field ft-field-wide">
        <span class="ft-field-label">Information you collect</span>
        <div class="ft-check-grid">
            <label><input type="checkbox" value="contact details such as name, email address, and phone number" data-policy-data checked> Contact details</label>
            <label><input type="checkbox" value="enquiry, form, or purchase information that you choose to provide" data-policy-data checked> Enquiries or form entries</label>
            <label><input type="checkbox" value="basic device and usage information, such as browser type and pages visited" data-policy-data> Device and usage data</label>
            <label><input type="checkbox" value="cookie or similar technology information, where enabled" data-policy-data> Cookies (if enabled)</label>
        </div>
    </div>
    <div class="ft-field ft-field-wide">
        <label for="policy-purpose">Why do you use this information?</label>
        <textarea class="ft-textarea" id="policy-purpose" rows="3" placeholder="For example: responding to enquiries, providing requested services, and improving the website." data-policy-purpose></textarea>
    </div>
    <div class="ft-field ft-field-wide">
        <label for="policy-providers">Service providers or third parties (if any)</label>
        <textarea class="ft-textarea" id="policy-providers" rows="2" placeholder="Name the analytics, hosting, payment, or messaging providers you actually use." data-policy-providers></textarea>
    </div>
    <div class="ft-tool-actions ft-field-wide">
        <span class="ft-status" data-policy-status aria-live="polite">Complete the required fields to generate a draft.</span>
        <button class="ft-btn ft-btn-primary" type="button" data-policy-generate>Generate draft</button>
    </div>
</div>

<div class="ft-output-block">
    <div class="ft-output-heading"><strong>Policy draft</strong><div><button class="ft-btn ft-btn-quiet" type="button" data-policy-copy disabled>Copy</button><button class="ft-btn ft-btn-quiet" type="button" data-policy-download disabled>Download .txt</button></div></div>
    <pre class="ft-output" data-policy-output tabindex="0">Your generated privacy-policy draft will appear here.</pre>
</div>
