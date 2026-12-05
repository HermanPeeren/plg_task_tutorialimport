/**
 * The Task Scheduler offers the task type, and its form has every parameter the
 * importer reads, with the defaults for English-only drafts.
 */
describe('The tutorial import task type', () => {
  beforeEach(() => {
    cy.loginToAdmin();
  });

  it('is offered when creating a new task', () => {
    cy.visit('/administrator/index.php?option=com_scheduler&view=select');

    cy.contains('Tutorials: import a series').should('be.visible');
  });

  it('has the place, content and run settings with their defaults', () => {
    cy.visit('/administrator/index.php?option=com_scheduler&task=task.add&type=tutorialimport.import');

    [
      'series', 'series_folder', 'parent_category', 'parent_menuitem', 'menutype',
      'sidemenu_position', 'search_position', 'language',
    ].forEach((name) => cy.get(`#jform_params_${name}`).should('exist'));

    cy.get('#jform_params_sidemenu_position').should('have.value', 'sidebar-left');
    cy.get('#jform_params_search_position').should('have.value', 'sidebar-right');
    cy.get('#jform_params_state1').should('be.checked');
    cy.get('#jform_params_show_drafts1').should('be.checked');
    cy.get('#jform_params_no_translation1').should('be.checked');
    cy.get('#jform_params_time_budget').should('have.value', '20');

    cy.get('#toolbar-cancel button, button.button-cancel').first().click();
  });
});
