# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-02

### Added
- **Email me a sign-in code** on the sign-in page, under **Sign In** among the other ways to sign in: the customer types their email address and gets a 6-digit code and a **Sign in** button by email. The code signs them in on the **Enter your code** page. Enter in the sign-in form still signs in with the password.
- **Sign in with an email code**: a page of its own that asks only for the email address. The button opens it when the email field is empty, and it works without JavaScript.
- The **Sign in** button of the email opens a page with **Continue signing in**; only that button signs in, so a mail scanner that opens the link signs nobody in. The link and the code work once. The page names the account it signs into by its full address, so a customer sent somebody else's link sees whose account it opens (a masked form could be matched by an address chosen for it). A code or link stops working once the account's email address changes.
- The answer to a request is the same whether or not an account exists for the address, and no email goes to an address without an account.
- A code works for 10 minutes and allows 5 entries. At most 3 codes per address in 15 minutes, and 20 requests per client network in an hour.
- At most 10 wrong codes per address in an hour, across all its codes, whether or not an account has the address. Then even the right code is refused and no new code is sent until the hour has passed.
- An account with a second step goes on to the **Finish signing in** page after the code.
- **Stores > Configuration > Customers > Sign-in Methods > Email Code**: switch it on or off per website, the code lifetime, the wrong codes allowed per hour, the email template and the sender.
