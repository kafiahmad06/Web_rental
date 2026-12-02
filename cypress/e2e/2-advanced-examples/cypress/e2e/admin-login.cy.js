
describe('AUTORIA - LOGIN ADMIN', () => {

    it('TC001 - Admin berhasil login', () => {

        cy.visit('/auth/login.php');

        // Periksa halaman login
        cy.get('form').should('be.visible');

        // Isi username dan password
        // Selector disesuaikan dengan HTML login.php
        cy.get('input[name="username"]').type('USERNAME_ADMIN');

        cy.get('input[name="password"]').type('PASSWORD_ADMIN');

        // Klik tombol login
        cy.get('button[type="submit"]').click();

        // Pastikan berhasil masuk dashboard
        cy.url().should('include', '/admin/dashboard.php');

        cy.contains('Ikhtisar Dashboard Operasional')
            .should('be.visible');

    });

});