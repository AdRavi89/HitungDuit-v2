/**
 * Money Counter - Reactive Calculation Engine & Integrated Save Flow
 */

document.addEventListener('DOMContentLoaded', () => {
    // DOM Elements
    const denomRows = document.querySelectorAll('.denom-row');
    const resetBtn = document.getElementById('btn-reset-form');
    
    // Summary Elements
    const summaryTotalKertas = document.getElementById('summary-total-kertas');
    const summaryTotalKoin = document.getElementById('summary-total-koin');
    const summaryTotalItem = document.getElementById('summary-total-item');
    const summaryGrandTotal = document.getElementById('summary-grand-total');
    
    // Badge Elements
    const badgeKertas = document.getElementById('subtotal-kertas-badge');
    const badgeKoin = document.getElementById('subtotal-koin-badge');

    // State Variables
    let totalsState = {
        totalKertas: 0,
        totalKoin: 0,
        totalItem: 0,
        grandTotal: 0,
        breakdown: {} // { '100000': 5, '50000': 2 }
    };

    // Helper: Format to Indonesian Rupiah
    function formatRupiah(value) {
        return 'Rp' + new Intl.NumberFormat('id-ID').format(value);
    }

    // Helper: Calculate everything
    function calculate() {
        let sumKertas = 0;
        let sumKoin = 0;
        let sumItem = 0;
        const breakdown = {};

        denomRows.forEach(row => {
            const nominal = parseInt(row.getAttribute('data-nominal'), 10);
            const type = row.getAttribute('data-type');
            const qtyInput = row.querySelector('.input-qty');
            let qty = parseInt(qtyInput.value, 10);

            if (isNaN(qty) || qty < 0) {
                qty = 0;
            }

            const subtotal = nominal * qty;
            row.querySelector('.subtotal-text').textContent = formatRupiah(subtotal);

            if (qty > 0) {
                breakdown[nominal + '_' + type] = qty;
            }

            sumItem += qty;
            if (type === 'kertas') {
                sumKertas += subtotal;
            } else if (type === 'koin') {
                sumKoin += subtotal;
            }
        });

        const grandTotal = sumKertas + sumKoin;

        // Update State
        totalsState = {
            totalKertas: sumKertas,
            totalKoin: sumKoin,
            totalItem: sumItem,
            grandTotal: grandTotal,
            breakdown: breakdown
        };

        // Update UI
        summaryTotalKertas.textContent = formatRupiah(sumKertas);
        summaryTotalKoin.textContent = formatRupiah(sumKoin);
        summaryTotalItem.textContent = sumItem;
        summaryGrandTotal.textContent = formatRupiah(grandTotal);

        badgeKertas.textContent = formatRupiah(sumKertas);
        badgeKoin.textContent = formatRupiah(sumKoin);
    }

    // Event Delegation for Plus / Minus buttons
    denomRows.forEach(row => {
        const qtyInput = row.querySelector('.input-qty');
        const plusBtn = row.querySelector('.btn-plus');
        const minusBtn = row.querySelector('.btn-minus');

        plusBtn.addEventListener('click', () => {
            let val = parseInt(qtyInput.value, 10);
            if (isNaN(val) || val < 0) val = 0;
            qtyInput.value = val + 1;
            calculate();
        });

        minusBtn.addEventListener('click', () => {
            let val = parseInt(qtyInput.value, 10);
            if (isNaN(val) || val <= 0) val = 0;
            else qtyInput.value = val - 1;
            calculate();
        });

        qtyInput.addEventListener('input', () => {
            let val = parseInt(qtyInput.value, 10);
            if (val < 0) qtyInput.value = 0;
            calculate();
        });

        qtyInput.addEventListener('blur', () => {
            if (qtyInput.value === '' || parseInt(qtyInput.value, 10) < 0) {
                qtyInput.value = 0;
                calculate();
            }
        });
    });

    // Reset Action
    function resetForm() {
        denomRows.forEach(row => {
            row.querySelector('.input-qty').value = 0;
        });
        calculate();
    }

    // Helper: Browser local download for backup TXT file
    function downloadBackupTxt(filename, textContent) {
        const blob = new Blob([textContent], { type: 'text/plain;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    }

    // Save & Print Callback (Invoked from popup.js modal success)
    async function handleConfirmSave(operatorName) {
        try {
            // Prepare payload
            const payload = {
                nama_pengguna: operatorName,
                total_kertas: totalsState.totalKertas,
                total_koin: totalsState.totalKoin,
                total_item: totalsState.totalItem,
                grand_total: totalsState.grandTotal,
                detail: totalsState.breakdown
            };

            // 1. Save to Database (Server creates backup/ file as well)
            const result = await window.api.save(payload);
            
            if (result.success) {
                // 2. Print over Bluetooth if connected
                if (window.bluetoothPrinter && window.bluetoothPrinter.isConnected()) {
                    const printData = {
                        no_transaksi: result.no_transaksi,
                        nama_pengguna: result.nama_pengguna,
                        tanggal: result.tanggal,
                        total_kertas: payload.total_kertas,
                        total_koin: payload.total_koin,
                        total_item: payload.total_item,
                        grand_total: payload.grand_total,
                        detail: payload.detail
                    };
                    await window.bluetoothPrinter.print(printData);
                }

                // 3. Download Backup TXT File locally
                downloadBackupTxt(result.txt_filename, result.txt_content);

                // 4. Reset Inputs
                resetForm();

                // 5. Success Notification Toast
                if (typeof window.showToast === 'function') {
                    window.showToast('Transaksi Berhasil Dicetak & Disimpan!', 'success');
                }
            }
        } catch (error) {
            console.error('Error in Cetak & Simpan flow:', error);
            if (typeof window.showToast === 'function') {
                window.showToast('Gagal: ' + error.message, 'danger');
            }
        }
    }

    resetBtn.addEventListener('click', resetForm);

    // Initial Calculation
    calculate();

    // Expose components and callback functions to window scope
    window.moneyCounter = {
        getTotalsState: () => totalsState,
        reset: resetForm,
        onConfirmSave: handleConfirmSave
    };
});
