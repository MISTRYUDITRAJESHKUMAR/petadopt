// ============================================
// PET ADOPTION SYSTEM — GLOBAL JAVASCRIPT
// ============================================

// Determine base URL for AJAX calls
// PHP pages should set: window.BASE_URL = '<?= BASE_URL ?>';
// Fallback: auto-detect from current path
(function() {
    if (!window.BASE_URL) {
        const path = window.location.pathname;
        // Find the project folder name in URL
        const parts = path.split('/');
        // Check if we're in a subdirectory (owner, admin, actions)
        const subs = ['owner', 'admin', 'actions'];
        let base = '/';
        for (let i = 0; i < parts.length; i++) {
            if (subs.includes(parts[i])) {
                base = parts.slice(0, i).join('/') + '/';
                break;
            } else if (parts[i].endsWith('.php') || parts[i] === '') {
                base = parts.slice(0, i).join('/') + '/';
                if (base === '/') base = parts.slice(0, Math.max(1, i)).join('/') + '/';
                break;
            }
        }
        window.BASE_URL = base;
    }
})();

document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // HAMBURGER MOBILE NAV
    // ==========================================
    const hamburger = document.getElementById('hamburger');
    const mobileNav = document.getElementById('mobileNav');

    if (hamburger && mobileNav) {
        hamburger.addEventListener('click', function () {
            hamburger.classList.toggle('active');
            mobileNav.classList.toggle('open');
        });

        // Close on outside click
        document.addEventListener('click', function (e) {
            if (!hamburger.contains(e.target) && !mobileNav.contains(e.target)) {
                hamburger.classList.remove('active');
                mobileNav.classList.remove('open');
            }
        });
    }

    // ==========================================
    // AUTO DISMISS ALERTS
    // ==========================================
    document.querySelectorAll('.alert[data-autodismiss]').forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-8px)';
            setTimeout(() => alert.remove(), 400);
        }, 4000);
    });

    // ==========================================
    // IMAGE UPLOAD PREVIEW
    // ==========================================
    const uploadInput = document.getElementById('pet_image');
    const uploadPreview = document.getElementById('imagePreview');
    const uploadArea = document.getElementById('uploadArea');

    if (uploadInput && uploadPreview) {
        uploadInput.addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    uploadPreview.src = e.target.result;
                    uploadPreview.style.display = 'block';
                    if (uploadArea) uploadArea.querySelector('.upload-placeholder').style.display = 'none';
                };
                reader.readAsDataURL(file);
            }
        });

        // Drag & drop
        if (uploadArea) {
            uploadArea.addEventListener('dragover', function (e) {
                e.preventDefault();
                uploadArea.classList.add('dragging');
            });
            uploadArea.addEventListener('dragleave', function () {
                uploadArea.classList.remove('dragging');
            });
            uploadArea.addEventListener('drop', function (e) {
                e.preventDefault();
                uploadArea.classList.remove('dragging');
                if (e.dataTransfer.files.length) {
                    uploadInput.files = e.dataTransfer.files;
                    uploadInput.dispatchEvent(new Event('change'));
                }
            });
            uploadArea.addEventListener('click', function () {
                uploadInput.click();
            });
        }
    }

    // ==========================================
    // CHAT AUTO-SCROLL & POLLING
    // ==========================================
    const chatMessages = document.getElementById('chatMessages');

    function scrollToBottom() {
        if (chatMessages) {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
    }

    scrollToBottom();

    // ==========================================
    // CHAT SEND MESSAGE (AJAX)
    // ==========================================
    const chatForm = document.getElementById('chatForm');
    const chatInput = document.getElementById('chatInput');
    const sendBtn = document.getElementById('sendBtn');

    if (chatForm) {
        chatForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const msg = chatInput.value.trim();
            if (!msg) return;

            sendBtn.disabled = true;
            sendBtn.innerHTML = '<div class="spinner"></div>';

            const formData = new FormData(chatForm);

            fetch(window.BASE_URL + 'actions/send-message-action.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    chatInput.value = '';
                    appendMessage(data.message);
                    scrollToBottom();
                } else {
                    showToast(data.message || 'Failed to send message', 'error');
                }
            })
            .catch(() => showToast('Network error', 'error'))
            .finally(() => {
                sendBtn.disabled = false;
                sendBtn.innerHTML = '<svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><path d="M2 21l21-9L2 3v7l15 2-15 2v7z"/></svg>';
            });
        });
    }

    function appendMessage(msg) {
        if (!chatMessages) return;
        const div = document.createElement('div');
        div.className = 'message-bubble sent fade-in';
        div.innerHTML = `
            <div class="bubble-text">${escapeHtml(msg.message_text)}</div>
            <div class="bubble-time">just now</div>
        `;
        chatMessages.appendChild(div);
    }

    // Poll for new messages
    let lastMessageId = document.getElementById('lastMessageId')
        ? parseInt(document.getElementById('lastMessageId').value) : 0;

    function pollMessages() {
        const petId = document.getElementById('chatPetId');
        const receiverId = document.getElementById('chatReceiverId');
        if (!chatMessages || !petId || !receiverId) return;

        fetch(window.BASE_URL + `actions/get-messages.php?pet_id=${petId.value}&receiver_id=${receiverId.value}&last_id=${lastMessageId}`)
        .then(res => res.json())
        .then(data => {
            if (data.messages && data.messages.length > 0) {
                data.messages.forEach(msg => {
                    const div = document.createElement('div');
                    div.className = 'message-bubble received fade-in';
                    div.innerHTML = `
                        <div class="bubble-text">${escapeHtml(msg.message_text)}</div>
                        <div class="bubble-time">${msg.time_ago}</div>
                    `;
                    chatMessages.appendChild(div);
                    lastMessageId = Math.max(lastMessageId, parseInt(msg.message_id));
                });
                scrollToBottom();
            }
        })
        .catch(() => {});
    }

    if (chatMessages) {
        setInterval(pollMessages, 4000);
    }

    // ==========================================
    // WALLET AMOUNT QUICK SELECT
    // ==========================================
    document.querySelectorAll('.quick-amount').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.quick-amount').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            const amountInput = document.getElementById('walletAmount');
            if (amountInput) amountInput.value = this.dataset.amount;
        });
    });

    // ==========================================
    // CONFIRM DIALOGS
    // ==========================================
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(this.dataset.confirm)) {
                e.preventDefault();
            }
        });
    });

    // ==========================================
    // TOAST NOTIFICATIONS
    // ==========================================
    function showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <span>${type === 'success' ? '✅' : '❌'}</span>
            <span>${escapeHtml(message)}</span>
        `;
        document.body.appendChild(toast);
        setTimeout(() => toast.classList.add('show'), 10);
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, 3500);
    }

    window.showToast = showToast;

    // ==========================================
    // SEARCH FILTER (Client-side)
    // ==========================================
    const searchInput = document.getElementById('searchPets');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const query = this.value.toLowerCase();
            document.querySelectorAll('.pet-card-wrap').forEach(function (card) {
                const text = card.textContent.toLowerCase();
                card.style.display = text.includes(query) ? '' : 'none';
            });
        });
    }

    // Status filter
    const statusFilter = document.getElementById('statusFilter');
    if (statusFilter) {
        statusFilter.addEventListener('change', function () {
            const val = this.value.toLowerCase();
            document.querySelectorAll('.pet-card-wrap').forEach(function (card) {
                if (!val || card.dataset.status === val) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    }

    // ==========================================
    // INLINE STATUS UPDATE (owner manage-pets)
    // ==========================================
    document.querySelectorAll('.status-select').forEach(function (sel) {
        sel.addEventListener('change', function () {
            const petId = this.dataset.petId;
            const newStatus = this.value;
            const original = this.dataset.original;

            if (!confirm(`Change pet status to "${newStatus}"?`)) {
                this.value = original;
                return;
            }

            fetch(window.BASE_URL + 'actions/update-pet-status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `pet_id=${petId}&status=${newStatus}`
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.dataset.original = newStatus;
                    showToast('Status updated successfully!', 'success');
                } else {
                    this.value = original;
                    showToast(data.message || 'Failed to update status', 'error');
                }
            })
            .catch(() => { this.value = original; showToast('Error updating status', 'error'); });
        });
    });

    // ==========================================
    // UTILITY
    // ==========================================
    function escapeHtml(str) {
        const div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }
});

// ============================================
// TOAST CSS (injected dynamically)
// ============================================
(function () {
    const style = document.createElement('style');
    style.textContent = `
        .toast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: white;
            padding: 14px 20px;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.9rem;
            font-weight: 500;
            font-family: 'Inter', sans-serif;
            z-index: 9999;
            transform: translateY(20px);
            opacity: 0;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            max-width: 320px;
            border-left: 4px solid #10B981;
        }
        .toast.toast-error { border-left-color: #EF4444; }
        .toast.show { transform: translateY(0); opacity: 1; }
    `;
    document.head.appendChild(style);
})();
