<?php

use CRM_Emailnotification_ExtensionUtil as E;

return [
  [
    'name' => 'CustomGroup_Email_Notification',
    'entity' => 'CustomGroup',
    'cleanup' => 'never',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'name' => 'Email_Notification',
        'title' => E::ts('Email Notification'),
        'table_name' => 'civicrm_value_email_notification',
        'extends' => 'Activity',
        // AutomaticEmail.mgd.php sorts first, so core creates the activity type
        // before this group. A missing or inactive type would be dropped
        // silently, and the group would apply to every activity type.
        'extends_entity_column_value:name' => ['Automatic Email'],
        'style' => 'Inline',
        'collapse_display' => TRUE,
        'help_pre' => '',
        'help_post' => '',
        'collapse_adv_display' => TRUE,
        'is_public' => FALSE,
        'icon' => '',
        'is_active' => TRUE,
      ],
      'match' => [
        'name',
      ],
    ],
  ],
  [
    'name' => 'CustomGroup_Email_Notification_CustomField_Message_Template',
    'entity' => 'CustomField',
    'cleanup' => 'never',
    'update' => 'always',
    'params' => [
      'version' => 4,
      'values' => [
        'custom_group_id.name' => 'Email_Notification',
        'name' => 'Message_Template',
        'label' => E::ts('Message Template'),
        'data_type' => 'EntityReference',
        'html_type' => 'Autocomplete-Select',
        'text_length' => 255,
        'note_columns' => 60,
        'note_rows' => 4,
        'column_name' => 'message_template',
        'fk_entity' => 'MessageTemplate',
        'fk_entity_on_delete' => 'set_null',
        'is_active' => TRUE,
      ],
      'match' => [
        'name',
        'custom_group_id',
      ],
    ],
  ],
  [
    'name' => 'CustomGroup_Email_Notification_CustomField_Template_Variables',
    'entity' => 'CustomField',
    'cleanup' => 'never',
    'update' => 'always',
    'params' => [
      'version' => 4,
      'values' => [
        'custom_group_id.name' => 'Email_Notification',
        'name' => 'Template_Variables',
        'label' => E::ts('Template Variables'),
        'data_type' => 'Memo',
        'html_type' => 'TextArea',
        'attributes' => 'rows=4, cols=60',
        'note_columns' => 60,
        'note_rows' => 4,
        'column_name' => 'template_variables',
        'is_active' => TRUE,
      ],
      'match' => [
        'name',
        'custom_group_id',
      ],
    ],
  ],
];
