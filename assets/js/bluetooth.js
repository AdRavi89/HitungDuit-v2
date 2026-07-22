/**
 * Money Counter - Web Bluetooth ESC/POS Printer Driver
 */

(function() {
    let printerDevice = null;
    let writeCharacteristic = null;

    // ESC/POS Commands
    const ESC = 0x1B;
    const GS = 0x1D;
    const LF = 0x0A;
    
    const CMD_INIT = new Uint8Array([ESC, 0x40]); // ESC @
    const CMD_ALIGN_LEFT = new Uint8Array([ESC, 0x61, 0x00]);
    const CMD_ALIGN_CENTER = new Uint8Array([ESC, 0x61, 0x01]);
    const CMD_ALIGN_RIGHT = new Uint8Array([ESC, 0x61, 0x02]);
    const CMD_BOLD_ON = new Uint8Array([ESC, 0x45, 0x01]);
    const CMD_BOLD_OFF = new Uint8Array([ESC, 0x45, 0x00]);
    const CMD_SIZE_NORMAL = new Uint8Array([GS, 0x21, 0x00]);
    const CMD_SIZE_LARGE = new Uint8Array([GS, 0x21, 0x11]); // Double height, double width
    const CMD_FEED_AND_CUT = new Uint8Array([ESC, 0x64, 0x03]); // Feed 3 lines

    // Helper: Convert string to Uint8Array using CP437 or standard text encoder
    function textToBytes(text) {
        const encoder = new TextEncoder();
        return encoder.encode(text);
    }

    // Helper: Send data in small 20-byte chunks to avoid BLE buffer overflow
    async function writeRaw(characteristic, bytes) {
        const chunkSize = 20;
        for (let i = 0; i < bytes.length; i += chunkSize) {
            const chunk = bytes.slice(i, i + chunkSize);
            await characteristic.writeValueWithoutResponse(chunk);
            // Small pause (15ms) to let printer buffer process
            await new Promise(resolve => setTimeout(resolve, 15));
        }
    }

    // Update Bluetooth button UI state
    function updateBluetoothUI(connected) {
        const btn = document.getElementById('btn-bluetooth-connect');
        const text = document.getElementById('bluetooth-status-text');
        
        if (!btn || !text) return;

        if (connected) {
            btn.className = 'btn btn-success btn-sm rounded-pill px-3 py-2 shadow-sm';
            text.textContent = 'Printer Terhubung';
            btn.innerHTML = '<i class="bi bi-bluetooth me-1"></i> Terhubung';
        } else {
            btn.className = 'btn btn-outline-primary btn-sm rounded-pill px-3 py-2 shadow-sm';
            text.textContent = 'Hubungkan Printer';
            btn.innerHTML = '<i class="bi bi-bluetooth me-1"></i> Hubungkan Printer';
        }
    }

    // Disconnect Handler
    function onDisconnected() {
        console.log('Bluetooth Printer disconnected');
        printerDevice = null;
        writeCharacteristic = null;
        updateBluetoothUI(false);
        if (typeof window.showToast === 'function') {
            window.showToast('Printer terputus.', 'warning');
        }
    }

    // Pair & Connect to Bluetooth Printer
    async function connectPrinter() {
        if (printerDevice && printerDevice.gatt.connected && writeCharacteristic) {
            // Already connected, ask if user wants to disconnect
            if (confirm('Printer sudah terhubung. Ingin memutuskan koneksi?')) {
                printerDevice.gatt.disconnect();
            }
            return;
        }

        try {
            console.log('Requesting Bluetooth Device...');
            // Standard custom service UUID for most thermal Bluetooth printers
            const serviceUUID = '000018f0-0000-1000-8000-00805f9b34fb';
            
            const device = await navigator.bluetooth.requestDevice({
                acceptAllDevices: true,
                optionalServices: [serviceUUID]
            });

            updateBluetoothUI(false);
            const btn = document.getElementById('btn-bluetooth-connect');
            if (btn) btn.innerHTML = '<i class="bi bi-arrow-repeat spin me-1"></i> Menghubungkan...';

            console.log('Connecting to GATT Server...');
            printerDevice = device;
            device.addEventListener('gattserverdisconnected', onDisconnected);
            
            const server = await device.gatt.connect();

            console.log('Getting Services...');
            // Attempt to look for services and find a writeable characteristic
            let primaryService = null;
            try {
                primaryService = await server.getPrimaryService(serviceUUID);
            } catch (e) {
                // Fallback: Query all services and find any with write characteristics
                console.log('Target service not found. Searching all primary services...');
                const services = await server.getPrimaryServices();
                for (const s of services) {
                    const chars = await s.getCharacteristics();
                    for (const c of chars) {
                        if (c.properties.write || c.properties.writeWithoutResponse) {
                            primaryService = s;
                            writeCharacteristic = c;
                            break;
                        }
                    }
                    if (writeCharacteristic) break;
                }
            }

            if (!writeCharacteristic && primaryService) {
                console.log('Getting Characteristics...');
                const characteristics = await primaryService.getCharacteristics();
                for (const char of characteristics) {
                    if (char.properties.write || char.properties.writeWithoutResponse) {
                        writeCharacteristic = char;
                        break;
                    }
                }
            }

            if (!writeCharacteristic) {
                throw new Error('Karakteristik write printer tidak ditemukan.');
            }

            console.log('Printer connected successfully!');
            updateBluetoothUI(true);
            
            if (typeof window.showToast === 'function') {
                window.showToast('Printer berhasil dihubungkan!', 'success');
            }

            // Test print short buzz
            await writeRaw(writeCharacteristic, CMD_INIT);

        } catch (error) {
            console.error('Bluetooth connection failed:', error);
            updateBluetoothUI(false);
            if (typeof window.showToast === 'function') {
                window.showToast('Gagal menghubungkan printer: ' + error.message, 'danger');
            }
        }
    }

    // Helper: Pad text for aligning left and right columns (e.g. 58mm / 32 columns)
    function formatLineLR(leftText, rightText, width = 32) {
        const spaceLength = width - (leftText.length + rightText.length);
        if (spaceLength <= 0) {
            return leftText.slice(0, width - rightText.length - 1) + ' ' + rightText;
        }
        return leftText + ' '.repeat(spaceLength) + rightText;
    }

    // Compile Print Bytes for ESC/POS Receipt (58mm default)
    function compileReceiptBytes(transaction) {
        const bytesList = [];

        const addBytes = (bytes) => bytesList.push(...bytes);
        const addText = (text) => bytesList.push(...textToBytes(text));

        // 1. Initialize
        addBytes(CMD_INIT);
        
        // 2. Title Header (Large & Center)
        addBytes(CMD_ALIGN_CENTER);
        addBytes(CMD_SIZE_LARGE);
        addBytes(CMD_BOLD_ON);
        addText("MONEY COUNTER\n");
        addBytes(CMD_SIZE_NORMAL);
        addBytes(CMD_BOLD_OFF);
        addText("================================\n"); // 32 characters

        // 3. Metadata (Left aligned)
        addBytes(CMD_ALIGN_LEFT);
        addText(`Nama: ${transaction.nama_pengguna}\n`);
        addText(`Tgl : ${transaction.tanggal}\n`);
        addText("--------------------------------\n");

        // 4. Denominations list
        let details = {};
        if (typeof transaction.detail === 'string') {
            details = JSON.parse(transaction.detail);
        } else {
            details = transaction.detail;
        }

        // Sort descending by nominal, putting kertas first if equal
        const sortedKeys = Object.keys(details).sort((a, b) => {
            const a_parts = a.split('_');
            const b_parts = b.split('_');
            const a_nom = parseInt(a_parts[0], 10);
            const b_nom = parseInt(b_parts[0], 10);
            if (a_nom === b_nom) {
                return a_parts[1] === 'kertas' ? -1 : 1;
            }
            return b_nom - a_nom;
        });

        addText("Detail Uang:\n");
        sortedKeys.forEach(key => {
            const qty = details[key];
            const parts = key.split('_');
            const nominal = parseInt(parts[0], 10);
            const type = parts[1] || '';
            
            let label = new Intl.NumberFormat('id-ID').format(nominal);
            if (nominal === 1000) {
                label += (type === 'kertas' ? ' Kertas' : (type === 'koin' ? ' Koin' : ''));
            }
            
            const leftStr = `${label} x ${qty}`;
            const rightStr = "Rp" + new Intl.NumberFormat('id-ID').format(nominal * qty);
            addText(formatLineLR(leftStr, rightStr) + "\n");
        });
        addText("--------------------------------\n");

        // 5. Totals
        const txtTotalKertas = "Rp" + new Intl.NumberFormat('id-ID').format(transaction.total_kertas || 0);
        const txtTotalKoin = "Rp" + new Intl.NumberFormat('id-ID').format(transaction.total_koin || 0);
        const txtGrandTotal = "Rp" + new Intl.NumberFormat('id-ID').format(transaction.grand_total || 0);

        addText(formatLineLR("TOTAL KERTAS", txtTotalKertas) + "\n");
        addText(formatLineLR("TOTAL KOIN", txtTotalKoin) + "\n");
        addBytes(CMD_BOLD_ON);
        addText(formatLineLR("GRAND TOTAL", txtGrandTotal) + "\n");
        addBytes(CMD_BOLD_OFF);
        addText("================================\n");
        
        // 6. Footer message
        addBytes(CMD_ALIGN_CENTER);
        addText("Terima Kasih\n");
        addText("\n\n"); // feeds
        addBytes(CMD_FEED_AND_CUT);

        return new Uint8Array(bytesList);
    }

    // Print Receipt API
    async function printReceipt(transaction) {
        if (!printerDevice || !printerDevice.gatt.connected || !writeCharacteristic) {
            console.log('Printer is not connected, skipping auto bluetooth print.');
            return false;
        }

        try {
            console.log('Printing receipt...');
            const receiptBytes = compileReceiptBytes(transaction);
            await writeRaw(writeCharacteristic, receiptBytes);
            console.log('Receipt printed successfully!');
            return true;
        } catch (error) {
            console.error('Failed to print receipt:', error);
            if (typeof window.showToast === 'function') {
                window.showToast('Gagal mencetak: ' + error.message, 'danger');
            }
            return false;
        }
    }

    // Set up button bindings when ready
    document.addEventListener('DOMContentLoaded', () => {
        const connectBtn = document.getElementById('btn-bluetooth-connect');
        if (connectBtn) {
            connectBtn.addEventListener('click', connectPrinter);
        }
    });

    // Expose APIs
    window.bluetoothPrinter = {
        connect: connectPrinter,
        print: printReceipt,
        isConnected: () => !!(printerDevice && printerDevice.gatt.connected && writeCharacteristic)
    };
})();
