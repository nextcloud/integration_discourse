<!--
  - SPDX-FileCopyrightText: 2020 Nextcloud GmbH and Nextcloud contributors
  - SPDX-License-Identifier: CC0-1.0
-->
# Discourse integration into Nextcloud

🗨️ Discourse integration provides a dashboard widget displaying your important notifications
and the ability to find topics and posts with Nextcloud's unified search.

## 🔧 Configuration

### User settings

The account configuration happens in the "Connected accounts" user settings section.

A link to the "Connected accounts" user settings section will be displayed in the widget for users who didn't configure a Discourse account.

## Audit log

With the Auditing / Logging app (`admin_audit`) enabled, these actions are written to the audit log. On Nextcloud 36 and later each entry also carries its operation id.

| Operation | Logged when |
| --- | --- |
| `integration_discourse.account.connected` | A user connects their Discourse account (Discourse user name and server address are logged, never the API key) |
| `integration_discourse.account.disconnected` | A user disconnects their Discourse account |

## 🛠️ State of maintenance

While there are some things that could be done to further improve this app, the app is currently maintained with **limited effort**. This means:

* The main functionality works for the majority of the use cases
* We will ensure that the app will continue to work like this for future releases and we will fix bugs that we classify as 'critical'
* We will not invest further development resources ourselves in advancing the app with new features
* We do review and enthusiastically welcome community PR's

We would be more than excited if you would like to collaborate with us. We will merge pull requests for new features and fixes. We also would love to welcome co-maintainers.

If you are a customer of Nextcloud and you have a strong business case for any development of this app, we will consider your wishes for our roadmap. Please contact your account manager to talk about the possibilities.
