let currentRecordPage = 1;
let currentSearchTerm = '';
let searchTimeout;
let currentRecordsMap = {};

document.addEventListener('DOMContentLoaded', () => {
    loadRecords(1);

    // Server-side Search functionality
    document.getElementById('searchInput').addEventListener('input', function(e) {
        clearTimeout(searchTimeout);
        currentSearchTerm = e.target.value.trim();
        searchTimeout = setTimeout(() => {
            loadRecords(1);
        }, 400); // 400ms debounce
    });

    // Form submission for Add / Edit
    document.getElementById('recordForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const id = document.getElementById('recordId').value;
        const source = document.getElementById('recordSource').value;
    const endpoint = id ? 'ajax/update-attendance.php' : 'ajax/save-attendance.php';
    
    // Add source if we are updating
    if (id) {
        formData.append('source', source);
    }
        
        const btn = document.getElementById('saveBtn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
        btn.disabled = true;

        try {
            const res = await fetch(endpoint, {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            
            if (data.success) {
                closeModal();
                loadRecords();
            } else {
                alert(data.message || 'An error occurred while saving.');
            }
        } catch (err) {
            console.error(err);
            alert('Request failed.');
        } finally {
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    });

    // Form submission for CSV Import
    if (document.getElementById('importForm')) {
        document.getElementById('importForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const btn = document.getElementById('importBtn');
            const msgBox = document.getElementById('importMessage');
            const originalText = btn.innerHTML;
            
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';
            btn.disabled = true;
            msgBox.innerHTML = '<span style="color: #64748b;">Processing file... Please wait.</span>';

            try {
                const res = await fetch('ajax/import_attendance.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                
                if (data.success) {
                    msgBox.innerHTML = `<span style="color: #10b981;">${data.message}</span>`;
                    setTimeout(() => {
                        closeImportModal();
                        loadRecords(1);
                    }, 2000);
                } else {
                    msgBox.innerHTML = `<span style="color: #ef4444;">${data.message}</span>`;
                }
            } catch (err) {
                console.error(err);
                msgBox.innerHTML = `<span style="color: #ef4444;">Upload failed. Server error.</span>`;
            } finally {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        });
    }
});

async function loadRecords(page = 1) {
    currentRecordPage = page;
    currentRecordsMap = {};
    const tbody = document.getElementById('attendanceTableBody');
    const loader = document.getElementById('loader');
    
    tbody.innerHTML = '';
    loader.style.display = 'block';
    
    try {
        const params = new URLSearchParams({ page: page, limit: 50, search: currentSearchTerm });
        const res = await fetch(`ajax/fetch-attendance.php?${params.toString()}`);
        const data = await res.json();
        
        loader.style.display = 'none';
        
        if (data.success) {
            if (data.records.length === 0) {
                tbody.innerHTML = `<tr><td colspan="10" style="text-align: center; padding: 20px; color: #64748b;">No approved records found.</td></tr>`;
                return;
            }
            
            let currentMandal = null;
            let rowsHtml = '';
            
            data.records.forEach(record => {
                const recordKey = `${record.source}_${record.id}`;
                currentRecordsMap[recordKey] = record;

                if (record.mandal_name !== currentMandal) {
                    currentMandal = record.mandal_name;
                    rowsHtml += `
                        <tr style="background-color: #f8fafc;">
                            <td colspan="9" style="padding: 15px; border-bottom: 2px solid #e2e8f0; text-align: left;">
                                <span style="background: #e0e7ff; color: #4338ca; padding: 8px 16px; border-radius: 8px; font-weight: 700; font-size: 1.05rem; display: inline-block; white-space: nowrap; border: 1px solid #c7d2fe; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                                    <i class="fas fa-users" style="margin-right: 8px;"></i> ${escapeHTML(currentMandal)}
                                </span>
                            </td>
                        </tr>
                    `;
                }

                const statusClass = record.status === 'approved' ? 'status-approved' : 'status-pending';
                const actionBtns = `
                    ${CARD_GENERATION_ENABLED ? `<button id="patrika_btn_${record.source}_${record.id}" onclick="generatePatrika('${escapeQuote(record.father_name)}', '${escapeQuote(record.standard || record.std || '')}', '${escapeQuote(record.token_number || record.token || '')}', '${escapeQuote(record.child_name)}', '${escapeQuote(record.child_smvs_id || '')}', '${escapeQuote(record.father_smvs_id || '')}', '${escapeQuote(record.mother_smvs_id || '')}', '${escapeQuote(record.mandal_name)}', '${record.source}', '${record.id}')" class="btn-action btn-sm" style="background: var(--primary); color: white;"><i class="fas fa-image"></i> Digital Patrika</button>` : ''}
                `;

                rowsHtml += `
                    <tr>
                        <td>${escapeHTML(record.volunteer_name || 'N/A')}</td>
                        <td><strong>${escapeHTML(record.child_name)}</strong></td>
                        <td>${escapeHTML(record.mother_name)}</td>
                        <td>${escapeHTML(record.father_name)}</td>
                        <td class="center-col">
                            <input type="text" 
                                   inputmode="numeric" 
                                   pattern="[0-9]*" 
                                   id="child_id_${record.source}_${record.id}" 
                                   class="inline-id-input" 
                                   value="${escapeHTML(record.child_smvs_id || '')}" 
                                   placeholder="-" 
                                   onkeypress="return event.charCode >= 48 && event.charCode <= 57" 
                                   onkeyup="if(event.key === 'Enter') this.blur()" 
                                   onchange="saveInlineId('${record.id}', '${record.source}', this)" 
                            />
                        </td>
                        <td class="center-col">
                            <input type="text" 
                                   inputmode="numeric" 
                                   pattern="[0-9]*" 
                                   id="mother_id_${record.source}_${record.id}" 
                                   class="inline-id-input" 
                                   value="${escapeHTML(record.mother_smvs_id || '')}" 
                                   placeholder="-" 
                                   onkeypress="return event.charCode >= 48 && event.charCode <= 57" 
                                   onkeyup="if(event.key === 'Enter') this.blur()" 
                                   onchange="saveInlineId('${record.id}', '${record.source}', this)" 
                            />
                        </td>
                        <td class="center-col">
                            <input type="text" 
                                   inputmode="numeric" 
                                   pattern="[0-9]*" 
                                   id="father_id_${record.source}_${record.id}" 
                                   class="inline-id-input" 
                                   value="${escapeHTML(record.father_smvs_id || '')}" 
                                   placeholder="-" 
                                   onkeypress="return event.charCode >= 48 && event.charCode <= 57" 
                                   onkeyup="if(event.key === 'Enter') this.blur()" 
                                   onchange="saveInlineId('${record.id}', '${record.source}', this)" 
                            />
                        </td>
                        <td><span class="status-badge ${statusClass}">${record.status}</span></td>
                        <td class="center-col" style="white-space: nowrap; gap: 5px; display: flex; justify-content: center;">
                            ${actionBtns}
                        </td>
                    </tr>
                `;
            });
            
            tbody.innerHTML = rowsHtml;
            
            // Render Pagination
            if (data.pagination) {
                const paginationContainer = document.getElementById('paginationContainer');
                if (paginationContainer) {
                    renderTablePagination(data.pagination.current_page, data.pagination.total_pages, paginationContainer, 'loadRecords');
                }
            }
        } else {
            tbody.innerHTML = `<tr><td colspan="10" style="text-align: center; color: red; padding: 20px;"><strong>Server Error:</strong> ${data.message}</td></tr>`;
        }
    } catch (err) {
        loader.style.display = 'none';
        tbody.innerHTML = `<tr><td colspan="10" style="text-align: center; color: red; padding: 20px;"><strong>Client Error:</strong> ${err.message} <br> <small>Please try hard-refreshing the page (Ctrl+F5)</small></td></tr>`;
        console.error(err);
    }
}

function renderTablePagination(current, total, container, callbackName) {
    if (total <= 1) {
        container.innerHTML = '';
        return;
    }
    let html = '';
    if (current > 1) {
        html += `<button onclick="${callbackName}(${current - 1})" class="btn" style="padding: 8px 12px; background: #e2e8f0; margin: 0 5px;"><i class="fas fa-chevron-left"></i></button>`;
    }
    let start = Math.max(1, current - 2);
    let end = Math.min(total, current + 2);
    if (start > 1) {
        html += `<button onclick="${callbackName}(1)" class="btn" style="padding: 8px 12px; background: #e2e8f0; margin: 0 5px;">1</button>`;
        if (start > 2) html += `<span style="padding: 8px;">...</span>`;
    }
    for (let i = start; i <= end; i++) {
        if (i === current) {
            html += `<button class="btn btn-primary" style="padding: 8px 12px; pointer-events: none; margin: 0 5px;">${i}</button>`;
        } else {
            html += `<button onclick="${callbackName}(${i})" class="btn" style="padding: 8px 12px; background: #e2e8f0; margin: 0 5px;">${i}</button>`;
        }
    }
    if (end < total) {
        if (end < total - 1) html += `<span style="padding: 8px;">...</span>`;
        html += `<button onclick="${callbackName}(${total})" class="btn" style="padding: 8px 12px; background: #e2e8f0; margin: 0 5px;">${total}</button>`;
    }
    if (current < total) {
        html += `<button onclick="${callbackName}(${current + 1})" class="btn" style="padding: 8px 12px; background: #e2e8f0; margin: 0 5px;"><i class="fas fa-chevron-right"></i></button>`;
    }
    container.innerHTML = html;
}

function escapeQuote(str) {
    return String(str || '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
}

function escapeHTML(str) {
    if (!str) return '';
    return str.toString()
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function openAddModal() {
    document.getElementById('recordForm').reset();
    document.getElementById('recordId').value = '';
    document.getElementById('modalTitle').innerText = 'Add New Record';
    document.getElementById('recordModal').style.display = 'flex';
}

function editRecord(record) {
    document.getElementById('recordForm').reset();
    document.getElementById('recordId').value = record.id;
    document.getElementById('recordSource').value = record.source;
    document.getElementById('mandal_name').value = record.mandal_name;
    document.getElementById('volunteer_id').value = record.volunteer_id;
    document.getElementById('child_name').value = record.child_name;
    document.getElementById('mother_name').value = record.mother_name;
    document.getElementById('father_name').value = record.father_name;
    document.getElementById('child_smvs_id').value = record.child_smvs_id || '';
    document.getElementById('mother_smvs_id').value = record.mother_smvs_id || '';
    document.getElementById('father_smvs_id').value = record.father_smvs_id || '';
    
    if(document.getElementById('status')) {
        document.getElementById('status').value = record.status || 'approved';
    }
    
    document.getElementById('modalTitle').innerText = 'Edit Record';
    document.getElementById('recordModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('recordModal').style.display = 'none';
}

function openImportModal() {
    document.getElementById('importForm').reset();
    document.getElementById('importMessage').innerHTML = '';
    document.getElementById('importModal').style.display = 'flex';
}

function closeImportModal() {
    document.getElementById('importModal').style.display = 'none';
}

function closePreviewModal() {
    document.getElementById('previewModal').style.display = 'none';
    document.getElementById('cardPreviewContainer').innerHTML = '';
}

        function formatShortName(fullName) {
            if (!fullName) return '';
            const words = fullName.trim().split(/\s+/);
            
            if (words.length <= 2) return fullName;
            
            const lowerWords = words.map(w => w.toLowerCase());
            let titleIndexes = [];
            
            lowerWords.forEach((w, i) => {
                if (w === 'bhai' || w === 'ben' || w === 'kumar') {
                    titleIndexes.push(i);
                }
            });
            
            if (words.length >= 4) {
                if (titleIndexes.includes(1)) {
                    return words[0] + ' ' + words[1] + ' ' + words[words.length - 1];
                }
                return words[0] + ' ' + words[words.length - 1];
            }
            
            return words[0] + ' ' + words[2];
        }

        function getPatrikaHTML(d) {
            // Using a standard A4-like vertical ratio e.g., 1000x1414
            return `
                <div style="width: 400px; height: 565.6px; margin: 0 auto; overflow: hidden; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                    <div id="tempPatrikaCard_${d.id}" style="width: 1000px; height: 1414px; position: relative; font-family: 'Outfit', sans-serif; transform-origin: top left; transform: scale(0.4); background-color: #fff; overflow: hidden;">
                        <!-- Background Image (Fix for html2canvas) -->
                        <img src="${d.bgUrl}" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 0;" alt="Background">
                        
                        <!-- Vhala Valishri (Father Name) -->
                        <div style="position:absolute; top:33.2%; left:22%; width:32%; height:3%; display:flex; align-items:center; z-index: 1;">
                            <span style="font-family: 'Outfit', sans-serif; font-size:26px; font-weight:700; color:#1a237e;">${d.fatherName}</span>
                        </div>
                        
                        <!-- STD -->
                        <div style="position:absolute; top:33.2%; left:65%; width:10%; height:3%; display:flex; align-items:center; z-index: 1;">
                            <span style="font-family: 'Outfit', sans-serif; font-size:26px; font-weight:700; color:#1a237e;">${d.std}</span>
                        </div>

                        <!-- SR.N -->
                        <div style="position:absolute; top:33.2%; left:85%; width:10%; height:3%; display:flex; align-items:center; z-index: 1;">
                            <span style="font-family: 'Outfit', sans-serif; font-size:26px; font-weight:700; color:#c21a1a;">${d.token}</span>
                        </div>

                        <!-- Vhala Balika (Child Name) -->
                        <div style="position:absolute; top:36.5%; left:45%; width:45%; height:3%; display:flex; align-items:center; z-index: 1;">
                            <span style="font-family: 'Outfit', sans-serif; font-size:26px; font-weight:700; color:#1a237e;">${d.childName}</span>
                        </div>

                        <!-- Balak Global ID -->
                        <div style="position:absolute; top:69.5%; left:33%; width:60%; height:3%; display:flex; align-items:center; z-index: 1;">
                            <span style="font-family: 'Outfit', sans-serif; font-size:24px; font-weight:600; color:#1a237e;">${d.childId}</span>
                        </div>

                        <!-- Father Global ID -->
                        <div style="position:absolute; top:73.5%; left:33%; width:60%; height:3%; display:flex; align-items:center; z-index: 1;">
                            <span style="font-family: 'Outfit', sans-serif; font-size:24px; font-weight:600; color:#1a237e;">${d.fatherId}</span>
                        </div>

                        <!-- Mother Global ID -->
                        <div style="position:absolute; top:77.5%; left:33%; width:60%; height:3%; display:flex; align-items:center; z-index: 1;">
                            <span style="font-family: 'Outfit', sans-serif; font-size:24px; font-weight:600; color:#1a237e;">${d.motherId}</span>
                        </div>

                        <!-- Bal Mandal Name -->
                        <div style="position:absolute; top:82.5%; left:33%; width:60%; height:3%; display:flex; align-items:center; z-index: 1;">
                            <span style="font-family: 'Outfit', sans-serif; font-size:28px; font-weight:700; color:#1a237e;">${d.mandal}</span>
                        </div>
                    </div>
                </div>
            `;
        }

let patrikaData = {};

function generatePatrika(fatherName, std, token, childName, childId, fatherId, motherId, mandal, source = '', id = '') {
    patrikaData = {
        id: id || 'temp',
        fatherName: formatShortName(fatherName || ''),
        childName: childName || '',
        mandal: mandal || '',
        childId: childId || '',
        fatherId: fatherId || '',
        motherId: motherId || '',
        std: std || '',
        token: token || '',
        bgUrl: (typeof PATRIKA_BG_URL !== 'undefined') ? PATRIKA_BG_URL : '../assets/Balikamandal.webp'
    };

    const previewContainer = document.getElementById('cardPreviewContainer');
    previewContainer.innerHTML = getPatrikaHTML(patrikaData);

    document.getElementById('previewModal').style.display = 'flex';
}

async function downloadPatrikaCard(btn, e) {
    if (e) e.preventDefault();
    const originalBtnText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
    btn.style.pointerEvents = 'none';

    const container = document.createElement('div');
    container.style.position = 'absolute';
    container.style.left = '-9999px';
    container.style.top = '-9999px';
    
    let rawHTML = getPatrikaHTML(patrikaData);
    rawHTML = rawHTML.replace('transform: scale(0.4);', '');
    container.innerHTML = rawHTML;
    document.body.appendChild(container);

    const bgUrl = (typeof PATRIKA_BG_URL !== 'undefined') ? PATRIKA_BG_URL : '../assets/Balikamandal.webp';
    await new Promise((resolve) => {
        let img = new Image();
        img.onload = resolve;
        img.onerror = resolve;
        img.src = bgUrl;
    });

    try {
        const cardEl = container.querySelector('#tempPatrikaCard_' + patrikaData.id);
        const canvas = await html2canvas(cardEl, { scale: 2, useCORS: true, backgroundColor: null });
        const dataUrl = canvas.toDataURL("image/jpeg", 0.95);
        
        const link = document.createElement('a');
        link.href = dataUrl;
        link.download = `DigitalPatrika_${(patrikaData.childName || 'Card').replace(/\s+/g, '_')}.jpg`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    } catch (err) {
        console.error("Error generating JPG:", err);
        alert("Failed to generate JPG. Please try again.");
    } finally {
        document.body.removeChild(container);
        btn.innerHTML = originalBtnText;
        btn.style.pointerEvents = 'auto';
    }
}

async function saveInlineId(id, source, inputEl) {
    const childInput = document.getElementById(`child_id_${source}_${id}`);
    const motherInput = document.getElementById(`mother_id_${source}_${id}`);
    const fatherInput = document.getElementById(`father_id_${source}_${id}`);

    const childVal = childInput ? childInput.value.trim() : '';
    const motherVal = motherInput ? motherInput.value.trim() : '';
    const fatherVal = fatherInput ? fatherInput.value.trim() : '';

    if (inputEl) {
        inputEl.classList.remove('saved-success');
        inputEl.classList.add('saving');
    }

    const formData = new FormData();
    formData.append('id', id);
    formData.append('source', source);
    formData.append('child_smvs_id', childVal);
    formData.append('mother_smvs_id', motherVal);
    formData.append('father_smvs_id', fatherVal);

    try {
        const res = await fetch('ajax/inline-save-attendance.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            if (inputEl) {
                inputEl.classList.remove('saving');
                inputEl.classList.add('saved-success');
                setTimeout(() => inputEl.classList.remove('saved-success'), 1500);
            }

            // Update in-memory record data & Patrika button click handler
            const recordKey = `${source}_${id}`;
            const rec = currentRecordsMap[recordKey];
            if (rec) {
                rec.child_smvs_id = childVal;
                rec.mother_smvs_id = motherVal;
                rec.father_smvs_id = fatherVal;

                const patrikaBtn = document.getElementById(`patrika_btn_${source}_${id}`);
                if (patrikaBtn) {
                    patrikaBtn.setAttribute('onclick', `generatePatrika('${escapeQuote(rec.father_name)}', '${escapeQuote(rec.standard || rec.std || '')}', '${escapeQuote(rec.token_number || rec.token || '')}', '${escapeQuote(rec.child_name)}', '${escapeQuote(childVal)}', '${escapeQuote(fatherVal)}', '${escapeQuote(motherVal)}', '${escapeQuote(rec.mandal_name)}', '${source}', '${id}')`);
                }
            }
        } else {
            alert(data.message || 'Failed to update ID.');
            if (inputEl) inputEl.classList.remove('saving');
        }
    } catch (err) {
        console.error(err);
        alert('Request failed while updating ID.');
        if (inputEl) inputEl.classList.remove('saving');
    }
}
