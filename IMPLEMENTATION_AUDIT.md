# Sports Player Platform implementation audit

Updated 26 November 2026. The review covered the implemented foundation, authentication, dashboard, and payment flows against the professional build plan, plus the existing public REST routes and profile moderation.

## Fixed

| Area | Finding and resolution |
| --- | --- |
| Activation and upgrades | The bootstrap required a Composer loader even though the plugin has no runtime Composer dependencies. It now runs directly on PHP 8.2. WordPress schema migrations can now update existing tables. Activation creates the 11 planned pages, and an admin visit provisions missing pages on existing installations. Pages found at the planned paths retain their existing content. |
| Authentication | WordPress password authentication now enforces SPP email verification. Registration, login, and reset use the original unslashed password. Dashboard redirects and links resolve WordPress page permalinks. |
| Player data and moderation | Public REST results include basic fields from published, non-password-protected player posts. Team reads require login and writes require administrator capability. Moderation requires publish permission and permission to edit the specific pending player post. Rejected posts remain editable through the owner's dashboard. |
| Dashboard and shortcodes | Coaches and parents can save published players from the directory and manage the shortlist in their dashboard. The articles shortcode accepts WordPress attributes, and the events shortcode reads the URL saved in plugin settings. |
| Membership and billing | Free and expired memberships are denied paid access. Checkout requires an enabled and configured gateway. Stripe verifies webhook signatures, grants or renews access from paid subscription invoices, and pauses on failed payments. PayPal uses recurring subscriptions with webhook verification. Gateway cancellation runs before local cancellation. Provider event IDs prevent duplicate payment history entries. |
| Messaging and pricing | Conversation reads are scoped to their participants and the dashboard enforces paid access for eligible roles. Pricing lists the available inbox access. Compose, message limits, and other unfinished paid benefits have been removed from the purchase promises. |

## Payment configuration and verification

- **Stripe** uses the WordPress HTTP API with hosted Checkout. Register the site's `/wp-json/spp/v1/stripe-webhook` endpoint for `invoice.paid`, `invoice.payment_failed`, and `customer.subscription.deleted`. Use its signing secret and an API key from the same Stripe environment. [Stripe subscription webhooks](https://docs.stripe.com/billing/subscriptions/webhooks)
- **PayPal** requires the REST app client ID and secret, the webhook ID, and matching active recurring billing plans for USD 29 monthly and USD 249 annually. Configure a single regular billing cycle per plan with no trial or setup fee. Register `/wp-json/spp/v1/paypal-webhook` for `PAYMENT.SALE.COMPLETED`, `BILLING.SUBSCRIPTION.PAYMENT.FAILED`, `BILLING.SUBSCRIPTION.SUSPENDED`, `BILLING.SUBSCRIPTION.CANCELLED`, and `BILLING.SUBSCRIPTION.EXPIRED`. [PayPal subscription events](https://developer.paypal.com/docs/subscriptions/reference/webhooks/) · [PayPal webhook verification](https://developer.paypal.com/api/rest/webhooks/rest/)
- Review any membership records created by the previous implementation against provider records. Legacy PayPal checkout used one-time orders. Stripe renewals and cancellation can look up legacy subscription IDs stored in user meta.
- Database and application integration checks ran against an isolated WordPress database with PHP 8.2. Checks covered activation, page preservation, schema upgrade, verification and passwords, shortlist and content shortcodes, membership expiry, REST access, profile moderation, messaging isolation, and mocked gateway activation, renewal, retries, and cancellation. External gateway sandbox sessions and email delivery remain unverified.

## Remaining build-plan work

- Complete messaging compose and reply, quotas, notifications, recruiting list management and export, and paid contact access.
- Complete the expanded public player and team presentation, profile-view reporting, admin reporting, transactional email infrastructure, and broader SEO work.
- Validate real Stripe Test Mode and PayPal Sandbox checkout end to end before enabling a live gateway. Verify payment delivery, renewals, and cancellation with each provider.

## Phase 3 dashboard follow-up

27 November 2026

| Finding | Resolution |
| --- | --- |
| Profile saves could move a published profile to review before field validation finished. | The player editor validates fields and image uploads before writing. The server resolves the signed-in player's profile, checks for stale edits, and serializes saves with admin moderation. Invalid submissions preserve the current profile. |
| The draft image and video controls called an unavailable upload function. | The dashboard uploads a profile photo and multiple gallery photos in one authenticated request. WordPress validates and stores raster images. The editor embeds YouTube and Vimeo links and retains existing video links. |
| Shortlist removal lacked the shortlist capability check. | Removal requires its own nonce and the shortlist capability, with the existing administrator access. Queries and removals use the signed-in account. |
| The membership screen obscured the difference between access and billing status. | The page shows the effective plan and subscription status separately, paginates the current account's ledger, and switches access to Free after the payment provider confirms cancellation. |
| The profile views counter used a rolling 30-day window. | The counter now uses the site's calendar month. Message and recruiting counts support the current and legacy database columns. |

Pending player posts are hidden from the public directory. Uploaded images use standard WordPress media URLs. Anyone who already has a direct file URL may be able to open the file while the player profile is pending. Live provider checkout and video playback require their respective external services.

Verification ran against disposable WordPress data. The 46 Chrome checks on WordPress 7.1.5 exercised role access, assets, field and upload validation, keyboard tabs, moderation, legacy profile data, shortlist isolation, payment history, and mocked Stripe cancellation. WordPress 6.2 checks covered plain permalinks, shortcode rendering, profile save, stats, and payment history.

## Phase 4 billing follow-up

| Finding | Resolution |
| --- | --- |
| Retrying an ambiguous checkout request could create another recurring subscription. | A user-specific checkout reservation reuses the provider request ID and the approval link. Selecting another plan requires the earlier session to close or be resolved. |
| Provider callbacks could update membership before the payment receipt was stored. | Provider authentication runs in the REST permission callback. Membership changes and payment history commit together in InnoDB, and repeated receipts are deduplicated. Old failures and terminal subscriptions cannot restore or overwrite the wrong paid access. |
| Admin plan changes or cancellations could leave the external subscription billing. | Provider-managed records use provider cancellation. Manual membership controls operate on the selected account's current local record. |
| The existing profile templates used the WordPress account email for paid contact display. | Eligible paid Coaches and Parents see the administrator-provided recruiting contact. The plugin applies the same entitlement to both built-in profile templates. |
| The Monthly recruiting cap lived only in the AJAX action. | The shared creation method enforces paid membership and the five-active-list Monthly allowance for AJAX and REST. |
| Pricing used inline checkout assets and an incomplete comparison. | The pricing shortcode uses scoped assets, lists Free / Monthly / Annual, highlights the current plan, and offers a comparison of available features. Annual priority support appears after an administrator sets its destination URL. |

Use the exact webhook URLs shown under **Sports Player Platform → Settings → Payment Gateways**. Keep a provider's credentials available while that account has active subscriptions. The payments switch controls new purchases. Signed callbacks and existing subscription cancellations continue to work with their configured provider. Billing uses the existing `spp_memberships` and `spp_payment_logs` tables with InnoDB. [Stripe webhook delivery and verification](https://docs.stripe.com/webhooks) · [PayPal webhook verification](https://developer.paypal.com/api/rest/webhooks/rest/)

Verification covered 43 billing checks and 21 Chrome checks on isolated WordPress 7.1.5 with mocked providers. WordPress 6.2 also passed the signed legacy Stripe invoice and plain-permalink checks. The pricing page returned HTTP 200 on Faast.

Complete an actual test purchase with each provider over a reachable HTTPS webhook URL before enabling live billing. PayPal approval-pending subscriptions remain resumable until PayPal reports a terminal state. Resolve an abandoned approval in PayPal when switching plans.

## Phase 5 messaging follow-up

| Finding | Resolution |
| --- | --- |
| New messages used legacy conversation rows alone. | New sends use `spp_message_threads` and `spp_messages`. They keep existing conversation URLs working. The additive `1.4.0` upgrade maps eligible legacy direct conversations, including records with the receiver alias. Existing group history stays readable for eligible participants and preserves recipient-specific visibility. |
| Several write paths could take different permission decisions or consume the last allowance twice. | AJAX and REST share the same send service. Paid Coaches start conversations and paid Players reply. A transaction stores the message, monthly count, and in-app notice. The sender lock and unique request key prevent quota races and duplicate sends. |
| Opening a GET route changed unread state, and the notification bell was missing. | Private reads are paged and side-effect free. The inbox acknowledges displayed messages separately. The dashboard shows both the message badge and a notification bell, refreshed every five seconds while visible. |
| Email alerts had no member-facing opt-in and could include private subject text. | Members can change the preference from Messages. Opted-in recipients with active paid access receive a sender name and an inbox link. The subject and body of the private message stay in the inbox. |
| Deleting a conversation could leave its mapped thread behind. | Moderator deletion removes the conversation, messages, mapped thread and linked notices together. Current-month usage stays recorded after moderation. |

The write path uses InnoDB for the messaging, notification, and membership tables. A Coach can invite an eligible Free Player, who can open the inbox after obtaining paid access. New conversation titles allow 120 characters and messages allow 2,000 characters. The browser works with five-second polling and can use the optional configured WebSocket relay to request an earlier refresh.

Verification passed 42 integration checks and 23 Chrome checks on isolated WordPress 7.1.5. A concurrent-send test confirmed that two attempts at 49 messages yield one accepted send and one quota rejection. Additional checks verified the next calendar month's allowance, Annual sends above 50, and messaging with plain permalinks on WordPress 6.2. The fixture captured notification mail locally. Real SMTP delivery and a deployed WebSocket relay remain unverified.
