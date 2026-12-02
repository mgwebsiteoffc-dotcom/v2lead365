const MAX_CSV_BYTES = 10 * 1024 * 1024;
const csvViewerState = new WeakMap();
const distributionState = new WeakMap();

function setToolStatus(element, message, kind = '') {
    if (!element) return;
    element.textContent = message;
    element.classList.toggle('is-error', kind === 'error');
    element.classList.toggle('is-success', kind === 'success');
}

function parseCsv(text) {
    const source = String(text || '').replace(/^\uFEFF/, '');
    const rows = [];
    let row = [];
    let value = '';
    let quoted = false;

    for (let i = 0; i < source.length; i += 1) {
        const char = source[i];
        const next = source[i + 1];

        if (char === '"') {
            if (quoted && next === '"') {
                value += '"';
                i += 1;
            } else {
                quoted = !quoted;
            }
        } else if (char === ',' && !quoted) {
            row.push(value);
            value = '';
        } else if ((char === '\n' || char === '\r') && !quoted) {
            if (char === '\r' && next === '\n') i += 1;
            row.push(value);
            value = '';
            if (row.some((cell) => String(cell).trim() !== '')) rows.push(row);
            row = [];
        } else {
            value += char;
        }
    }

    if (value !== '' || row.length) {
        row.push(value);
        if (row.some((cell) => String(cell).trim() !== '')) rows.push(row);
    }

    return rows;
}

function safeCsvCell(value) {
    let text = String(value ?? '');
    const beginsWithFormula = /^[=+\-@]/.test(text);
    const simpleNumber = /^[+\-]?\d+(?:[.,]\d+)?$/.test(text);
    if (beginsWithFormula && !simpleNumber) text = `'${text}`;
    return `"${text.replace(/"/g, '""')}"`;
}

function makeCsv(headers, rows) {
    return [headers, ...rows].map((row) => row.map(safeCsvCell).join(',')).join('\r\n');
}

function downloadText(filename, content, type = 'text/plain;charset=utf-8') {
    const blob = new Blob([content], { type });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    link.style.display = 'none';
    document.body.appendChild(link);
    link.click();
    link.remove();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
}

async function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(text);
        return;
    }

    const temporary = document.createElement('textarea');
    temporary.value = text;
    temporary.setAttribute('readonly', '');
    temporary.style.position = 'fixed';
    temporary.style.opacity = '0';
    document.body.appendChild(temporary);
    temporary.select();
    const copied = document.execCommand('copy');
    temporary.remove();
    if (!copied) throw new Error('Copy was blocked by this browser.');
}

function parseLeadCsvText(text) {
    const rows = parseCsv(text);
    if (rows.length < 2) throw new Error('The CSV needs a header row and at least one lead row.');
    const headers = rows[0].map((cell, index) => String(cell || '').trim() || `Column ${index + 1}`);
    const records = rows.slice(1).filter((row) => row.some((cell) => String(cell).trim() !== ''));
    if (!records.length) throw new Error('No lead rows were found after the header.');
    return { headers, records };
}

function createTable(headers, records, maxRows = 200) {
    const table = document.createElement('table');
    table.className = 'ft-table';
    const thead = document.createElement('thead');
    const headerRow = document.createElement('tr');

    headers.forEach((heading) => {
        const cell = document.createElement('th');
        cell.scope = 'col';
        cell.textContent = heading;
        headerRow.appendChild(cell);
    });
    thead.appendChild(headerRow);
    table.appendChild(thead);

    const tbody = document.createElement('tbody');
    records.slice(0, maxRows).forEach((record) => {
        const tr = document.createElement('tr');
        headers.forEach((_, index) => {
            const cell = document.createElement('td');
            cell.textContent = String(record[index] ?? '');
            tr.appendChild(cell);
        });
        tbody.appendChild(tr);
    });
    table.appendChild(tbody);
    return table;
}

function renderCsvViewer(root) {
    const state = csvViewerState.get(root);
    if (!state) return;

    const search = root.querySelector('[data-csv-search]')?.value.trim().toLowerCase() || '';
    const filtered = state.records.filter((record) => !search || record.some((cell) => String(cell ?? '').toLowerCase().includes(search)));
    const tableContainer = root.querySelector('[data-csv-table]');
    const count = root.querySelector('[data-csv-count]');
    if (!tableContainer) return;

    tableContainer.replaceChildren();
    if (!filtered.length) {
        const empty = document.createElement('div');
        empty.className = 'ft-empty-state';
        empty.textContent = 'No rows match that search. Try another term.';
        tableContainer.appendChild(empty);
    } else {
        tableContainer.appendChild(createTable(state.headers, filtered));
        if (filtered.length > 200) {
            const note = document.createElement('div');
            note.className = 'ft-empty-state';
            note.textContent = `Showing the first 200 of ${filtered.length.toLocaleString()} matching rows. Download the CSV to keep the full result.`;
            tableContainer.appendChild(note);
        }
    }

    if (count) count.textContent = `Showing ${Math.min(filtered.length, 200).toLocaleString()} of ${filtered.length.toLocaleString()} matching rows · ${state.records.length.toLocaleString()} total`;
    const download = root.querySelector('[data-csv-download]');
    if (download) download.disabled = false;
}

function initCsvViewer(root) {
    const fileInput = root.querySelector('[data-csv-file]');
    const searchInput = root.querySelector('[data-csv-search]');
    const status = root.querySelector('[data-csv-status]');
    const download = root.querySelector('[data-csv-download]');
    if (!fileInput) return;

    fileInput.addEventListener('change', async () => {
        const file = fileInput.files?.[0];
        if (!file) return;
        csvViewerState.delete(root);
        if (searchInput) {
            searchInput.disabled = true;
            searchInput.value = '';
        }
        if (download) download.disabled = true;
        const oldTable = root.querySelector('[data-csv-table]');
        if (oldTable) {
            const empty = document.createElement('div');
            empty.className = 'ft-empty-state';
            empty.textContent = 'Your lead rows will appear here after you choose a CSV export.';
            oldTable.replaceChildren(empty);
        }
        const count = root.querySelector('[data-csv-count]');
        if (count) count.textContent = '';
        if (file.size > MAX_CSV_BYTES) {
            csvViewerState.delete(root);
            setToolStatus(status, 'That file is over 10 MB. Choose a smaller CSV export.', 'error');
            return;
        }
        if (!file.name.toLowerCase().endsWith('.csv') && file.type && !file.type.includes('csv')) {
            setToolStatus(status, 'Choose a CSV file. Excel workbooks are not supported by this viewer.', 'error');
            return;
        }

        try {
            const parsed = parseLeadCsvText(await file.text());
            csvViewerState.set(root, { ...parsed, filename: file.name });
            if (searchInput) searchInput.disabled = false;
            setToolStatus(status, `Loaded ${parsed.records.length.toLocaleString()} lead rows from ${file.name}.`, 'success');
            renderCsvViewer(root);
        } catch (error) {
            csvViewerState.delete(root);
            if (download) download.disabled = true;
            setToolStatus(status, error.message || 'We could not read this CSV.', 'error');
        }
    });

    searchInput?.addEventListener('input', () => renderCsvViewer(root));
    download?.addEventListener('click', () => {
        const state = csvViewerState.get(root);
        if (!state) return;
        const search = searchInput?.value.trim().toLowerCase() || '';
        const filtered = state.records.filter((record) => !search || record.some((cell) => String(cell ?? '').toLowerCase().includes(search)));
        if (!filtered.length) {
            setToolStatus(status, 'There are no matching rows to download.', 'error');
            return;
        }
        const defaultName = root.dataset.csvFilename || 'leads.csv';
        const filename = search ? `filtered-${defaultName}` : defaultName;
        downloadText(filename, makeCsv(state.headers, filtered), 'text/csv;charset=utf-8');
        setToolStatus(status, `Downloaded ${filtered.length.toLocaleString()} rows.`, 'success');
    });
}

function normalizePhone(value) {
    const digits = String(value || '').replace(/\D/g, '');
    return digits.length >= 8 && digits.length <= 15 ? digits : '';
}

function initQuickWhatsApp(root) {
    const phoneInput = root.querySelector('[data-quick-wa-phone]');
    const messageInput = root.querySelector('[data-quick-wa-message]');
    const link = root.querySelector('[data-quick-wa-open]');
    const status = root.querySelector('[data-quick-wa-status]');
    if (!phoneInput || !link) return;

    const update = () => {
        const digits = normalizePhone(phoneInput.value);
        if (!digits) {
            link.href = '#';
            link.setAttribute('aria-disabled', 'true');
            link.classList.add('ft-disabled-link');
            setToolStatus(status, phoneInput.value.trim() ? 'Enter a valid phone number with country code (8–15 digits).' : 'WhatsApp will open for you to review and send.');
            return;
        }
        const message = messageInput?.value.trim() || '';
        link.href = `https://wa.me/${digits}${message ? `?text=${encodeURIComponent(message)}` : ''}`;
        link.removeAttribute('aria-disabled');
        link.classList.remove('ft-disabled-link');
        setToolStatus(status, 'Ready. WhatsApp opens with the message for you to review.', 'success');
    };

    phoneInput.addEventListener('input', update);
    messageInput?.addEventListener('input', update);
    link.addEventListener('click', (event) => {
        if (link.getAttribute('aria-disabled') === 'true') event.preventDefault();
    });
    update();
}

function createContactRow() {
    const tr = document.createElement('tr');
    tr.className = 'ft-contact-row';
    const nameCell = document.createElement('td');
    const name = document.createElement('input');
    name.className = 'ft-input';
    name.type = 'text';
    name.placeholder = 'Name';
    name.setAttribute('aria-label', 'Contact name');
    name.dataset.bulkName = '';
    nameCell.appendChild(name);

    const phoneCell = document.createElement('td');
    const phone = document.createElement('input');
    phone.className = 'ft-input';
    phone.type = 'tel';
    phone.placeholder = '+91 98765 43210';
    phone.setAttribute('aria-label', 'Phone with country code');
    phone.dataset.bulkPhone = '';
    phoneCell.appendChild(phone);

    const actionCell = document.createElement('td');
    const remove = document.createElement('button');
    remove.className = 'ft-icon-button';
    remove.type = 'button';
    remove.setAttribute('aria-label', 'Remove contact');
    remove.textContent = '×';
    remove.dataset.bulkRemove = '';
    actionCell.appendChild(remove);

    tr.append(nameCell, phoneCell, actionCell);
    return tr;
}

function getBulkRows(root) {
    return [...root.querySelectorAll('[data-bulk-contacts] .ft-contact-row')].map((row) => ({
        name: row.querySelector('[data-bulk-name]')?.value.trim() || '',
        phone: row.querySelector('[data-bulk-phone]')?.value.trim() || '',
    })).filter((contact) => contact.name || contact.phone);
}

function initWhatsAppBulk(root) {
    const contacts = root.querySelector('[data-bulk-contacts]');
    const template = root.querySelector('[data-bulk-wa-template]');
    const status = root.querySelector('[data-bulk-status]');
    const results = root.querySelector('[data-bulk-results]');
    if (!contacts || !template || !results) return;

    root.querySelector('[data-bulk-add]')?.addEventListener('click', () => {
        contacts.appendChild(createContactRow());
    });

    contacts.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-bulk-remove]');
        if (!remove) return;
        const row = remove.closest('.ft-contact-row');
        const rows = contacts.querySelectorAll('.ft-contact-row');
        if (rows.length > 1) row?.remove();
        else row?.querySelectorAll('input').forEach((input) => { input.value = ''; });
    });

    root.querySelector('[data-bulk-import]')?.addEventListener('click', () => {
        const paste = root.querySelector('[data-bulk-paste]')?.value.trim() || '';
        if (!paste) {
            setToolStatus(status, 'Paste at least one line with a name and phone number.', 'error');
            return;
        }
        const parsedRows = parseCsv(paste);
        if (!parsedRows.length) {
            setToolStatus(status, 'We could not read any contact rows.', 'error');
            return;
        }
        let start = 0;
        const first = parsedRows[0].map((cell) => String(cell).toLowerCase().trim());
        if (first.some((cell) => /^(name|contact name|phone|phone number|number)$/.test(cell))) start = 1;
        const usable = parsedRows.slice(start).filter((row) => row.some((cell) => String(cell).trim() !== ''));
        if (!usable.length) {
            setToolStatus(status, 'No contact rows were found under the header.', 'error');
            return;
        }

        const existingRows = [...contacts.querySelectorAll('.ft-contact-row')];
        const firstEmpty = existingRows.find((row) => !row.querySelector('[data-bulk-name]')?.value && !row.querySelector('[data-bulk-phone]')?.value);
        let rowTarget = firstEmpty || null;
        usable.forEach((row, index) => {
            if (!rowTarget) {
                rowTarget = createContactRow();
                contacts.appendChild(rowTarget);
            }
            const nameInput = rowTarget.querySelector('[data-bulk-name]');
            const phoneInput = rowTarget.querySelector('[data-bulk-phone]');
            if (nameInput) nameInput.value = String(row[0] || '').trim();
            if (phoneInput) phoneInput.value = String(row[1] || '').trim();
            if (index < usable.length - 1) rowTarget = null;
        });
        setToolStatus(status, `Added ${usable.length} contact${usable.length === 1 ? '' : 's'}. Review them before preparing chats.`, 'success');
    });

    root.querySelector('[data-bulk-prepare]')?.addEventListener('click', () => {
        const messageTemplate = template.value.trim();
        const allContacts = getBulkRows(root);
        if (!messageTemplate) {
            setToolStatus(status, 'Add a message template first.', 'error');
            return;
        }
        if (!allContacts.length) {
            setToolStatus(status, 'Add at least one contact first.', 'error');
            return;
        }

        const valid = [];
        const invalid = [];
        allContacts.forEach((contact) => {
            const digits = normalizePhone(contact.phone);
            if (!digits) invalid.push(contact.name || 'Unnamed contact');
            else valid.push({ ...contact, digits });
        });

        results.replaceChildren();
        if (!valid.length) {
            setToolStatus(status, 'No valid phone numbers found. Include country codes and 8–15 digits.', 'error');
            return;
        }
        valid.forEach((contact) => {
            const message = messageTemplate.replace(/@name|\{\{\s*name\s*\}\}/gi, contact.name || 'there');
            const row = document.createElement('div');
            row.className = 'ft-contact-row-output';
            const info = document.createElement('div');
            const name = document.createElement('strong');
            name.textContent = contact.name || 'Unnamed contact';
            const phone = document.createElement('small');
            phone.textContent = `+${contact.digits}`;
            info.append(name, phone);
            const open = document.createElement('a');
            open.className = 'ft-btn ft-btn-primary';
            open.textContent = 'Open WhatsApp ↗';
            open.href = `https://wa.me/${contact.digits}?text=${encodeURIComponent(message)}`;
            open.target = '_blank';
            open.rel = 'noopener noreferrer';
            row.append(info, open);
            results.appendChild(row);
        });
        const invalidNote = invalid.length ? ` ${invalid.length} contact${invalid.length === 1 ? '' : 's'} with invalid numbers skipped.` : '';
        setToolStatus(status, `Prepared ${valid.length} individual chat link${valid.length === 1 ? '' : 's'}.${invalidNote}`, invalid.length ? '' : 'success');
    });
}

function initPrivacyPolicy(root) {
    const generateButton = root.querySelector('[data-policy-generate]');
    const status = root.querySelector('[data-policy-status]');
    const output = root.querySelector('[data-policy-output]');
    const copyButton = root.querySelector('[data-policy-copy]');
    const downloadButton = root.querySelector('[data-policy-download]');
    if (!generateButton || !output) return;

    let policyText = '';
    generateButton.addEventListener('click', () => {
        const company = root.querySelector('[data-policy-company]')?.value.trim() || '';
        const email = root.querySelector('[data-policy-email]')?.value.trim() || '';
        const website = root.querySelector('[data-policy-website]')?.value.trim() || 'our website';
        const location = root.querySelector('[data-policy-location]')?.value.trim() || '';
        if (!company || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            policyText = '';
            if (copyButton) copyButton.disabled = true;
            if (downloadButton) downloadButton.disabled = true;
            setToolStatus(status, 'Enter a business name and valid privacy contact email.', 'error');
            output.textContent = 'Your generated privacy-policy draft will appear here.';
            return;
        }

        const collected = [...root.querySelectorAll('[data-policy-data]:checked')].map((input) => input.value);
        const purposes = root.querySelector('[data-policy-purpose]')?.value.trim() || 'responding to enquiries, providing requested services, and maintaining or improving our website';
        const providers = root.querySelector('[data-policy-providers]')?.value.trim() || 'We use service providers only where needed to operate the website or deliver requested services. Add the providers you actually use here.';
        const today = new Intl.DateTimeFormat('en', { dateStyle: 'long' }).format(new Date());
        const locationSentence = location ? `Our business is based in ${location}.` : '';
        const dataList = collected.length ? collected.map((item) => `• ${item}`).join('\n') : '• No data categories selected. Update this list to reflect your actual practices.';

        policyText = `${company.toUpperCase()} — PRIVACY POLICY DRAFT\nLast updated: ${today}\n\n1. WHO WE ARE\n${company} ("we", "us", or "our") operates ${website}. ${locationSentence}\n\n2. INFORMATION WE COLLECT\nDepending on how you use our website, we may collect the following information that you choose to provide or that is generated when you use the site:\n${dataList}\nOnly include information that your business actually collects.\n\n3. HOW WE USE INFORMATION\nWe may use information for these purposes: ${purposes}\n\n4. SERVICE PROVIDERS\n${providers}\nList the providers you actually use and link to their privacy notices where appropriate. Do not include a service that your business does not use.\n\n5. RETENTION AND SECURITY\n[Describe how long you keep each type of information, how deletion requests are handled, and the security safeguards you actually use. Do not publish this section until it accurately reflects your practices.]\n\n6. YOUR CHOICES AND RIGHTS\nDepending on where you live, you may have rights to request access, correction, deletion, or other choices concerning your personal information. Contact us and we will respond as required by applicable law.\n\n7. CHILDREN\nOur website and services are not intended for children where prohibited by applicable law.\n\n8. CHANGES TO THIS POLICY\nWe may update this policy when our practices or legal requirements change. The updated date above indicates when the latest version was prepared.\n\n9. CONTACT\nFor privacy questions or requests, contact us at: ${email}\n\nIMPORTANT: This is a starter template for editing, not legal advice. It may not satisfy the laws that apply to your business. Verify every section against your real data practices and have qualified counsel review it before publishing.`;
        output.textContent = policyText;
        copyButton.disabled = false;
        downloadButton.disabled = false;
        setToolStatus(status, 'Draft generated locally. Review it carefully before publishing.', 'success');
    });

    copyButton?.addEventListener('click', async () => {
        if (!policyText) return;
        try {
            await copyText(policyText);
            setToolStatus(status, 'Policy draft copied to clipboard.', 'success');
        } catch (error) {
            setToolStatus(status, error.message || 'Could not copy the draft.', 'error');
        }
    });
    downloadButton?.addEventListener('click', () => {
        if (policyText) downloadText('privacy-policy-draft.txt', policyText);
    });
}

function htmlEscape(value) {
    return String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[char]);
}

function initLeadCapture(root) {
    const generate = root.querySelector('[data-capture-generate]');
    const output = root.querySelector('[data-capture-output]');
    const status = root.querySelector('[data-capture-status]');
    const copyButton = root.querySelector('[data-capture-copy]');
    const downloadButton = root.querySelector('[data-capture-download]');
    if (!generate || !output) return;

    let markup = '';
    const updatePreview = () => {
        const title = root.querySelector('[data-capture-title]')?.value.trim() || 'Get the guide';
        const business = root.querySelector('[data-capture-business]')?.value.trim() || 'Your business';
        const button = root.querySelector('[data-capture-button]')?.value.trim() || 'Send me the details';
        const titleEl = root.querySelector('[data-capture-preview-title]');
        const businessEl = root.querySelector('[data-capture-preview-business]');
        const buttonEl = root.querySelector('[data-capture-preview-button]');
        if (titleEl) titleEl.textContent = title;
        if (businessEl) businessEl.textContent = business;
        if (buttonEl) buttonEl.textContent = button;
    };

    ['[data-capture-business]', '[data-capture-title]', '[data-capture-button]'].forEach((selector) => {
        root.querySelector(selector)?.addEventListener('input', updatePreview);
    });

    generate.addEventListener('click', () => {
        const business = root.querySelector('[data-capture-business]')?.value.trim() || 'Your business';
        const title = root.querySelector('[data-capture-title]')?.value.trim() || 'Get the guide';
        const button = root.querySelector('[data-capture-button]')?.value.trim() || 'Send me the details';
        const actionValue = root.querySelector('[data-capture-action]')?.value.trim() || '';
        let actionAttribute = '';
        if (actionValue) {
            try {
                const parsed = new URL(actionValue, window.location.origin);
                const relativePath = actionValue.startsWith('/') && !actionValue.startsWith('//');
                const absoluteHttpsUrl = /^https:\/\//i.test(actionValue) && parsed.protocol === 'https:';
                if (!relativePath && !absoluteHttpsUrl) throw new Error('Use an HTTPS endpoint or a path on your own site.');
                actionAttribute = ` action="${htmlEscape(actionValue)}"`;
            } catch (error) {
                markup = '';
                output.value = '';
                if (copyButton) copyButton.disabled = true;
                if (downloadButton) downloadButton.disabled = true;
                setToolStatus(status, error.message || 'Enter an HTTPS endpoint URL or a path on your own site.', 'error');
                return;
            }
        }

        const safeBusiness = htmlEscape(business);
        const safeTitle = htmlEscape(title);
        const safeButton = htmlEscape(button);
        markup = `<!-- Lead capture form for ${safeBusiness}. Connect a secure endpoint before publishing. -->\n<form method="post"${actionAttribute}>\n  <fieldset>\n    <legend>${safeTitle}</legend>\n    <label for="lead-name">Full name</label>\n    <input id="lead-name" name="name" type="text" autocomplete="name" required>\n\n    <label for="lead-email">Email address</label>\n    <input id="lead-email" name="email" type="email" autocomplete="email" required>\n\n    <label for="lead-phone">Phone number</label>\n    <input id="lead-phone" name="phone" type="tel" autocomplete="tel">\n\n    <label>\n      <input name="consent" type="checkbox" value="yes" required>\n      I agree to be contacted about my enquiry.\n    </label>\n    <button type="submit">${safeButton}</button>\n  </fieldset>\n</form>`;
        output.value = markup;
        copyButton.disabled = false;
        downloadButton.disabled = false;
        updatePreview();
        setToolStatus(status, actionValue ? 'HTML generated. Verify that your endpoint accepts these field names.' : 'HTML generated. Add your own submission endpoint before publishing.', 'success');
    });

    copyButton?.addEventListener('click', async () => {
        if (!markup) return;
        try {
            await copyText(markup);
            setToolStatus(status, 'HTML copied to clipboard.', 'success');
        } catch (error) {
            setToolStatus(status, error.message || 'Could not copy the markup.', 'error');
        }
    });
    downloadButton?.addEventListener('click', () => {
        if (markup) downloadText('lead-capture-form.html', markup, 'text/html;charset=utf-8');
    });
}

function initLeadDistribution(root) {
    const fileInput = root.querySelector('[data-distribution-file]');
    const repsInput = root.querySelector('[data-distribution-reps]');
    const runButton = root.querySelector('[data-distribution-run]');
    const status = root.querySelector('[data-distribution-status]');
    const summary = root.querySelector('[data-distribution-summary]');
    const results = root.querySelector('[data-distribution-results]');
    if (!fileInput || !repsInput || !runButton || !results) return;

    fileInput.addEventListener('change', async () => {
        const file = fileInput.files?.[0];
        if (!file) return;
        if (file.size > MAX_CSV_BYTES) {
            distributionState.delete(root);
            setToolStatus(status, 'That file is over 10 MB. Choose a smaller CSV export.', 'error');
            return;
        }
        try {
            const parsed = parseLeadCsvText(await file.text());
            distributionState.set(root, { ...parsed, filename: file.name });
            setToolStatus(status, `Loaded ${parsed.records.length.toLocaleString()} rows. Add rep names and distribute.`, 'success');
        } catch (error) {
            distributionState.delete(root);
            setToolStatus(status, error.message || 'We could not read this CSV.', 'error');
        }
    });

    runButton.addEventListener('click', () => {
        const source = distributionState.get(root);
        const reps = [...new Set(repsInput.value.split(/[\n,]+/).map((name) => name.trim()).filter(Boolean))];
        if (!source) {
            setToolStatus(status, 'Select a CSV file first.', 'error');
            return;
        }
        if (!reps.length) {
            setToolStatus(status, 'Enter at least one sales rep name.', 'error');
            return;
        }

        const assignedIndex = source.headers.findIndex((heading) => heading.trim().toLowerCase() === 'assigned rep');
        const outputHeaders = [...source.headers];
        const targetIndex = assignedIndex >= 0 ? assignedIndex : outputHeaders.push('Assigned rep') - 1;
        const groups = reps.map(() => []);
        const combined = [];
        source.records.forEach((record, index) => {
            const row = [...record];
            while (row.length < outputHeaders.length) row.push('');
            row[targetIndex] = reps[index % reps.length];
            groups[index % reps.length].push(row);
            combined.push(row);
        });

        distributionState.set(root, { ...source, outputHeaders, groups, reps, combined });
        results.replaceChildren();
        groups.forEach((group, index) => {
            const card = document.createElement('div');
            card.className = 'ft-distribution-card';
            const info = document.createElement('div');
            const name = document.createElement('strong');
            name.textContent = reps[index];
            const count = document.createElement('small');
            count.textContent = `${group.length.toLocaleString()} lead${group.length === 1 ? '' : 's'}`;
            info.append(name, count);
            const download = document.createElement('button');
            download.type = 'button';
            download.className = 'ft-btn ft-btn-quiet';
            download.textContent = 'Download CSV';
            download.addEventListener('click', () => {
                const filename = reps[index].toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || `rep-${index + 1}`;
                downloadText(`leads-${filename}.csv`, makeCsv(outputHeaders, group), 'text/csv;charset=utf-8');
            });
            card.append(info, download);
            results.appendChild(card);
        });

        const downloadCombined = document.createElement('button');
        downloadCombined.type = 'button';
        downloadCombined.className = 'ft-btn ft-btn-secondary';
        downloadCombined.textContent = 'Download combined CSV';
        downloadCombined.addEventListener('click', () => downloadText('leads-with-assigned-reps.csv', makeCsv(outputHeaders, combined), 'text/csv;charset=utf-8'));
        results.appendChild(downloadCombined);
        if (summary) summary.textContent = `${source.records.length.toLocaleString()} leads distributed to ${reps.length} rep${reps.length === 1 ? '' : 's'} in round-robin order.`;
        setToolStatus(status, 'Distribution ready. Download each rep’s file or the combined export.', 'success');
    });
}

function initAutoResponder(root) {
    const typeInput = root.querySelector('[data-responder-trigger-type]');
    const triggerInput = root.querySelector('[data-responder-trigger]');
    const triggerWrap = root.querySelector('[data-responder-trigger-wrap]');
    const replyInput = root.querySelector('[data-responder-reply]');
    const addButton = root.querySelector('[data-responder-add]');
    const list = root.querySelector('[data-responder-rules]');
    const status = root.querySelector('[data-responder-status]');
    const testButton = root.querySelector('[data-responder-test]');
    const testStatus = root.querySelector('[data-responder-test-status]');
    const testMessage = root.querySelector('[data-responder-test-message]');
    const testName = root.querySelector('[data-responder-test-name]');
    const preview = root.querySelector('[data-responder-preview]');
    const exportButton = root.querySelector('[data-responder-export]');
    if (!typeInput || !addButton || !list) return;

    const rules = [];
    const labelForType = (type) => ({
        contains: 'Contains', equals: 'Matches exactly', starts: 'Starts with', 'new-conversation': 'New conversation',
    })[type] || type;
    const updateTriggerField = () => {
        const isNewConversation = typeInput.value === 'new-conversation';
        if (triggerInput) {
            triggerInput.disabled = isNewConversation;
            triggerInput.value = isNewConversation ? '' : triggerInput.value;
        }
        if (triggerWrap) triggerWrap.hidden = isNewConversation;
    };
    const renderRules = () => {
        list.replaceChildren();
        if (!rules.length) {
            const empty = document.createElement('div');
            empty.className = 'ft-empty-state';
            empty.textContent = 'No rules added yet.';
            list.appendChild(empty);
            if (exportButton) exportButton.disabled = true;
            return;
        }
        rules.forEach((rule, index) => {
            const card = document.createElement('div');
            card.className = 'ft-rule-card';
            const title = document.createElement('strong');
            title.textContent = `${index + 1}. ${labelForType(rule.trigger_type)}${rule.trigger ? `: ${rule.trigger}` : ''}`;
            const message = document.createElement('p');
            message.textContent = rule.reply;
            const remove = document.createElement('button');
            remove.className = 'ft-icon-button';
            remove.type = 'button';
            remove.setAttribute('aria-label', 'Remove rule');
            remove.textContent = '×';
            remove.addEventListener('click', () => {
                const position = rules.findIndex((item) => item.id === rule.id);
                if (position !== -1) rules.splice(position, 1);
                renderRules();
                setToolStatus(status, rules.length ? `${rules.length} rule${rules.length === 1 ? '' : 's'} in the local draft.` : 'All rules removed.', rules.length ? 'success' : '');
            });
            card.append(title, message, remove);
            list.appendChild(card);
        });
        if (exportButton) exportButton.disabled = false;
    };

    typeInput.addEventListener('change', updateTriggerField);
    updateTriggerField();

    addButton.addEventListener('click', () => {
        const triggerType = typeInput.value;
        const trigger = triggerInput?.value.trim() || '';
        const reply = replyInput?.value.trim() || '';
        if (triggerType !== 'new-conversation' && !trigger) {
            setToolStatus(status, 'Enter the phrase this rule should match.', 'error');
            return;
        }
        if (!reply) {
            setToolStatus(status, 'Add a reply message for this rule.', 'error');
            return;
        }
        rules.push({ id: `${Date.now()}-${Math.random().toString(36).slice(2)}`, trigger_type: triggerType, trigger, reply });
        renderRules();
        setToolStatus(status, `Rule added. ${rules.length} rule${rules.length === 1 ? '' : 's'} in the local draft.`, 'success');
        if (triggerType !== 'new-conversation' && triggerInput) triggerInput.value = '';
    });

    testButton?.addEventListener('click', () => {
        const message = testMessage?.value.trim() || '';
        const normalizedMessage = message.toLowerCase();
        if (!rules.length) {
            setToolStatus(testStatus, 'Add at least one rule before testing.', 'error');
            return;
        }
        const matched = rules.find((rule) => {
            if (rule.trigger_type === 'new-conversation') return true;
            const trigger = rule.trigger.toLowerCase();
            if (!trigger) return false;
            if (rule.trigger_type === 'equals') return normalizedMessage === trigger;
            if (rule.trigger_type === 'starts') return normalizedMessage.startsWith(trigger);
            return normalizedMessage.includes(trigger);
        });
        if (!matched) {
            if (preview) preview.textContent = 'No rule matched this sample message.';
            setToolStatus(testStatus, 'No rule matched. Try changing the phrase or sample message.');
            return;
        }
        const name = testName?.value.trim() || 'there';
        const reply = matched.reply.replace(/\{\{\s*name\s*\}\}|@name/gi, name);
        if (preview) preview.textContent = `Matched: ${labelForType(matched.trigger_type)}${matched.trigger ? ` “${matched.trigger}”` : ''}\n\n${reply}`;
        setToolStatus(testStatus, 'Preview only. No message was sent.', 'success');
    });

    exportButton?.addEventListener('click', () => {
        if (!rules.length) return;
        const payload = {
            format: 'lead365-whatsapp-auto-responder-draft',
            generated_at: new Date().toISOString(),
            note: 'Draft only: connect and validate through an authorised WhatsApp integration before use.',
            rules: rules.map(({ trigger_type, trigger, reply }) => ({ trigger_type, trigger, reply })),
        };
        downloadText('lead365-whatsapp-auto-responder-draft.json', JSON.stringify(payload, null, 2), 'application/json;charset=utf-8');
        setToolStatus(status, 'Configuration draft downloaded as JSON.', 'success');
    });
}

function initFreeTools() {
    document.querySelectorAll('.ft-workspace[data-tool-kind]').forEach((root) => {
        switch (root.dataset.toolKind) {
            case 'csv-viewer': initCsvViewer(root); break;
            case 'privacy-policy': initPrivacyPolicy(root); break;
            case 'whatsapp-bulk-sender': initWhatsAppBulk(root); break;
            case 'whatsapp-quick-message': initQuickWhatsApp(root); break;
            case 'lead-capture': initLeadCapture(root); break;
            case 'lead-distribution': initLeadDistribution(root); break;
            case 'whatsapp-auto-responder': initAutoResponder(root); break;
            default: break;
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initFreeTools, { once: true });
} else {
    initFreeTools();
}
