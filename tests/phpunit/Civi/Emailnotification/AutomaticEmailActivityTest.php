<?php

namespace Civi\Emailnotification;

use Civi\Api4\Activity;
use Civi\Api4\Contact;
use Civi\Api4\CustomField;
use Civi\Api4\MessageTemplate;
use Civi\Api4\OptionValue;
use Civi\Core\Event\PreEvent;
use Civi\Test;
use Civi\Test\HeadlessInterface;
use Civi\Test\TransactionalInterface;
use PHPUnit\Framework\TestCase;

/**
 * Automatic Email activities carry a message template and its variables in
 * the Email_Notification custom fields, which no other activity type has.
 *
 * Callers create them with API4 Activity.create, with the fields addressed by
 * group and field name. The template ID, the variables (a JSON object), the
 * activity type's value and the source and target contact IDs are strings,
 * assignee IDs are integers. The activity type can also be passed by name.
 * The values are read back by custom field ID from the parameters of the
 * Activity pre hook.
 *
 * @group headless
 */
class AutomaticEmailActivityTest extends TestCase implements HeadlessInterface, TransactionalInterface {

  /**
   * Custom values by field ID, as the Activity pre hook saw them on create.
   *
   * @var array
   */
  private $preHookCustomValues;

  public function setUpHeadless() {
    return Test::headless()
      ->installMe(__DIR__)
      ->apply();
  }

  protected function setUp(): void {
    parent::setUp();
    $this->preHookCustomValues = [];
    \Civi::dispatcher()->addListener('hook_civicrm_pre', [$this, 'collectCustomValues']);
  }

  protected function tearDown(): void {
    \Civi::dispatcher()->removeListener('hook_civicrm_pre', [$this, 'collectCustomValues']);
    parent::tearDown();
  }

  public function collectCustomValues(PreEvent $event): void {
    if ($event->entity !== 'Activity' || $event->action !== 'create') {
      return;
    }
    foreach ($event->params['custom'] ?? [] as $records) {
      foreach ($records as $field) {
        $this->preHookCustomValues[$field['custom_field_id']] = $field['value'];
      }
    }
  }

  public static function activityTypeProvider(): array {
    return [
      'type by value' => ['activity_type_id'],
      'type by name' => ['activity_type_id:name'],
    ];
  }

  /**
   * @dataProvider activityTypeProvider
   */
  public function testCreateStoresTemplateAndVariables(string $typeKey): void {
    $typeValue = OptionValue::get(FALSE)
      ->addSelect('value')
      ->addWhere('option_group_id:name', '=', 'activity_type')
      ->addWhere('name', '=', 'Automatic Email')
      ->execute()
      ->single()['value'];
    $recipientId = Contact::create(FALSE)
      ->addValue('contact_type', 'Individual')
      ->addValue('first_name', 'Recipient')
      ->execute()
      ->single()['id'];
    $targetId = Contact::create(FALSE)
      ->addValue('contact_type', 'Individual')
      ->addValue('first_name', 'Target')
      ->execute()
      ->single()['id'];
    $templateId = MessageTemplate::create(FALSE)
      ->addValue('msg_title', 'Automatic Email Test')
      ->execute()
      ->single()['id'];
    // API4 encodes HTML in string input, except in Memo fields.
    $variables = json_encode([
      'contact_id' => (string) $targetId,
      'first_name' => 'Jörg',
      'note' => "\"Quoted\" <b>bold</b> & more\nsecond line",
      'total_amount' => '250.00',
      'tags' => 'First tag,Second tag',
    ], JSON_UNESCAPED_UNICODE);

    $activityId = Activity::create(FALSE)
      ->setValues([
        $typeKey => $typeKey === 'activity_type_id' ? $typeValue : 'Automatic Email',
        'assignee_contact_id' => [$recipientId],
        'target_contact_id' => [(string) $targetId],
        'source_contact_id' => (string) $recipientId,
        'status_id:name' => 'Scheduled',
        'subject' => 'Email Test',
        'Email_Notification.Message_Template' => (string) $templateId,
        'Email_Notification.Template_Variables' => $variables,
      ])
      ->execute()
      ->single()['id'];

    $fieldIds = CustomField::get(FALSE)
      ->addWhere('custom_group_id.name', '=', 'Email_Notification')
      ->execute()
      ->indexBy('name')
      ->column('id');
    // Newer core versions pass the template ID on to the hook as an integer.
    $this->assertSame([
      'template' => (string) $templateId,
      'variables' => $variables,
    ], [
      'template' => (string) $this->preHookCustomValues[$fieldIds['Message_Template']],
      'variables' => $this->preHookCustomValues[$fieldIds['Template_Variables']],
    ]);

    $stored = Activity::get(FALSE)
      ->addSelect('activity_type_id', 'Email_Notification.Message_Template', 'Email_Notification.Template_Variables')
      ->addWhere('id', '=', $activityId)
      ->execute()
      ->single();
    $this->assertSame((int) $typeValue, $stored['activity_type_id']);
    $this->assertSame($templateId, $stored['Email_Notification.Message_Template']);
    $this->assertSame($variables, $stored['Email_Notification.Template_Variables']);
  }

  public function testFieldsOnlyApplyToAutomaticEmail(): void {
    $this->assertSame(
      ['Email_Notification.Message_Template', 'Email_Notification.Template_Variables'],
      $this->getEmailNotificationFields('Automatic Email')
    );
    $this->assertSame([], $this->getEmailNotificationFields('Meeting'));
  }

  private function getEmailNotificationFields(string $activityType): array {
    $fields = Activity::getFields(FALSE)
      ->setAction('create')
      ->addValue('activity_type_id:name', $activityType)
      ->execute()
      ->column('name');
    return array_values(preg_grep('/^Email_Notification\./', $fields));
  }

}
