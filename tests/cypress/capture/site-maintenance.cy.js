/**
 * Takes the screenshots of the Site Maintenance pages that a plain Joomla site can show:
 * dashboards, the Global Configuration, System Information, plugins and options.
 * Run with `npm run screenshots`; `php tools/place-screenshots.php site-maintenance` then moves
 * them into series/site-maintenance/images/<number>/ and puts them in the pages. Settings are
 * changed in the forms only for the picture and never saved.
 *
 * Before running: see tests/cypress/capture/site-building.cy.js.
 */
const admin = '/administrator/index.php';

const shot = (name) => cy.screenshot(name, { capture: 'viewport', overwrite: true });

// Scrolls the window so the element is just under the sticky header and toolbar.
const scrollToPart = (subject) => subject.then(($el) => {
  cy.window().then((win) => win.scrollTo({ top: $el[0].getBoundingClientRect().top + win.scrollY - 140, behavior: 'instant' }));
});

const openTab = (label) => cy.contains('button[role="tab"]', new RegExp(`^\\s*${label}\\s*$`)).click();

describe('Site Maintenance screenshots', () => {
  beforeEach(() => {
    cy.viewport(1280, 800);
    cy.loginToAdmin();
  });

  it('Home Dashboard', () => {
    cy.visit(admin);
    cy.contains('Notifications').should('be.visible');
    // The notification cards check for updates first.
    cy.contains('#content', 'Checking', { timeout: 30000 }).should('not.exist');
    shot('1.1--home-dashboard');
  });

  it('Global Configuration', () => {
    cy.visit(`${admin}?option=com_config`);
    cy.get('#jform_sitename').should('be.visible');
    cy.wait(1000);

    openTab('Server');
    cy.get('#jform_error_reporting').select('none');
    // A path on a host, not the one of the development computer.
    cy.get('#jform_tmp_path').clear().type('/home/greenway/public_html/tmp');
    scrollToPart(cy.get('#jform_error_reporting').closest('fieldset'));
    shot('4.1--global-configuration-server');

    openTab('System');
    cy.get('#jform_caching').select('1');
    scrollToPart(cy.get('#jform_caching').closest('fieldset'));
    shot('7.1--cache-settings');
  });

  it('options of components', () => {
    cy.visit(`${admin}?option=com_config&view=component&component=com_joomlaupdate`);
    cy.wait(1000);
    openTab('Automated Updates');
    shot('3.2--joomla-update-options');

    cy.visit(`${admin}?option=com_config&view=component&component=com_scheduler`);
    cy.wait(1000);
    openTab('Lazy Scheduler');
    shot('9.2--lazy-scheduler');

    // The tab Web Cron shows its link only after a key was saved: that screenshot stays to do.
  });

  it('plugins', () => {
    cy.visit(`${admin}?option=com_plugins&view=plugins&filter[search]=smart search&filter[folder]=&filter[enabled]=`);
    cy.get('table').should('be.visible');
    shot('8.2--smart-search-plugins');

    cy.visit(`${admin}?option=com_plugins&view=plugins&filter[search]=HTTP Headers`);
    cy.contains('a', 'System - HTTP Headers').click();
    cy.get('#jform_params_xframeoptions, [id^="jform_params_"]').should('exist');
    shot('4.2--http-headers-plugin');
    cy.get('.button-cancel').click();
  });

  it('System Information', () => {
    cy.visit(`${admin}?option=com_admin&view=sysinfo`);
    cy.contains('PHP Version').should('be.visible');
    // The host name of the development computer is not for the documentation.
    cy.contains('tr', 'PHP Built On').find('td').last().invoke('text', 'Windows NT MY-COMPUTER 10.0 (Windows 11) AMD64');
    shot('6.1--system-information');
  });
});
