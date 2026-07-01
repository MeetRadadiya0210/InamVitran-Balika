let currentRecordPage = 1;
let currentSearchTerm = '';
let searchTimeout;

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
                    <button onclick='editRecord(${JSON.stringify(record).replace(/'/g, "&apos;")})' class="btn-action btn-edit btn-sm" title="Edit Record"><i class="fas fa-edit"></i> Edit</button>
                    ${CARD_GENERATION_ENABLED ? `<button onclick="generateCard('${record.id}', '${escapeQuote(record.child_name)}', '${escapeQuote(record.mother_name)}', '${escapeQuote(record.father_name)}', '${escapeQuote(record.child_smvs_id)}', '${escapeQuote(record.mother_smvs_id)}', '${escapeQuote(record.father_smvs_id)}', '${escapeQuote(record.mandal_name)}')" class="btn-action btn-sm"><i class="fas fa-id-card"></i> Create Card</button>` : ''}
                `;

                rowsHtml += `
                    <tr>
                        <td>${escapeHTML(record.volunteer_name || 'N/A')}</td>
                        <td><strong>${escapeHTML(record.child_name)}</strong></td>
                        <td>${escapeHTML(record.mother_name)}</td>
                        <td>${escapeHTML(record.father_name)}</td>
                        <td><span style="font-family: monospace; background: #f1f5f9; padding: 2px 6px; border-radius: 4px;">${escapeHTML(record.child_smvs_id || '-')}</span></td>
                        <td><span style="font-family: monospace; background: #f1f5f9; padding: 2px 6px; border-radius: 4px;">${escapeHTML(record.mother_smvs_id || '-')}</span></td>
                        <td><span style="font-family: monospace; background: #f1f5f9; padding: 2px 6px; border-radius: 4px;">${escapeHTML(record.father_smvs_id || '-')}</span></td>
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
        }
    } catch (err) {
        loader.style.display = 'none';
        tbody.innerHTML = `<tr><td colspan="10" style="text-align: center; color: red;">Failed to load records.</td></tr>`;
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
    return (str || '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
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

// Generate Card using HTML2Canvas and show preview
async function generateCard(id, childName, motherName, fatherName, childId, motherId, fatherId, mandalName) {
    // Improved layout to fit properly in the image template
    const layout = {
        pos_child_name: { top: '37%', left: '33%', width: '35%', align: 'left' },
        pos_mandal_name: { top: '91%', left: '50%', width: '80%', align: 'center' },
        pos_mother_name: { top: '53.5%', left: '33%', width: '35%', align: 'left' },
        pos_father_name: { top: '69.5%', left: '33%', width: '35%', align: 'left' },
        pos_child_id: { top: '37%', left: '71%', width: '25%', align: 'left' },
        pos_mother_id: { top: '53.5%', left: '71%', width: '25%', align: 'left' },
        pos_father_id: { top: '69.5%', left: '71%', width: '25%', align: 'left' },
    };

    const container = document.createElement('div');
    container.style.position = 'absolute';
    container.style.left = '-9999px';
    container.style.top = '-9999px';
    
    // Add text-overflow properties to ensure text stays within bounds
    container.innerHTML = `
        <div id="tempCard_${id}" style="width: 600px; height: 850px; background-image: url('../assets/attendance.webp'); background-size: 100% 100%; position: relative; font-family: 'Outfit', sans-serif;">
            <div style="position: absolute; top: ${layout.pos_child_name.top}; left: ${layout.pos_child_name.left}; width: ${layout.pos_child_name.width}; text-align: ${layout.pos_child_name.align}; font-weight: 700; color: #000; font-size: 16px; transform: ${layout.pos_child_name.align === 'center' ? 'translate(-50%, -50%)' : 'translateY(-50%)'}; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${childName}</div>
            <div style="position: absolute; top: ${layout.pos_mandal_name.top}; left: ${layout.pos_mandal_name.left}; width: ${layout.pos_mandal_name.width}; text-align: ${layout.pos_mandal_name.align}; font-weight: 700; color: #fff; font-size: 18px; transform: translate(-50%, -50%); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${mandalName}</div>
            
            <div style="position: absolute; top: ${layout.pos_mother_name.top}; left: ${layout.pos_mother_name.left}; width: ${layout.pos_mother_name.width}; text-align: ${layout.pos_mother_name.align}; font-weight: 700; color: #000; font-size: 16px; transform: translateY(-50%); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${motherName}</div>
            <div style="position: absolute; top: ${layout.pos_father_name.top}; left: ${layout.pos_father_name.left}; width: ${layout.pos_father_name.width}; text-align: ${layout.pos_father_name.align}; font-weight: 700; color: #000; font-size: 16px; transform: translateY(-50%); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${fatherName}</div>
            
            <div style="position: absolute; top: ${layout.pos_child_id.top}; left: ${layout.pos_child_id.left}; width: ${layout.pos_child_id.width}; text-align: ${layout.pos_child_id.align}; font-weight: 700; color: #c21a1a; font-size: 16px; transform: translateY(-50%); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${childId || ''}</div>
            <div style="position: absolute; top: ${layout.pos_mother_id.top}; left: ${layout.pos_mother_id.left}; width: ${layout.pos_mother_id.width}; text-align: ${layout.pos_mother_id.align}; font-weight: 700; color: #c21a1a; font-size: 16px; transform: translateY(-50%); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${motherId || ''}</div>
            <div style="position: absolute; top: ${layout.pos_father_id.top}; left: ${layout.pos_father_id.left}; width: ${layout.pos_father_id.width}; text-align: ${layout.pos_father_id.align}; font-weight: 700; color: #c21a1a; font-size: 16px; transform: translateY(-50%); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${fatherId || ''}</div>
        </div>
    `;
    document.body.appendChild(container);

    try {
        const cardEl = document.getElementById('tempCard_' + id);
        
        // Wait for image to load to ensure it renders correctly
        await new Promise(resolve => setTimeout(resolve, 300));
        
        const canvas = await html2canvas(cardEl, { scale: 1.5, useCORS: true, backgroundColor: null });
        const dataUrl = canvas.toDataURL('image/jpeg', 0.95);
        
        // Populate and show Preview Modal
        const previewContainer = document.getElementById('cardPreviewContainer');
        previewContainer.innerHTML = '';
        
        // Create an image element from canvas to show in preview
        const img = document.createElement('img');
        img.src = dataUrl;
        img.style.maxWidth = '100%';
        img.style.display = 'block';
        previewContainer.appendChild(img);
        
        // Setup Download Link
        const downloadLink = document.getElementById('downloadCardLink');
        downloadLink.download = `Attendance_Card_${childName.replace(/\s+/g, '_')}.jpg`;
        downloadLink.href = dataUrl;
        
        document.getElementById('previewModal').style.display = 'flex';
        
    } catch (e) {
        console.error(e);
        alert('Failed to generate image. Please ensure assets/attendance.webp exists.');
    } finally {
        document.body.removeChild(container);
    }
}
