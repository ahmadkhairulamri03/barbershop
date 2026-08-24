// js/booking.js

export function initBooking() {
    const btnBookNow = document.querySelectorAll('.btn-book-now');
    const modal = document.getElementById('bookingModal');
    const closeBtns = document.querySelectorAll('[data-close-modal]');
    
    const form = document.getElementById('bookingForm');
    const summary = document.getElementById('bookingSummary');
    const success = document.getElementById('bookingSuccess');
    
    // Buttons
    const btnShowSummary = document.getElementById('btn-show-summary');
    const btnBackForm = document.getElementById('btn-back-form');
    const btnConfirm = document.getElementById('btn-confirm-booking');
    
    // Service Info Elements
    const srvName = document.getElementById('b-service-name');
    const srvPrice = document.getElementById('b-service-price');
    const srvDuration = document.getElementById('b-service-duration');
    
    // Form Inputs
    const dateInput = document.getElementById('b-date');
    const timeInputs = document.querySelectorAll('input[name="time"]');
    const capsterItems = document.querySelectorAll('.capster-item');
    const capsterSection = document.getElementById('capster-section');
    const allCapstersBookedMsg = document.getElementById('all-capsters-booked-msg');
    
    // Payment Elements
    const paymentRadios = document.querySelectorAll('input[name="payment"]');
    const cashInfo = document.getElementById('cash-info');
    const transferInfo = document.getElementById('transfer-info');
    const proofInput = document.getElementById('b-proof');
    const uploadFilename = document.getElementById('upload-filename');
    const formError = document.getElementById('form-error');

    let currentDurationMinutes = 0;

    if (!modal) return;

    // Helper: Fetch bookings dari API (PHP)
    async function fetchBookingsByDate(date) {
        try {
            const res = await fetch(`backend/booking.php?date=${date}`);
            const json = await res.json();
            return json.status === 'success' ? json.data : [];
        } catch (e) {
            console.error("Error fetching bookings:", e);
            return [];
        }
    }

    // Helper: Hitung Jam Selesai
    function calculateEndTime(startTime, durationMinutes) {
        if (!startTime) return "";
        const [hours, minutes] = startTime.split(':').map(Number);
        
        let endMinutes = minutes + durationMinutes;
        let endHours = hours + Math.floor(endMinutes / 60);
        endMinutes = endMinutes % 60;
        
        // Format to HH:MM
        const formatH = endHours.toString().padStart(2, '0');
        const formatM = endMinutes.toString().padStart(2, '0');
        return `${formatH}:${formatM}`;
    }

    // Helper: Cek Bentrok Waktu
    function isTimeConflict(newStart, newEnd, existingStart, existingEnd) {
        function timeToMinutes(timeStr) {
            const [h, m] = timeStr.split(':').map(Number);
            return h * 60 + m;
        }

        const ns = timeToMinutes(newStart);
        const ne = timeToMinutes(newEnd);
        const es = timeToMinutes(existingStart);
        const ee = timeToMinutes(existingEnd);

        // Bentrok terjadi jika waktu mulai baru sebelum waktu selesai lama
        // DAN waktu selesai baru setelah waktu mulai lama.
        return ns < ee && ne > es;
    }

    // Helper: Cek Ketersediaan Capster
    function isCapsterAvailable(capsterName, newStartTime, newEndTime, allBookings) {
        for (const booking of allBookings) {
            // Di database, key nya adalah date, startTime, endTime, capster
            if (booking.capster === capsterName) {
                if (isTimeConflict(newStartTime, newEndTime, booking.startTime, booking.endTime)) {
                    return false; // Tidak tersedia (Bentrok)
                }
            }
        }
        return true; // Tersedia
    }

    // Update Status UI Capster
    async function updateCapsterAvailability() {
        const selectedDate = form.date.value;
        const selectedTimeInput = document.querySelector('input[name="time"]:checked');
        const selectedTime = selectedTimeInput ? selectedTimeInput.value : null;

        if (!selectedDate || !selectedTime) {
            return;
        }

        const newStartTime = selectedTime.replace('.', ':');
        const newEndTime = calculateEndTime(newStartTime, currentDurationMinutes);

        // Ambil data terbaru dari backend
        const allBookings = await fetchBookingsByDate(selectedDate);

        let availableCount = 0;

        capsterItems.forEach(item => {
            const radio = item.querySelector('input[name="capster"]');
            const capsterName = radio.value;
            const icon = item.querySelector('.capster-item__status-icon');
            const statusText = item.querySelector('.capster-item__status');

            const isAvailable = isCapsterAvailable(capsterName, newStartTime, newEndTime, allBookings);

            if (isAvailable) {
                item.classList.remove('capster-item--booked');
                item.classList.add('capster-item--available');
                radio.disabled = false;
                icon.textContent = '🟢';
                statusText.textContent = 'Tersedia';
                availableCount++;
            } else {
                item.classList.add('capster-item--booked');
                item.classList.remove('capster-item--available');
                radio.disabled = true;
                icon.textContent = '🔴';
                statusText.textContent = 'Sudah Dibooking';

                if (radio.checked) {
                    radio.checked = false;
                }
            }
        });

        if (availableCount === 0) {
            allCapstersBookedMsg.classList.remove('hidden');
        } else {
            allCapstersBookedMsg.classList.add('hidden');
        }
    }

    // Event Listeners for Date and Time changes
    dateInput.addEventListener('change', updateCapsterAvailability);
    timeInputs.forEach(input => {
        input.addEventListener('change', updateCapsterAvailability);
    });

    // Open Modal
    btnBookNow.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const name = btn.getAttribute('data-name');
            const price = btn.getAttribute('data-price-formatted');
            const duration = btn.getAttribute('data-duration');
            
            currentDurationMinutes = parseInt(btn.getAttribute('data-duration-minutes')) || 45;
            
            srvName.textContent = name;
            srvPrice.textContent = price;
            srvDuration.textContent = duration;
            
            form.classList.remove('hidden');
            summary.classList.add('hidden');
            success.classList.add('hidden');
            form.reset();
            cashInfo.classList.add('hidden');
            transferInfo.classList.add('hidden');
            formError.classList.add('hidden');
            allCapstersBookedMsg.classList.add('hidden');
            uploadFilename.textContent = 'Belum ada file dipilih';
            
            capsterItems.forEach(item => {
                const radio = item.querySelector('input[name="capster"]');
                const icon = item.querySelector('.capster-item__status-icon');
                const statusText = item.querySelector('.capster-item__status');
                
                item.classList.remove('capster-item--booked');
                item.classList.add('capster-item--available');
                radio.disabled = false;
                icon.textContent = '🟢';
                statusText.textContent = 'Tersedia';
            });

            updateCapsterAvailability();
            
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        });
    });

    // Close Modal
    closeBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        });
    });

    modal.addEventListener('click', (e) => {
        if (e.target.classList.contains('booking-modal__overlay')) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    });

    // Payment Method Toggle
    paymentRadios.forEach(radio => {
        radio.addEventListener('change', (e) => {
            if (e.target.value.includes('Cash')) {
                cashInfo.classList.remove('hidden');
                transferInfo.classList.add('hidden');
            } else if (e.target.value.includes('Transfer')) {
                transferInfo.classList.remove('hidden');
                cashInfo.classList.add('hidden');
            }
        });
    });
    
    proofInput.addEventListener('change', (e) => {
        if (e.target.files.length > 0) {
            uploadFilename.textContent = e.target.files[0].name;
        } else {
            uploadFilename.textContent = 'Belum ada file dipilih';
        }
    });

    // Form to Summary
    btnShowSummary.addEventListener('click', async () => {
        let isValid = true;
        
        const dateVal = form.date.value;
        const selectedTimeInput = document.querySelector('input[name="time"]:checked');
        const timeVal = selectedTimeInput ? selectedTimeInput.value : null;
        const selectedCapsterInput = document.querySelector('input[name="capster"]:checked');
        const capsterVal = selectedCapsterInput ? selectedCapsterInput.value : null;
        const nameVal = form.name.value.trim();
        const waVal = form.wa.value.trim();
        const paymentVal = form.payment.value;
        
        if (!dateVal || !timeVal || !capsterVal || !nameVal || !waVal || !paymentVal) {
            isValid = false;
        }
        
        if (paymentVal && paymentVal.includes('Transfer') && proofInput.files.length === 0) {
            isValid = false;
        }
        
        if (!isValid) {
            formError.classList.remove('hidden');
            return;
        }
        
        // Pengecekan ekstra capster ke database sebelum tampil summary
        const timeStr = timeVal.replace('.', ':');
        const endTimeStr = calculateEndTime(timeStr, currentDurationMinutes);
        
        btnShowSummary.disabled = true;
        btnShowSummary.textContent = 'Mengecek...';
        
        const allBookings = await fetchBookingsByDate(dateVal);
        
        btnShowSummary.disabled = false;
        btnShowSummary.textContent = 'Tampilkan Ringkasan';

        if (!isCapsterAvailable(capsterVal, timeStr, endTimeStr, allBookings)) {
            updateCapsterAvailability();
            formError.textContent = 'Maaf, capster tersebut baru saja dibooking. Silakan pilih jadwal/capster lain.';
            formError.classList.remove('hidden');
            return;
        }
        
        formError.classList.add('hidden');
        formError.textContent = 'Harap lengkapi semua data wajib.'; // Reset text
        
        // Populate Summary
        document.getElementById('sum-service').textContent = srvName.textContent;
        document.getElementById('sum-price').textContent = srvPrice.textContent;
        document.getElementById('sum-duration').textContent = srvDuration.textContent;
        
        const dateObj = new Date(dateVal);
        const options = { year: 'numeric', month: 'long', day: 'numeric' };
        document.getElementById('sum-date').textContent = dateObj.toLocaleDateString('id-ID', options);
        
        const timeRangeStr = `${timeStr} - ${endTimeStr}`;
        document.getElementById('sum-time').textContent = timeRangeStr;
        document.getElementById('sum-capster').textContent = capsterVal;
        document.getElementById('sum-name').textContent = nameVal;
        document.getElementById('sum-wa').textContent = waVal;
        document.getElementById('sum-payment').textContent = paymentVal;
        
        if (paymentVal.includes('Cash')) {
            document.getElementById('sum-status').textContent = 'Belum Dibayar';
        } else {
            document.getElementById('sum-status').textContent = 'Menunggu Verifikasi';
        }
        
        form.classList.add('hidden');
        summary.classList.remove('hidden');
    });

    // Summary to Form
    btnBackForm.addEventListener('click', () => {
        summary.classList.add('hidden');
        form.classList.remove('hidden');
    });

    // Confirm Booking
    btnConfirm.addEventListener('click', async () => {
        // Re-validasi sebelum menyimpan
        const dateVal = form.date.value;
        const selectedTimeInput = document.querySelector('input[name="time"]:checked');
        const timeVal = selectedTimeInput ? selectedTimeInput.value : null;
        const timeStr = timeVal ? timeVal.replace('.', ':') : null;
        const endTimeStr = calculateEndTime(timeStr, currentDurationMinutes);
        const selectedCapsterInput = document.querySelector('input[name="capster"]:checked');
        const capsterVal = selectedCapsterInput ? selectedCapsterInput.value : null;

        if (!timeStr || !capsterVal) {
            alert('Mohon lengkapi pilihan waktu dan capster.');
            return;
        }

        btnConfirm.disabled = true;
        btnConfirm.textContent = 'Memproses...';

        const allBookings = await fetchBookingsByDate(dateVal);
        if (!isCapsterAvailable(capsterVal, timeStr, endTimeStr, allBookings)) {
            updateCapsterAvailability();
            alert('Maaf, capster tersebut sudah dibooking. Silakan kembali dan pilih jadwal/capster lain.');
            summary.classList.add('hidden');
            form.classList.remove('hidden');
            btnConfirm.disabled = false;
            btnConfirm.textContent = 'KONFIRMASI BOOKING';
            return;
        }

        // Siapkan data
        const nameVal = form.name.value.trim();
        const waVal = form.wa.value.trim();
        const paymentVal = form.payment.value;
        const serviceName = srvName.textContent;
        const priceVal = srvPrice.textContent;
        
        const statusPembayaran = paymentVal.includes('Cash') ? "Belum Dibayar" : "Menunggu Verifikasi";

        const formData = new FormData();
        formData.append('namaPelanggan', nameVal);
        formData.append('nomorWhatsApp', waVal);
        formData.append('layanan', serviceName);
        formData.append('harga', priceVal);
        formData.append('durasi', currentDurationMinutes);
        formData.append('tanggal', dateVal);
        formData.append('jamMulai', timeStr);
        formData.append('jamSelesai', endTimeStr);
        formData.append('capster', capsterVal);
        formData.append('metodePembayaran', paymentVal);
        formData.append('statusPembayaran', statusPembayaran);

        if (paymentVal.includes('Transfer') && proofInput.files.length > 0) {
            formData.append('buktiTransfer', proofInput.files[0]);
        }

        try {
            const res = await fetch('backend/booking.php', {
                method: 'POST',
                body: formData
            });
            const result = await res.json();

            if (res.ok && result.status === 'success') {
                const bookingId = result.data.bookingId;

                // Tampilkan halaman sukses
                document.getElementById('succ-id').textContent = bookingId;
                document.getElementById('succ-name').textContent = nameVal;
                document.getElementById('succ-service').textContent = serviceName;
                
                const dateObj = new Date(dateVal);
                const options = { year: 'numeric', month: 'long', day: 'numeric' };
                document.getElementById('succ-date').textContent = dateObj.toLocaleDateString('id-ID', options);
                
                document.getElementById('succ-time').textContent = `${timeStr} - ${endTimeStr}`;
                document.getElementById('succ-capster').textContent = capsterVal;
                document.getElementById('succ-price').textContent = priceVal;
                document.getElementById('succ-payment').textContent = paymentVal;
                document.getElementById('succ-pay-status').textContent = statusPembayaran;
                document.getElementById('succ-book-status').textContent = "Menunggu";

                summary.classList.add('hidden');
                success.classList.remove('hidden');
            } else {
                alert(result.message || 'Gagal menyimpan booking. Silakan coba lagi.');
                updateCapsterAvailability();
                summary.classList.add('hidden');
                form.classList.remove('hidden');
            }
        } catch (e) {
            console.error(e);
            alert('Terjadi kesalahan jaringan.');
        } finally {
            btnConfirm.disabled = false;
            btnConfirm.textContent = 'KONFIRMASI BOOKING';
        }
    });
}
