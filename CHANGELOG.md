# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.2.0] - 2026-12-18

### Changed
- The passkey's part of the second-step page is the first panel of **Two-step verification** (`sort_order` 10) (with
  `hryvinskyi/magento2-customer-sign-in-frontend` 1.2, now required): the heading **Two-step verification**,
  `Confirm it is you with the passkey on this device or your phone.` and the button **Sign in with a passkey**
  (was **Use a passkey**). A browser without passkeys reads `This browser cannot use passkeys. Choose another way to
  confirm it is you below.` Under it, **Can't use your passkey?**; from another panel, **Use a passkey instead** opens
  it.

### Removed
- The `alternative_label` argument of the **Sign-in & Security** section, and the phrases
  `Confirm with the passkey on this device or your phone.` and `Use a passkey` from the package's translations.

## [1.1.0] - 2026-12-10

### Added
- The passkey provider of an added or removed passkey, named for the people a store tells about it through the
  engine's factor details (`Model\PasskeyFactorDetails`): twenty common providers by authenticator model, which a
  store extends through the `names` argument of `Model\AuthenticatorNames`.
- The **Passkeys** section comes first on **Sign-in & Security** and offers itself as **Use a passkey instead** while
  a customer sets up their first second step.

### Changed
- A passkey the store refuses to add says the store's own reason, for example a hold until a change of e-mail address
  is confirmed, instead of `Passkey sign-in is not available.`
- The passkey prompt of the second-step page says `Your sign-in took too long and has ended. Sign in again.` when the
  waiting sign-in passed its time limit, and `There were too many wrong entries. Sign in again.` when its entries were
  used up.
- The limit of passkey sign-ins per network address counts the visitor's address as the store resolves it, behind a
  proxy too when the store names the header that proxy sets (`hryvinskyi/magento2-client-address` 1.1).
- **Passkey Sign-ins per Network per Hour** (`customer_sign_in/passkey/options_per_client_hour`) is read by the
  sign-in engine's rule for number settings (`Hryvinskyi\CustomerSignIn\Api\SettingNumberInterface`), at least 0: a
  value that is not a whole number written with digits alone (`300x`, ` 300 `, `-5`, an empty value), which was read
  as 0 and turned the limit off, is read as the default of 300. `0` still means no limit. The admin and
  `bin/magento config:set` refuse such a value on save.
- Requires `hryvinskyi/magento2-customer-sign-in`, `-api` and `-frontend` 1.1, and `hryvinskyi/magento2-client-address` 1.1.

## [1.0.0] - 2026-12-02

### Added
- The **Passkey** sign-in method. A customer who signed in recently adds passkeys from **Sign-in & Security** and gets an email about each one. A passkey is also a second step: the first one gives the customer ten recovery codes, and a sign-in with the password or an email code then finishes with the passkey or a recovery code.
- Signing in with a passkey without typing an email address. A passkey the device verified signs the customer in with no second step, even when their account has one.
- Finishing a sign-in that waits for its second step with one of the customer's passkeys.
- A removed passkey no longer signs anybody in, and a passkey whose signature counter does not grow is refused.
- On the storefront: a **Sign in with a passkey** button among the sign-in form's other ways to sign in, under **Sign In**, with the reason a press did not sign in shown below it; passkeys offered in the autofill list of the email field on browsers that support it, also on stores that switch autocomplete off, offered again after a press that leaves the visitor on the page and after the browser brings the page back from its back/forward cache; the second-step page asking for the passkey as soon as it opens, with a **Use a passkey** button to ask again; and a **Passkeys** section in **Sign-in & Security** that lists each passkey with the day it was added and last used, removes one, and adds one with a name. A browser without passkeys sees no passkey button, and a note in the account section.
- The sign-in page stays fit for the full-page cache: it prints no form key for its passkey button, which posts the visitor's own form key at the moment it is pressed.
- **Stores > Configuration > Customers > Sign-in Methods > Passkeys**: switch passkeys on or off per website, and limit how many passkey sign-ins one network address may start within an hour (default 300).
