describe('template spec', () => {
  it('passes', () => {
    cy.visit('https://example.cypress.io')
  })
})
describe('Pengujian Website Autoria Rental Car', () => {

  beforeEach(() => {
    cy.visit('/index.php');
  });


  // =====================================
  // 1. PENGUJIAN HALAMAN UTAMA
  // =====================================

  describe('Pengujian Halaman Utama', () => {

    it('TC001 - Membuka halaman utama', () => {
      cy.visit('/index.php');

      cy.url().should('include', 'index.php');
    });

    it('TC002 - Membuka halaman katalog mobil', () => {
      cy.visit('/pages/mobil.php');

      cy.contains('Katalog Armada Mobil')
        .should('be.visible');
    });

    it('TC003 - Melakukan pencarian mobil', () => {
      cy.visit('/pages/mobil.php');

      cy.get('input[name="q"]')
        .should('be.visible')
        .type('Avanza');

      cy.get('input[name="q"]')
        .closest('form')
        .submit();

      cy.url().should('include', 'q=Avanza');
    });

  });


  // =====================================
  // 2. PENGUJIAN LOGIN
  // =====================================

  describe('Pengujian Login', () => {

    it('TC004 - Menampilkan halaman login', () => {
      cy.visit('/auth/login.php');

      cy.get('#identifier').should('be.visible');
      cy.get('#password').should('be.visible');
    });

    it('TC005 - Validasi login dengan data kosong', () => {
      cy.visit('/auth/login.php');

      cy.get('#identifier')
        .should('have.attr', 'required');

      cy.get('#password')
        .should('have.attr', 'required');
    });

    it('TC006 - Login menggunakan akun yang salah', () => {
    cy.visit('/auth/login.php');

    cy.get('#identifier')
        .type('akun_tidak_terdaftar@example.com');

    cy.get('#password')
        .type('password_salah123');

    // Klik tombol submit pada form login
    cy.get('#identifier')
        .closest('form')
        .find('button[type="submit"]')
        .first()
        .click();

    // Memastikan pesan kesalahan muncul
    cy.contains(
        'Username/email atau kata sandi yang Anda masukkan salah.'
    ).should('be.visible');
});

  });


  // =====================================
  // 3. PENGUJIAN REGISTRASI
  // =====================================

  describe('Pengujian Registrasi', () => {

    it('TC007 - Membuka halaman registrasi', () => {
      cy.visit('/auth/register.php');

      cy.get('#nama_lengkap').should('be.visible');
      cy.get('#email').should('be.visible');
      cy.get('#username').should('be.visible');
      cy.get('#no_telp').should('be.visible');
      cy.get('#no_ktp').should('be.visible');
      cy.get('#password').should('be.visible');
    });

    it('TC008 - Memeriksa validasi form registrasi', () => {
      cy.visit('/auth/register.php');

      cy.get('#nama_lengkap')
        .should('have.attr', 'required');

      cy.get('#email')
        .should('have.attr', 'required');

      cy.get('#username')
        .should('have.attr', 'required');

      cy.get('#password')
        .should('have.attr', 'required');

      cy.get('#terms').should('exist');
    });

  });


  // =====================================
  // 4. PENGUJIAN AKSES ADMIN
  // =====================================

  describe('Pengujian Dashboard Admin', () => {

    
beforeEach(() => {

    cy.env(['ADMIN_USER', 'ADMIN_PASSWORD']).then((env) => {

        const username = env.ADMIN_USER;
        const password = env.ADMIN_PASSWORD;

        if (!username || !password) {
            throw new Error('Akun admin belum dikonfigurasi!');
        }

        cy.visit('/auth/login.php');

        cy.get('#identifier').type(username);
        cy.get('#password').type(password, { log: false });

        cy.get('#identifier')
            .closest('form')
            .find('button[type="submit"]')
            .first()
            .click();

        cy.url().should('include', '/admin/dashboard.php');

    });

});



    it('TC009 - Admin berhasil membuka dashboard', () => {
      cy.visit('/admin/dashboard.php');

      cy.url().should('include', '/admin/dashboard.php');
    });

    it('TC010 - Membuka manajemen mobil', () => {
      cy.visit('/admin/mobil/index.php');

      cy.url().should('include', '/admin/mobil/index.php');
    });

    it('TC011 - Membuka manajemen pemesanan', () => {
      cy.visit('/admin/pemesanan/index.php');

      cy.url().should('include', '/admin/pemesanan/index.php');
    });

    it('TC012 - Membuka manajemen pembayaran', () => {
      cy.visit('/admin/pembayaran/index.php');

      cy.url().should('include', '/admin/pembayaran/index.php');
    });

    it('TC013 - Membuka halaman laporan', () => {
      cy.visit('/admin/laporan/index.php');

      cy.url().should('include', '/admin/laporan/index.php');
    });

    it('TC014 - Memeriksa filter status pembayaran', () => {
      cy.visit('/admin/pembayaran/index.php');

      cy.get('a[href*="status=menunggu_verifikasi"]')
        .should('be.visible');

      cy.get('a[href*="status=diverifikasi"]')
        .should('be.visible');

      cy.get('a[href*="status=ditolak"]')
        .should('be.visible');
    });

  });


  // =====================================
  // 5. PENGUJIAN KEAMANAN AKSES
  // =====================================

  describe('Pengujian Keamanan Akses', () => {

    it('TC015 - Pengunjung tidak dapat membuka dashboard admin', () => {
      cy.visit('/admin/dashboard.php');

      cy.url().should('include', '/auth/login.php');
    });

    it('TC016 - Pengunjung tidak dapat membuka halaman pembayaran admin', () => {
      cy.visit('/admin/pembayaran/index.php');

      cy.url().should('include', '/auth/login.php');
    });

  });

});
