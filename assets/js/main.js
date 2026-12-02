/**
 * AUTORIA CAR RENTAL - CLIENT-SIDE SCRIPT
 * Interactive calculators, date validators, previewers
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Inisialisasi Tooltip Bootstrap jika ada
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // 2. Kalkulator Interaktif Pemesanan Mobil
    const inputTglMulai = document.getElementById('tgl_mulai');
    const inputTglSelesai = document.getElementById('tgl_selesai');
    const selectLayanan = document.getElementById('jenis_layanan');
    const inputHargaSewa = document.getElementById('harga_sewa_per_hari');
    const inputBiayaSopir = document.getElementById('biaya_sopir_per_hari');

    // Elemen Tampilan Hasil
    const dispDurasi = document.getElementById('display_durasi');
    const dispSewaMobil = document.getElementById('display_sewa_mobil');
    const dispBiayaSopir = document.getElementById('display_biaya_sopir');
    const dispTotalBiaya = document.getElementById('display_total_biaya');
    const rowBiayaSopir = document.getElementById('row_biaya_sopir');

    // Set tanggal minimum hari ini
    if (inputTglMulai) {
        const today = new Date().toISOString().split('T')[0];
        if (!inputTglMulai.getAttribute('min')) {
            inputTglMulai.setAttribute('min', today);
        }

        inputTglMulai.addEventListener('change', function () {
            if (inputTglSelesai) {
                inputTglSelesai.setAttribute('min', inputTglMulai.value);
                if (inputTglSelesai.value && inputTglSelesai.value < inputTglMulai.value) {
                    inputTglSelesai.value = inputTglMulai.value;
                }
            }
            hitungTotalPemesanan();
        });
    }

    if (inputTglSelesai) {
        inputTglSelesai.addEventListener('change', hitungTotalPemesanan);
    }

    if (selectLayanan) {
        selectLayanan.addEventListener('change', hitungTotalPemesanan);
    }

    function formatRupiah(number) {
        return 'Rp ' + Number(number).toLocaleString('id-ID');
    }

    function hitungTotalPemesanan() {
        if (!inputTglMulai || !inputTglSelesai || !inputHargaSewa) return;

        const valMulai = inputTglMulai.value;
        const valSelesai = inputTglSelesai.value;

        if (!valMulai || !valSelesai) return;

        const date1 = new Date(valMulai);
        const date2 = new Date(valSelesai);
        const timeDiff = date2.getTime() - date1.getTime();
        let daysDiff = Math.ceil(timeDiff / (1000 * 3600 * 24));
        
        // Minimal 1 hari
        if (daysDiff <= 0) daysDiff = 1;

        const hargaPerHari = parseFloat(inputHargaSewa.value || 0);
        const biayaSopirPerHari = inputBiayaSopir ? parseFloat(inputBiayaSopir.value || 0) : 0;
        const jenisLayanan = selectLayanan ? selectLayanan.value : 'lepas_kunci';

        const totalSewaMobil = hargaPerHari * daysDiff;
        let totalSopir = 0;

        if (jenisLayanan === 'dengan_sopir') {
            totalSopir = biayaSopirPerHari * daysDiff;
            if (rowBiayaSopir) rowBiayaSopir.style.display = 'flex';
        } else {
            if (rowBiayaSopir) rowBiayaSopir.style.display = 'none';
        }

        const grandTotal = totalSewaMobil + totalSopir;

        // Perbarui DOM tampilan
        if (dispDurasi) dispDurasi.textContent = daysDiff + ' Hari';
        if (dispSewaMobil) dispSewaMobil.textContent = formatRupiah(totalSewaMobil);
        if (dispBiayaSopir) dispBiayaSopir.textContent = formatRupiah(totalSopir);
        if (dispTotalBiaya) dispTotalBiaya.textContent = formatRupiah(grandTotal);

        // Update hidden inputs jika tersedia
        const hiddenDurasi = document.getElementById('hidden_durasi');
        const hiddenTotalSewa = document.getElementById('hidden_total_sewa');
        const hiddenTotalSopir = document.getElementById('hidden_total_sopir');
        const hiddenGrandTotal = document.getElementById('hidden_grand_total');

        if (hiddenDurasi) hiddenDurasi.value = daysDiff;
        if (hiddenTotalSewa) hiddenTotalSewa.value = totalSewaMobil;
        if (hiddenTotalSopir) hiddenTotalSopir.value = totalSopir;
        if (hiddenGrandTotal) hiddenGrandTotal.value = grandTotal;
    }

    // Jalankan hitungan awal jika input sudah terisi
    if (inputTglMulai && inputTglSelesai && inputTglMulai.value && inputTglSelesai.value) {
        hitungTotalPemesanan();
    }

    // 3. Image Live Preview saat upload file
    const fileInputs = document.querySelectorAll('.input-file-preview');
    fileInputs.forEach(input => {
        input.addEventListener('change', function () {
            const targetId = this.getAttribute('data-preview-target');
            const previewEl = document.getElementById(targetId);
            if (previewEl && this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    previewEl.src = e.target.result;
                    previewEl.style.display = 'block';
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
    });

    // 4. Konfirmasi Aksi Penting (Hapus, Batalkan)
    const confirmButtons = document.querySelectorAll('.btn-confirm');
    confirmButtons.forEach(btn => {
        btn.addEventListener('click', function (e) {
            const message = this.getAttribute('data-confirm-message') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // 5. Interactive Hero Car Switcher
    const switchButtons = document.querySelectorAll('.hero-switch-btn');
    const heroCarImg = document.getElementById('heroMainCarImg');
    const heroCarTitle = document.getElementById('heroCarTitle');
    const heroCarCat = document.getElementById('heroCarCategory');
    const heroCarPrice = document.getElementById('heroCarPrice');
    let autoRotateHero = null;

    if (switchButtons.length > 0 && heroCarImg) {
        function switchHeroCar(button) {
            switchButtons.forEach(btn => btn.classList.remove('active'));
            button.classList.add('active');

            const name = button.getAttribute('data-car-name');
            const cat = button.getAttribute('data-car-cat');
            const price = button.getAttribute('data-car-price');
            const imgSrc = button.getAttribute('data-car-img');
            const carId = button.getAttribute('data-car-id');

            // Smooth cross-fade animation
            heroCarImg.classList.add('fade-out');

            setTimeout(() => {
                heroCarImg.src = imgSrc;
                if (heroCarTitle) heroCarTitle.textContent = name;
                if (heroCarCat) heroCarCat.textContent = cat;
                if (heroCarPrice) heroCarPrice.innerHTML = price + '<span class="fs-8 text-light opacity-75 fw-normal">/hari</span>';
                
                const baseUrl = window.BASE_URL || '';
                const bookingLink = document.getElementById('heroCarBookingLink');
                if (bookingLink && carId) {
                    bookingLink.href = baseUrl + '/pages/pemesanan.php?mobil_id=' + carId;
                }
                const detailLink = document.getElementById('heroCarDetailLink');
                if (detailLink && carId) {
                    detailLink.href = baseUrl + '/pages/detail_mobil.php?id=' + carId;
                }

                heroCarImg.classList.remove('fade-out');
                heroCarImg.classList.add('fade-in');
            }, 250);
        }

        switchButtons.forEach(button => {
            button.addEventListener('click', function () {
                switchHeroCar(this);
                // Reset timer when clicked
                if (autoRotateHero) clearInterval(autoRotateHero);
            });
        });

        // Auto rotate hero car every 6 seconds
        let currentIdx = 0;
        autoRotateHero = setInterval(() => {
            currentIdx = (currentIdx + 1) % switchButtons.length;
            switchHeroCar(switchButtons[currentIdx]);
        }, 6000);

        // Pause on mouse enter
        const heroStage = document.querySelector('.hero-car-stage');
        if (heroStage) {
            heroStage.addEventListener('mouseenter', () => {
                if (autoRotateHero) clearInterval(autoRotateHero);
            });
        }
    }

    // 6. Animated Counter Up
    const counters = document.querySelectorAll('.counter');
    if (counters.length > 0) {
        const speed = 200; // The lower the slower

        const runCounter = (el) => {
            const target = +el.getAttribute('data-target');
            const isDecimal = el.getAttribute('data-decimal') === '1';
            let count = 0;
            const inc = target / speed;

            const updateCount = () => {
                count += inc;
                if (count < target) {
                    el.innerText = isDecimal ? count.toFixed(1) : Math.ceil(count).toLocaleString('id-ID');
                    setTimeout(updateCount, 15);
                } else {
                    el.innerText = isDecimal ? target.toFixed(1) : target.toLocaleString('id-ID');
                }
            };
            updateCount();
        };

        if ('IntersectionObserver' in window) {
            const counterObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        runCounter(entry.target);
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.5 });

            counters.forEach(counter => counterObserver.observe(counter));
        } else {
            counters.forEach(counter => runCounter(counter));
        }
    }

    // 7. Horizontal Reviews Carousel & Sideways Scrolling
    const scrollContainers = document.querySelectorAll('[data-horizontal-scroll]');
    scrollContainers.forEach(container => {
        const wrapper = container.closest('.reviews-carousel-wrapper') || container.parentElement;
        const btnPrev = wrapper.querySelector('.btn-scroll-prev');
        const btnNext = wrapper.querySelector('.btn-scroll-next');

        const getScrollStep = () => {
            const firstCard = container.querySelector('.review-slide-card');
            return firstCard ? (firstCard.offsetWidth + 24) : 360;
        };

        if (btnPrev) {
            btnPrev.addEventListener('click', () => {
                container.scrollBy({ left: -getScrollStep(), behavior: 'smooth' });
            });
        }

        if (btnNext) {
            btnNext.addEventListener('click', () => {
                container.scrollBy({ left: getScrollStep(), behavior: 'smooth' });
            });
        }

        // Mouse Drag to Scroll
        let isDown = false;
        let startX, scrollLeftVal;

        container.addEventListener('mousedown', (e) => {
            isDown = true;
            container.classList.add('dragging');
            startX = e.pageX - container.offsetLeft;
            scrollLeftVal = container.scrollLeft;
        });

        container.addEventListener('mouseleave', () => {
            isDown = false;
            container.classList.remove('dragging');
        });

        container.addEventListener('mouseup', () => {
            isDown = false;
            container.classList.remove('dragging');
        });

        container.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - container.offsetLeft;
            const walk = (x - startX) * 1.6;
            container.scrollLeft = scrollLeftVal - walk;
        });

        // Auto slide gently every 5 seconds if not hovered
        let autoSlideTimer = setInterval(() => {
            if (container.scrollLeft + container.clientWidth >= container.scrollWidth - 10) {
                container.scrollTo({ left: 0, behavior: 'smooth' });
            } else {
                container.scrollBy({ left: getScrollStep(), behavior: 'smooth' });
            }
        }, 5000);

        container.addEventListener('mouseenter', () => {
            clearInterval(autoSlideTimer);
        });
    });
});
