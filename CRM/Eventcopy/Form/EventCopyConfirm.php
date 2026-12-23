<?php
declare(strict_types=1);

use CRM_Eventcopy_ExtensionUtil as E;

class CRM_Eventcopy_Form_EventCopyConfirm extends CRM_Core_Form {

  protected int $eventId;

  public function preProcess(): void {
    parent::preProcess();

    // Controleer de gebruikersrechten.
    if (!CRM_Core_Permission::check('edit all events')) {
      throw new CRM_Core_Exception('Geen toestemming om evenementen te kopiëren.');
    }

    // Haal het evenement-ID op.
    $id = CRM_Utils_Request::retrieve('id', 'Positive', $this);

    if (!$id) {
      throw new CRM_Core_Exception('Geen geldig evenement-ID opgegeven.');
    }

    $this->eventId = (int) $id;

    // Controleer of het evenement bestaat.
    $event = \Civi\Api4\Event::get(FALSE)
      ->addSelect('id', 'title')
      ->addWhere('id', '=', $this->eventId)
      ->execute()
      ->first();

    if (!$event) {
      throw new CRM_Core_Exception('Evenement niet gevonden.');
    }

    $this->assign('eventTitle', $event['title']);
    $this->assign('eventId', $this->eventId);
  }

  public function buildQuickForm(): void {

    $this->addButtons([
      [
        'type' => 'submit',
        'name' => E::ts('Bevestig kopiëren'),
        'isDefault' => TRUE,
      ],
    ]);

    parent::buildQuickForm();
  }

  public function postProcess(): void {

  // Controleer opnieuw de gebruikersrechten.
  if (!CRM_Core_Permission::check('edit all events')) {
    throw new CRM_Core_Exception(
      'Geen toestemming om evenementen te kopiëren.'
    );
  }

  // Kopieer het evenement via de bestaande CiviCRM-functionaliteit.
  $copyEvent = CRM_Event_BAO_Event::copy($this->eventId);

  if (empty($copyEvent->id)) {
    throw new CRM_Core_Exception(
      'Het kopiëren van het evenement is mislukt.'
    );
  }

  // Toon een bevestiging.
  CRM_Core_Session::setStatus(
    E::ts('Het evenement is succesvol gekopieerd.'),
    E::ts('Evenement gekopieerd'),
    'success'
  );

  // Open de configuratie van het nieuwe evenement.
  $url = CRM_Utils_System::url(
    'civicrm/event/manage/settings',
    'reset=1&action=update&id=' . (int) $copyEvent->id
  );

  CRM_Utils_System::redirect($url);
}

}
