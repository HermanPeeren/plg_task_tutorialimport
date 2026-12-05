/**
 * After the Site Building series is imported (tools/add-import-task.php and a run of the
 * task, see docs/development.md), its pages show with the side menu and the search module.
 */
describe('An imported series on the site', () => {
  it('shows a page with the side menu of the series and the search module', () => {
    cy.visit('/index.php/site-building');

    cy.get('h1, .page-header h2').first().should('contain.text', 'Site Building');
    cy.get('.mod-menu').contains('a', '1 What does a website need?').should('exist');
    cy.get('form.mod-finder, .mod-finder form, form[role="search"], input[name="q"]').should('exist');
  });

  it('links from page to page through the menu items of the series', () => {
    cy.visit('/index.php/site-building');

    cy.get('.com-content-article__body a[href*="/site-building/"]').first().click();
    cy.get('.mod-menu').should('exist');
  });
});
