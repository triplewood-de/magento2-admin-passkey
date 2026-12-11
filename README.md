# Triplewood Admin Passkey

Admin passkey authentication for Magento 2 and Mage-OS backend users.

The module lets admin users register WebAuthn passkeys after they have signed in to the backend. Registered passkeys can then be used from the backend login screen with the `Login via Passkey` button. A user can have multiple passkeys and can remove their own passkeys. Administrators with the required ACL permission can also revoke passkeys from an admin user edit screen.

## Purpose

Backend administrator accounts are high-value targets. Password-only authentication is vulnerable to phishing, credential reuse, and leaked passwords. Passkeys use the browser WebAuthn API and public-key cryptography, so the private key stays on the user's device or security key and the login is bound to the configured backend domain.

This module is intended to:

- Add phishing-resistant backend login for admin users.
- Let each admin manage multiple passkeys, for example a laptop passkey and a hardware security key.
- Allow administrators to revoke compromised or obsolete passkeys.
- Support controlled rollout with configurable force-setup and password-login policies.
- Integrate with Magento Two-Factor Authentication without forcing passkey setup after a successful 2FA login.

## Features

- Backend login button: `Login via Passkey`.
- WebAuthn registration and assertion validation with `web-auth/webauthn-lib`.
- Discoverable passkey login.
- Multiple passkeys per admin user.
- Self-service passkey management for logged-in admin users.
- Admin-side revocation from the admin user edit form.
- Configurable passkey validity window.
- Configurable validity basis: `created_at` or `last_used_at`.
- Optional forced passkey setup after normal backend login.
- Optional policy to disallow password login for users who already have active passkeys.
- Optional setting for passkey login to satisfy Magento 2FA.

## Requirements

- PHP 8.2, 8.3, or 8.4.
- Magento 2 or Mage-OS backend.
- `web-auth/webauthn-lib` 5.3 or newer compatible 5.x release.
- A secure browser context for WebAuthn:
  - HTTPS in normal environments.
  - `localhost` is accepted by browsers for local development.
- A stable backend host name. Passkeys are bound to the relying party ID, usually the backend domain.

## Installation

Run the commands from the Magento root directory, or inside the PHP container/shell used by the project.

```bash
composer require triplewood/magento2-admin-passkey web-auth/webauthn-lib:^5.3
bin/magento module:enable Triplewood_AdminPasskey
bin/magento setup:upgrade
bin/magento cache:flush
```

For production deployments, also run the normal project build steps, for example DI compilation and static content deployment if your deployment process requires them.

```bash
bin/magento setup:di:compile
```

## Configuration

Configuration is available in the admin panel under:

`Stores > Configuration > TripleWood > Admin Passkey`

All values are stored below the `triplewood/admin_passkey/...` config path.

| Setting | Config path | Purpose |
| --- | --- | --- |
| Enabled | `triplewood/admin_passkey/enabled` | Enables or disables passkey functionality. |
| Force Passkey Setup | `triplewood/admin_passkey/force_setup` | Redirects logged-in admin users without passkeys to the passkey management screen. This does not apply after successful 2FA access has already been granted. |
| Passkey Login Satisfies 2FA | `triplewood/admin_passkey/login_satisfies_2fa` | Allows a successful passkey login to grant Magento 2FA access. |
| Disallow Password Login When Passkey Exists | `triplewood/admin_passkey/disallow_password_login_with_passkey` | Blocks normal password login for admin users who already have at least one active passkey. |
| Relying Party ID | `triplewood/admin_passkey/rp_id` | Optional WebAuthn RP ID override. Leave empty to use the current backend host. |
| Max Validity Time | `triplewood/admin_passkey/max_validity_time` | Number of validity units before a passkey is considered expired. Use `0` to disable expiry. |
| Max Validity Unit | `triplewood/admin_passkey/max_validity_unit` | Unit for the validity window. |
| Validity Basis | `triplewood/admin_passkey/validity_basis` | Date used for expiry calculation. `last_used_at` is the recommended default. |

## Usage

### Finding the passkey management screen

The self-service passkey management screen is linked from the user profile dropdown in the backend header. Open the dropdown under the current admin username and click `Passkeys`.

The screen is also available after backend login at the admin route `adminpasskey/manage/index`. The module does not add a separate top-level admin menu item.

Use the backend base URL for the installation and open that route, for example:

```text
<backend-base-url>/adminpasskey/manage/index
```

If admin secret keys are enabled, use a Magento-generated backend URL. The forced setup redirect opens the same screen automatically when `Force Passkey Setup` is enabled and the logged-in user has no active passkey.

### Registering a passkey

1. Sign in to the backend normally.
2. Open the passkey management screen at `adminpasskey/manage/index`.
3. Add a passkey and complete the browser prompt.
4. Optionally add more passkeys for backup devices.

The browser may offer a platform passkey, password-manager passkey, or hardware security key depending on the user's device and browser.

### Logging in with a passkey

1. Open the backend login screen.
2. Click `Login via Passkey`.
3. Complete the browser passkey prompt.

If `Passkey Login Satisfies 2FA` is enabled and Magento Two-Factor Authentication is installed, the passkey login grants 2FA access for that session.

### Removing a passkey

Users can remove their own passkeys from the backend passkey management screen. Removal requires an identity check. The user can confirm with their password or with a different passkey. The passkey being removed cannot be used to approve its own removal.

### Revoking a user's passkey

Administrators with the required ACL permission can revoke passkeys from the admin user edit form. Revocation marks the credential inactive without deleting the row, preserving audit history.

## Rollout Recommendations

Start with a staged rollout:

1. Enable the module without forcing setup.
2. Have administrator accounts register at least two passkeys each.
3. Verify passkey login on the real backend URL and all supported browsers.
4. Configure the relying party ID explicitly if the backend can be reached through multiple host names.
5. Enable `Force Passkey Setup` once recovery and support procedures are clear.
6. Enable `Disallow Password Login When Passkey Exists` only after enough admins have working backup passkeys.

Keep at least one documented recovery path for lost devices, broken authenticators, or domain/RP ID changes.

## Important Considerations

### HTTPS and domain stability

WebAuthn requires a secure browser context. In production, the backend must be served over HTTPS. Passkeys are bound to the relying party ID, so changing the backend domain or RP ID can make existing passkeys unusable.

### Relying Party ID

Leave the RP ID empty when the backend is served from one stable host and that host should be the passkey scope.

Set an explicit RP ID when the backend may be reached through different subdomains and you intentionally want passkeys scoped to a parent domain. The RP ID must be a registrable domain suffix of the current backend host. For example, an RP ID of `example.com` can work for `admin.example.com`, but not for an unrelated domain.

### Two-Factor Authentication

When `Passkey Login Satisfies 2FA` is enabled, a successful passkey login grants Magento 2FA access for the current session. This is useful because passkeys already require possession of the authenticator and user verification.

The forced passkey setup flow intentionally skips Magento 2FA challenge and configuration routes. Users who have just completed a successful 2FA flow are not forced into passkey setup by this module during that flow.

### Password login policy

`Disallow Password Login When Passkey Exists` only affects admin users with active passkeys. Users without passkeys can still use the normal login flow, which is important during rollout and recovery.

Before enabling this setting, make sure administrators have backup passkeys and that at least one privileged account can recover access if a device is lost.

### Passkey validity

The module can expire passkeys based on either:

- `last_used_at`: extends practical validity when a passkey is actively used.
- `created_at`: expires passkeys after a fixed age.

Using `last_used_at` is the default recommendation because inactive passkeys age out while regularly used passkeys remain valid.

### Browser and authenticator behavior

Browser support and passkey UX differ between operating systems, browsers, platform authenticators, password managers, and hardware security keys. Test the target combinations before enforcing setup for all admins.

### Backups and recovery

Administrators should register more than one passkey. A practical policy is one platform passkey and one hardware security key or synced password-manager passkey.

If all passkeys for an account are lost and password login is disallowed, another administrator must revoke that user's passkeys or configuration must be changed through normal operational access.

## Data Storage

Passkeys are stored in the `triplewood_admin_passkey_credential` table.

The module stores:

- The WebAuthn credential ID.
- A SHA-256 credential hash used for lookup.
- The serialized public credential record.
- Signature counter and transport information.
- Creation, last-used, expiry, and revocation timestamps.

Private keys are never stored by Magento. They remain on the user's authenticator.

## ACL

The module adds ACL resources for:

- Configuration access.
- Managing the current user's own passkeys.
- Managing/revoking passkeys for other admin users.

Assign these permissions only to roles that should be allowed to configure passkey policy or revoke passkeys for other administrators.

## Troubleshooting

### The browser does not show a passkey prompt

Check that the backend is served over HTTPS, the browser supports WebAuthn, and the page is not opened in an unsupported embedded browser.

### Registration or login fails after changing domains

Check the configured RP ID and the current backend host. Existing passkeys are bound to the old RP ID/domain and may need to be re-registered.

### Password login is blocked

If `Disallow Password Login When Passkey Exists` is enabled, users with active passkeys must use passkey login. An administrator can revoke the user's passkeys, or the setting can be disabled if operational recovery is needed.

### Forced setup redirects unexpectedly

Check whether `Force Passkey Setup` is enabled and whether the user already has an active, non-expired passkey. Magento 2FA routes are excluded from this redirect so users can complete 2FA challenge/configuration first.
