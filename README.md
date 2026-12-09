# emailnotification

[![Run unit tests](https://github.com/greenpeace-cee/emailnotification/actions/workflows/unit-tests.yml/badge.svg)](https://github.com/greenpeace-cee/emailnotification/actions/workflows/unit-tests.yml)

This is an [extension for CiviCRM](https://docs.civicrm.org/sysadmin/en/latest/customize/extensions/), licensed under [AGPL-3.0](LICENSE.txt).

## Requirements

* PHP 8.5+
* CiviCRM 6.21+

## Getting Started

This extension only defines an activity type and custom fields used for email
notifications. It doesn't send emails itself.

## Entities

* Activity type `Automatic Email`.
* Custom group `Email_Notification` for Automatic Email activities, with the
  fields `Message_Template` (a message template) and `Template_Variables` (the
  template's variables as a JSON object).

Set the fields with API4, as `Email_Notification.Message_Template` and
`Email_Notification.Template_Variables`.

## Development

Run the tests in a buildkit/civibuild environment:

```bash
CIVICRM_UF=UnitTests phpunit9
```
