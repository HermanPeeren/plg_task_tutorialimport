/**
 * Takes the screenshots of the Site Building pages that a plain Joomla site can show:
 * dashboards, the Global Configuration, plugins, the installer and the module positions.
 * Run with `npm run screenshots`; `php tools/place-screenshots.php` then moves them into
 * series/site-building/images/<number>/ and puts them in the pages. Screenshots that need
 * the club site built up by earlier tutorials stay as "screenshot-todo" in the pages.
 *
 * Before running: set the Site Name to "Greenway Cycling Club", switch on Preview Module
 * Positions in the options of Site Template Styles, set the Colour Scheme of the Atum style to
 * Light, and answer the Joomla Statistics question, so it does not cover the screens.
 */
const admin = '/administrator/index.php';

const shot = (name) => cy.screenshot(name, { capture: 'viewport', overwrite: true });

// Scrolls the window so the element is just under the sticky header and toolbar.
const scrollToPart = (subject) => subject.then(($el) => {
  cy.window().then((win) => win.scrollTo({ top: $el[0].getBoundingClientRect().top + win.scrollY - 140, behavior: 'instant' }));
});

describe('Site Building screenshots', () => {
  beforeEach(() => {
    cy.viewport(1280, 800);
    cy.loginToAdmin();
  });

  it('dashboards', () => {
    cy.visit(admin);
    cy.get('#sidebarmenu').should('be.visible');
    shot('1.1--home-dashboard');
    shot('3.2--home-dashboard');

    cy.visit(`${admin}?option=com_cpanel&view=cpanel&dashboard=system`);
    cy.contains('Information').should('be.visible');
    shot('3.2--system-dashboard');
  });

  it('Global Configuration', () => {
    cy.visit(`${admin}?option=com_config`);
    cy.get('#jform_sitename').should('be.visible');
    shot('4.1--global-configuration-site');

    // The parts are scrolled to the top of the window, under the sticky toolbar, once the
    // tabs script has finished moving the page.
    cy.wait(1000);
    scrollToPart(cy.get('#jform_sitename_pagetitles').closest('fieldset.options-form').find('legend').first());
    shot('4.2--seo-settings');

    scrollToPart(cy.contains('legend', /^\s*Metadata\s*$/));
    shot('15.1--site-metadata');
  });

  it('extensions', () => {
    cy.visit(`${admin}?option=com_installer&view=install`);
    cy.contains('Upload Package File').should('be.visible');
    shot('8.1--install-upload-package');

    cy.visit(`${admin}?option=com_installer&view=updatesites`);
    cy.get('table').should('be.visible');
    shot('8.3--update-sites');
  });

  it('plugins and privacy', () => {
    cy.visit(`${admin}?option=com_plugins&view=plugins&filter[search]=schema.org`);
    cy.contains('a', 'System - Schema.org').click();
    cy.get('#jform_params_baseType').should('exist');
    shot('15.2--schemaorg-plugin');
    cy.get('#toolbar-cancel button, button.button-cancel').first().click();

    cy.visit(`${admin}?option=com_plugins&view=plugins&filter[search]=privacy consent`);
    cy.contains('a', 'System - Privacy Consent').click();
    cy.get('#jform_params_privacy_note').should('exist');
    shot('16.1--privacy-consent-plugin');
    cy.get('#toolbar-cancel button, button.button-cancel').first().click();

    cy.visit(`${admin}?option=com_cpanel&view=cpanel&dashboard=privacy`);
    cy.get('#content').should('be.visible');
    shot('16.1--privacy-dashboard');
  });

  it('System Information', () => {
    cy.visit(`${admin}?option=com_admin&view=sysinfo`);
    cy.get('#content').should('be.visible');
    // Not the name of the computer the screenshot was taken on.
    cy.contains('tr', 'PHP Built On').find('td').last().invoke('text', 'Windows NT MY-COMPUTER 10.0 (Windows 11) AMD64');
    shot('17.1--system-information');
  });

  it('module positions', () => {
    cy.visit('/index.php?tp=1');
    cy.get('.mod-preview').should('exist');
    cy.screenshot('6.1--module-positions', { capture: 'fullPage', overwrite: true });
  });
});
