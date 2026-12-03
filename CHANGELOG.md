# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-02

### Added
- The **Passkey** sign-in method. A customer who signed in recently adds passkeys from **Sign-in & Security** and gets an email about each one. A passkey is also a second step: the first one gives the customer ten recovery codes, and a sign-in with the password or an email code then finishes with the passkey or a recovery code.
- Signing in with a passkey without typing an email address. A passkey the device verified signs the customer in with no second step, even when their account has one.
- Finishing a sign-in that waits for its second step with one of the customer's passkeys.
- A removed passkey no longer signs anybody in, and a passkey whose signature counter does not grow is refused.
- On the storefront: a **Sign in with a passkey** button among the sign-in form's other ways to sign in, under **Sign In**, with the reason a press did not sign in shown below it; passkeys offered in the autofill list of the email field on browsers that support it, also on stores that switch autocomplete off, offered again after a press that leaves the visitor on the page and after the browser brings the page back from its back/forward cache; the second-step page asking for the passkey as soon as it opens, with a **Use a passkey** button to ask again; and a **Passkeys** section in **Sign-in & Security** that lists each passkey with the day it was added and last used, removes one, and adds one with a name. A browser without passkeys sees no passkey button, and a note in the account section.
- The sign-in page stays fit for the full-page cache: it prints no form key for its passkey button, which posts the visitor's own form key at the moment it is pressed.
- **Stores > Configuration > Customers > Sign-in Methods > Passkeys**: switch passkeys on or off per website, and limit how many passkey sign-ins one network address may start within an hour (default 300).
