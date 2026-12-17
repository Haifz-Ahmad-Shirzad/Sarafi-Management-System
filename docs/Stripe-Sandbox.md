# Atlantic assessment and sandbox demo

## Assessment sequence

Use the existing DEMO_GUIDE.md for the full walkthrough. Use fictional records on an isolated demo installation.

| Area | Demonstration | Automated evidence in server/tests/Feature |
| --- | --- | --- |
| Authentication and authorization | Register, sign in, show access denied for unassigned staff, use an authorized account, then sign out | ManagementWorkflowTest, AuthorizationGateTest, AtlanticFoundationTest |
| Dashboard and tables | Compare chart totals with posted sales. Filter by status, search, sort and follow the second page with over 15 matches | ManagementWorkflowTest, BusinessReportsTest |
| Eloquent and migrations | Show customer profile, sale items and user roles. Inspect migrations with php artisan migrate:status | ManagementWorkflowTest, BusinessWorkflowTest |
| Automation | Show php artisan schedule:list. Run php artisan aolms:daily-summary with a queue worker on demo data. Check notifications and repeat to show deduplication | AolmsAutomationTest |
| Reports and tests | Select a sales date range, open PDF and XLSX, compare totals, run php artisan test in the isolated test environment | BusinessReportsTest |

## Stripe test checkout

Use PHP 8.3.30 or compatible later PHP with curl and bcmath. From server/ run composer install, npm ci and npm run build. Set up a dedicated disposable demo database and local APP_KEY. Verify the database target before running php artisan migrate --seed on the new empty database. Never reset the operational database.

1. Use a Stripe sandbox. Run stripe login and then stripe listen --events checkout.session.completed,checkout.session.expired,payment_intent.payment_failed --forward-to http://127.0.0.1:8000/api/stripe-test/webhook
2. Set APP_URL=http://127.0.0.1:8000 in the local .env. Set STRIPE_TEST_ENABLED=true, STRIPE_TEST_SECRET to the sandbox sk_test_ key and STRIPE_TEST_WEBHOOK_SECRET to the whsec_ secret printed by the listener. Keep credentials out of Git and chat.
3. Run php artisan config:clear and php artisan serve. Keep the listener running. Sign in with sales.view and finance.manage. Open Business > Sales, select a posted USD test invoice for 10.00 and choose Stripe test. AFN is also offered by the app, subject to sandbox currency support and minimums. No currency conversion takes place.
4. Choose Pay test balance. On hosted Checkout use 4242 4242 4242 4242 with a future expiry and a test CVC. Return and refresh after the signed event arrives. Expect Paid, zero test balance and a printable test receipt. Verify the original invoice and real payment allocations are unchanged.
5. On another invoice test a decline with 4000 0000 0000 0002. Return and check Declined. Resume or cancel the session. Going back alone does not cancel a Stripe session.
6. Switch STRIPE_TEST_ENABLED back to false and clear cached configuration when done.

The sandbox tracks simulated payments separately. Only posted customer allocations and returns reduce the starting amount. Returning from Checkout never proves payment. If the page stays pending, inspect the listener for HTTP errors and resend the matching signed event. Automated tests mock Stripe transport and verify signed fixtures. A hosted payment requires a configured Stripe sandbox.

Stripe references

- https://docs.stripe.com/testing
- https://docs.stripe.com/checkout/fulfillment
- https://docs.stripe.com/webhooks/signature
