/**
 * Money Counter - Modal & Toast UI Manager
 */

document.addEventListener('DOMContentLoaded', () => {
    // Modal Instance
    const nameModalEl = document.getElementById('nameModal');
    const nameModal = new bootstrap.Modal(nameModalEl);
    const formNameConfirm = document.getElementById('form-name-confirm');
    const inputNama = document.getElementById('input-nama-pengguna');
    const btnCetakSimpan = document.getElementById('btn-cetak-simpan');

    // Toast Elements
    const toastEl = document.getElementById('statusToast');
    const toastMessage = document.getElementById('toast-message');
    const toastIcon = document.getElementById('toast-icon');

    // Expose a global showToast function
    window.showToast = function(message, type = 'success') {
        toastMessage.textContent = message;
        
        // Reset classes
        toastEl.className = 'toast align-items-center text-white border-0 shadow-lg';
        toastIcon.className = 'bi me-2';
        
        // Remove text-dark default (if any)
        toastEl.classList.remove('text-dark');
        
        if (type === 'success') {
            toastEl.classList.add('bg-success');
            toastIcon.classList.add('bi-check-circle-fill');
        } else if (type === 'danger' || type === 'error') {
            toastEl.classList.add('bg-danger');
            toastIcon.classList.add('bi-exclamation-triangle-fill');
        } else {
            toastEl.classList.add('bg-warning', 'text-dark');
            toastIcon.classList.add('bi-exclamation-circle-fill');
        }

        const toastInstance = new bootstrap.Toast(toastEl, { delay: 3000 });
        toastInstance.show();
    };

    // Click "Cetak & Simpan" from main screen
    btnCetakSimpan.addEventListener('click', () => {
        const state = window.moneyCounter.getTotalsState();
        if (state.grandTotal <= 0) {
            window.showToast('Masukkan jumlah uang terlebih dahulu!', 'warning');
            return;
        }
        
        // Open modal
        nameModal.show();
        
        // Focus on username input after modal is shown
        setTimeout(() => {
            inputNama.focus();
        }, 500);
    });

    // Form submit inside Modal
    formNameConfirm.addEventListener('submit', (e) => {
        e.preventDefault();
        const nama = inputNama.value.trim();
        if (!nama) {
            window.showToast('Nama operator harus diisi!', 'warning');
            return;
        }

        nameModal.hide();
        
        // Trigger save and print pipeline in main app
        if (window.moneyCounter && typeof window.moneyCounter.onConfirmSave === 'function') {
            window.moneyCounter.onConfirmSave(nama);
        }
    });

    // Reset name modal input when closed
    nameModalEl.addEventListener('hidden.bs.modal', () => {
        inputNama.value = '';
    });
});
