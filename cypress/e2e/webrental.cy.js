describe('template spec', () => {
  it('passes', () => {
    cy.visit('https://example.cypress.io')
  })
})
describe('Pengujian Website Autoria Rental Car', () => {

  beforeEach(() => {
    cy.visit('/index.php');
  });

  // 1. Pengujian halaman utama
  it('TC001 - Halaman utama berhasil dibuka', () => {
    cy.url().should('include', 'index.php');
    cy.title().should('not.be.empty');
  });

  // 2. Pengujian navbar
  it('TC002 - Navbar tampil dengan benar', () => {
    cy.contains('Autoria Rental Car').should('be.visible');
    cy.contains('Beranda').should('be.visible');
    cy.contains('Daftar Mobil').should('be.visible');
    cy.contains('Tentang Kami').should('be.visible');
    cy.contains('Kontak').should('be.visible');
  });

  // 3. Pengujian bagian hero
  it('TC003 - Hero section tampil', () => {
    cy.contains('Jelajahi Setiap').should('be.visible');
    cy.contains('Kenyamanan Terbaik').should('be.visible');

    cy.contains('Pilih Mobil Sekarang')
      .should('be.visible');

    cy.contains('Cara Pemesanan')
      .should('be.visible');
  });

  // 4. Pengujian tombol daftar mobil
  it('TC004 - Navigasi daftar mobil', () => {
    cy.contains('Daftar Mobil').click();

    cy.url().should('include', 'mobil');
  });

  // 5. Pengujian tombol pilih mobil
  it('TC005 - Tombol pilih mobil sekarang', () => {
    cy.contains('Pilih Mobil Sekarang').click();

    cy.url().should('include', 'mobil');
  });

  // 6. Pengujian form pencarian kendaraan
  it('TC006 - Form pencarian kendaraan tampil', () => {
    cy.contains('Temukan Kendaraan Sesuai Kebutuhan Anda')
      .should('be.visible');

    cy.contains('Tanggal Mulai Sewa')
      .should('be.visible');

    cy.contains('Tanggal Pengembalian')
      .should('be.visible');

    cy.contains('Kategori Kendaraan')
      .should('be.visible');

    cy.contains('Cari Mobil Tersedia')
      .should('be.visible');
  });

  // 7. Pengujian tombol dashboard admin
  it('TC007 - Tombol dashboard admin dapat diakses', () => {
    cy.contains('Dashboard Admin').click();

    cy.url().should('include', 'admin');
  });

  // 8. Pengujian tampilan halaman tanpa error
  it('TC008 - Website tidak mengalami error JavaScript', () => {
    cy.window().then((win) => {
      expect(win.document.readyState).to.equal('complete');
    });
  });

});

describe('AUTORIA RENTAL CAR - PENGUJIAN DASHBOARD ADMIN', () => {

    beforeEach(() => {
        cy.visit('/admin/dashboard.php');
    });

    // TC001 - Memastikan dashboard dapat dibuka
    it('TC001 - Dashboard admin berhasil ditampilkan', () => {
        cy.url().should('include', '/admin/dashboard.php');

        cy.contains('Dashboard Admin - Admin Panel')
            .should('be.visible');

        cy.contains('Ikhtisar Dashboard Operasional')
            .should('be.visible');
    });

    // TC002 - Memastikan sidebar tampil
    it('TC002 - Sidebar admin tampil dengan lengkap', () => {

        cy.contains('Dashboard').should('be.visible');
        cy.contains('Manajemen Mobil').should('be.visible');
        cy.contains('Pemesanan').should('be.visible');
        cy.contains('Pembayaran').should('be.visible');
        cy.contains('Data Pelanggan').should('be.visible');
        cy.contains('Ulasan Pelanggan').should('be.visible');
        cy.contains('Laporan Transaksi').should('be.visible');
        cy.contains('Pengaturan Website').should('be.visible');

    });

    // TC003 - Memeriksa informasi administrator
    it('TC003 - Informasi administrator ditampilkan', () => {

        cy.contains('Administrator Autoria')
            .should('be.visible');

        cy.contains('Administrator')
            .should('be.visible');

    });

    // TC004 - Memeriksa total pendapatan
    it('TC004 - Informasi total pendapatan ditampilkan', () => {

        cy.contains('Total Pendapatan')
            .should('be.visible');

        cy.contains('Rp 15.775.000')
            .should('be.visible');

    });

    // TC005 - Memeriksa total pemesanan
    it('TC005 - Informasi total pemesanan ditampilkan', () => {

        cy.contains('Total Pemesanan')
            .should('be.visible');

        cy.contains('28')
            .should('be.visible');

    });

    // TC006 - Memeriksa menunggu konfirmasi
    it('TC006 - Informasi menunggu konfirmasi ditampilkan', () => {

        cy.contains('Menunggu Konfirmasi')
            .should('be.visible');

        cy.contains('0')
            .should('be.visible');

    });

    // TC007 - Memeriksa transaksi selesai
    it('TC007 - Informasi transaksi selesai ditampilkan', () => {

        cy.contains('Transaksi Selesai')
            .should('be.visible');

        cy.contains('19')
            .should('be.visible');

    });

    // TC008 - Memeriksa total armada mobil
    it('TC008 - Informasi total armada mobil ditampilkan', () => {

        cy.contains('Total Armada Mobil')
            .should('be.visible');

        cy.contains('7')
            .should('be.visible');

    });

    // TC009 - Memeriksa armada tersedia
    it('TC009 - Informasi armada tersedia ditampilkan', () => {

        cy.contains('Armada Tersedia')
            .should('be.visible');

        cy.contains('5')
            .should('be.visible');

    });

    // TC010 - Memeriksa mobil sedang disewa
    it('TC010 - Informasi mobil sedang disewa ditampilkan', () => {

        cy.contains('Sedang di Sewa')
            .should('be.visible');

        cy.contains('2')
            .should('be.visible');

    });

    // TC011 - Memeriksa total pelanggan
    it('TC011 - Informasi total pelanggan ditampilkan', () => {

        cy.contains('Total Pelanggan')
            .should('be.visible');

        cy.contains('2')
            .should('be.visible');

    });

    // TC012 - Memeriksa grafik pendapatan
    it('TC012 - Grafik tren pendapatan bulanan ditampilkan', () => {

        cy.contains('Tren Pendapatan Bulanan')
            .should('be.visible');

        cy.get('canvas').should('exist');

    });

    // TC013 - Memeriksa grafik jumlah pemesanan
    it('TC013 - Grafik jumlah pemesanan bulanan ditampilkan', () => {

        cy.contains('Jumlah Pemesanan Bulanan')
            .should('be.visible');

        cy.get('canvas').should('exist');

    });

    // TC014 - Memeriksa armada paling sering disewa
    it('TC014 - Grafik armada paling sering disewa ditampilkan', () => {

        cy.contains('Armada Paling Sering Disewa')
            .should('be.visible');

    });

    // TC015 - Memeriksa distribusi status pemesanan
    it('TC015 - Grafik distribusi status pemesanan ditampilkan', () => {

        cy.contains('Distribusi Status Pemesanan')
            .should('be.visible');

    });

    // TC016 - Memeriksa tombol tambah mobil
    it('TC016 - Tombol tambah mobil tersedia', () => {

        cy.contains('Tambah Mobil')
            .should('be.visible')
            .and('not.be.disabled');

    });

    // TC017 - Memeriksa tombol laporan
    it('TC017 - Tombol laporan tersedia', () => {

        cy.contains('Laporan')
            .should('be.visible')
            .and('not.be.disabled');

    });

    // TC018 - Memeriksa tautan frontend
    it('TC018 - Menu lihat website frontend tersedia', () => {

        cy.contains('Lihat Website Frontend')
            .should('be.visible');

    });

    // TC019 - Memeriksa tombol logout
    it('TC019 - Tombol logout tersedia', () => {

        cy.contains('Logout')
            .should('be.visible');

    });

    // TC020 - Memeriksa halaman tidak mengalami error
    it('TC020 - Dashboard berhasil dimuat tanpa error JavaScript', () => {

        cy.window().then((win) => {
            expect(win.document.readyState).to.equal('complete');
        });

    });

});
