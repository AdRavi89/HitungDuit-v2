/**
 * Money Counter - API Client Wrapper
 */

const Api = {
    /**
     * Send transaction details to the save endpoint
     * @param {Object} data - Transaction fields
     * @returns {Promise<Object>} JSON response
     */
    save: async (data) => {
        const formData = new FormData();
        formData.append('nama_pengguna', data.nama_pengguna);
        formData.append('total_kertas', data.total_kertas);
        formData.append('total_koin', data.total_koin);
        formData.append('total_item', data.total_item);
        formData.append('grand_total', data.grand_total);
        formData.append('detail', JSON.stringify(data.detail));

        const response = await fetch('save.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Gagal menyimpan transaksi ke server.');
        }

        return result;
    },

    /**
     * Request deletion of a transaction by ID
     * @param {number|string} id - Transaction Database ID
     * @returns {Promise<Object>} JSON response
     */
    delete: async (id) => {
        const formData = new FormData();
        formData.append('id', id);

        const response = await fetch('delete.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Gagal menghapus transaksi dari server.');
        }

        return result;
    }
};

// Expose to global scope
window.api = Api;
