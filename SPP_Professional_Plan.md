# 🏆 Sports Player Platform — Professional Build Plan

Updated **7 December 2026** after auditing the current plugin and local Faast site. This audit used source inspection, read-only database queries, guest HTTP and REST requests, and syntax checks. The authenticated results below come from Copilot's 4 and 7 December QA reports and earlier fixtures.

## Faast site architecture

- Build Faast on Amelia and native WordPress templates and blocks. Use **Secure Custom Fields (SCF)** for editable layout sections, copy, and media. SPP supplies dynamic platform features and data through its existing templates, shortcodes, and APIs. Site implementation work stays within the Amelia, SCF, and SPP stack.
- SCF and Amelia are active on Faast. Amelia already defines SCF fields for the homepage and shared header and footer. The read-only inventory found one published Elementor library kit and no published pages or posts authored with Elementor. [Amelia SCF field mapping](../../themes/amelia-child/docs/scf-field-mapping.md)
- Verify full-site SCF content editing and rendering in an isolated WordPress instance running Amelia, SCF, and SPP. Cover the homepage, shared navigation, public directories, informational pages, authentication, and dashboard. Verify an SCF field edit on the rendered page as part of acceptance.
- The 7 December isolated PHP CLI smoke passed with Amelia, SCF, and SPP. A saved SCF heading rendered in Amelia's native homepage block. Rankings and Login rendered their WordPress templates, and guest Dashboard requests redirected to Login. Full-site and signed-in browser acceptance remain open.

## Current state

Core implementation exists in **all 12 phases** (12/12 core code present). By primary status, **2 have their core scope in place, 6 have open acceptance or release work, and 4 have their remaining work on hold**. These are phase counts. Project acceptance and integration are pending. Several phases still require authenticated browser testing or external services.

| Phase | Status | What is in place and what remains |
|---|---|---|
| 1. Foundation and database | Core in place | Bootstrap, versioned DB upgrades, content types, roles, and page provisioning. Faast has schema `1.6.1`, page version `7`, role version `1.3.0`, and all 18 plugin tables, including `spp_guardian_links`. Rankings Player/Category unique index and category `updated_at` timestamp are in place. |
| 2. Authentication | Acceptance open | Copilot reported registration, sign-in, and default landing pages for Player, Coach, and Parent/Guardian. Faast has linked Player and Coach QA profiles. Email verification, password reset, return URLs, and broader role checks remain open. |
| 3. User dashboard | Acceptance open | Role-specific dashboard, profile editing and moderation, uploads, membership history, and shortlist. Copilot reported the main Guardian state transitions and tested redirects on restricted Parent routes. Decision controls, decline, ownership, and unverified access need further browser coverage. |
| 4. Membership and billing | On hold | Shared Free, Monthly, and Annual catalogue, provider adapters, checkout, and webhook routes exist. Earlier tests used mocks. Provider sandbox acceptance, settings, renewals, cancellation, and refund work remain on hold. |
| 5. Messaging | Deployment on hold | Inbox, direct messages, replies, polling, quotas, notifications, and optional email are implemented. Copilot reported the free Parent Messages gate before and after Guardian approval. Cross-role sending, reading, replies, limits, and delivery still need current end-to-end verification. |
| 6. Public frontend | Acceptance open | Player, Team, Coach, Tournament, Rankings, Articles, Blog, About, Contact, and Pricing routes respond locally. Validate the latest public UI, confirm the publishing path, and replace legal demo copy with approved content before public launch. |
| 7. Recruiting | Core in place | Paid Coach lists, notes, CSV, sharing, and profile interest reporting. Paid Coach and Parent/Guardian shortlist access is in code. Include the Parent shortlist in the role regression. |
| 8. Admin panel | Acceptance open | Native content lists, moderation, roster editing, memberships, analytics, settings, and the new Platform Accounts screen. Pagination (50 per page) enables access to all accounts. Authenticated browser verification is pending. |
| 9. Email | On hold | Transactional templates, send hooks, and admin email logs are implemented. Earlier checks used mocked mail. Admin resend and live SMTP testing await the client's email setup. |
| 10. SEO | On hold | Player and Team schema, archive canonicals, sitemap filtering, and protected-profile handling are in place. Filtered Player Directory rules and release-wide sitemap and metadata coverage remain on hold. |
| 11. Frontend polish | Acceptance open | Shared Amelia shell, responsive templates, carousels, filters, and AJAX states are in place. Desktop and mobile visual, keyboard, and focus testing remains open for the latest screens. |
| 12. Security and performance | Release review open | Earlier automated checks covered public data exposure, admin actions, uploads, and rendering. The newest changes need a permissions and consent review. Production profiling and asset checks remain open. |

## Verified on Faast on 4 December

- PHP syntax passed for **112 files** on PHP 8.2.12. JavaScript syntax passed for **13 files**, including the optional relay.
- The local database uses pretty permalinks and has **26** public, password-free Players, **4** Coach Profiles, **2** Tournaments, **1** Team, **12** regular WordPress posts, and **0** public, password-free `spp_article` posts.
- Home, Players, Teams, Rankings, Coaches, Tournaments, Articles, Blog, Pricing, About, Contact, Login, Register, Reset Password, and the three legal pages returned HTTP 200. The guest Dashboard and Shortlist redirected to Login. Guest access to the Platform Accounts admin URL redirected to WordPress login.
- The Player Directory reported 26 total players and 18 Cricket results. Page 2 rendered 12 rows, and an unmatched name search reported zero results. The archive emitted canonical tags on the base, filtered, and paginated URLs sampled. The Rankings category URL returned HTTP 200. The sitemap index responded.
- The homepage and Pricing both rendered **$0**, **$29**, and **$249**. The Parent/Guardian registration form included the optional player username or email field.
- Blog rendered eight regular posts on page 1 and four on page 2. `/blog/?paged=2` redirected to `/blog/page/2/`. The separate `/articles/` archive rendered its empty state, consistent with the current database. Disclaimer, Privacy Policy, and Terms & Conditions served their shared template with demo copy.
- The live REST index matched the registered plugin routes listed below. Guest GET returned HTTP 200 for Players and HTTP 401 for Teams, Messages, Notifications, and Recruiting Lists.

Authenticated submissions, browser interactions, provider calls, live email, and old fixture suites were outside this audit's verification. The workspace has no Git metadata or checked-in fixture suite. Historical results below are recorded as earlier evidence.

## Verified on Faast on 7 December

- Syntax checks passed for **112 PHP files** and **13 JavaScript files**.
- Schema **1.6.1**, page version **7**, role version **1.3.0**. Home, Players, Rankings, Coaches, Tournaments, Teams, Blog, Articles, Pricing, About, Contact, Login, Register, Reset Password, Disclaimer, Privacy Policy, Terms & Conditions, and Sitemap returned HTTP 200. Guest Dashboard, Edit Profile, Messages, and Shortlist redirected to Login.
- Rankings API GET `/wp-json/spp/v1/rankings?per_page=10` returned 10 of 25 total. Unmatched search returned 0. Guest REST GET `/players` returned 200. Guest `/teams`, `/messages`, `/recruiting-lists` returned 401.
- The Articles archive is empty and all three legal pages display demo copy. The database contains **27** public password-free Players, **4** Coaches, **2** Tournaments, **1** Team, **12** regular WordPress posts, and **0** published Articles. It also contains **3** QA accounts, **1** published QA Player, **1** draft QA Coach profile, and **1** approved QA Guardian link.
- The loopback relay at port 8080 refused connections. The WordPress relay setting is disabled and its URL and shared key are unset.

### QA continuation report (7 December, current session)

#### Passed

- **Authentication and Guardian access**
  - Verified email-verification gate for Player, Coach, and Parent/Guardian (unverified login blocked with `?spp_auth=unverified`).
  - Verified email confirmation flow and role return paths to `/dashboard/edit-profile/` (Player), `/dashboard/recruiting/` (Coach), and `/dashboard/shortlist/` (Parent/Guardian).
  - Verified password-reset request flow for all three roles from `/reset-password/`.
  - Verified password-reset confirm + sign-in for Player with a fresh reset link.
  - Verified Guardian lifecycle and boundaries: pending request creation, owner-side decision controls, decline/revoke state behavior, and unrelated account non-ownership behavior.
  - Confirmed recruiting contact area uses admin-defined details, while Guardian contact path stays in in-app messaging.
- **Messaging and shortlist**
  - Verified Parent ↔ Player real-thread flow at `/dashboard/messages/`: send, read, reply, and unread badge behavior.
  - Verified existing-thread visibility after Guardian revoke remains accessible but reply controls are removed (read-only conversation behavior).
- **Admin browser QA**
  - Verified `/wp-admin/admin.php?page=spp-player-accounts` role filters via `spp_account_role` for Player/Parent/Coach and confirmed 50-per-page listing mode.
  - Verified save flows for `/wp-admin/admin.php?page=spp-pricing` and `/wp-admin/admin.php?page=spp-settings` with post-save success notice.
  - Verified Analytics page renders at mobile width in authenticated admin browser session.

#### Fixed

- No Sports Player Platform source-code defect was reproducibly isolated and fixed in this pass.
- Restored temporary QA data/config used during validation:
  - reverted temporary email-verification test toggle in plugin settings,
  - removed temporary coach monthly-limit test membership record,
  - restored the pre-existing QA Guardian link state used for non-disposable fixture checks.

#### Pending / blockers

- Broader authenticated Faast browser QA remains susceptible to unrelated KPH/Elementor fatals. Continue high-confidence acceptance in isolated Amelia + SCF + SPP fixtures where applicable.

#### Browser checks run in this pass

- Public/auth routes: `/register/`, `/login/`, `/reset-password/`, `/verify-email/`, `/dashboard/edit-profile/`, `/dashboard/messages/`, `/dashboard/shortlist/`, `/dashboard/recruiting/`.
- Admin routes: `/wp-admin/admin.php?page=spp-player-accounts`, `/wp-admin/admin.php?page=spp-pricing`, `/wp-admin/admin.php?page=spp-settings`, `/wp-admin/admin.php?page=spp-reports`.
- Mail flow validation used local Mailpit API (`127.0.0.1:10000`) for verification/reset link retrieval.

#### Syntax checks run in this pass

- PHP lint: **112/112 passed** (`php -l` across plugin PHP files).
- JavaScript syntax: **13/13 passed** (`node --check` across plugin JS files).

#### Changed files in this pass

- `SPP_Professional_Plan.md` (QA continuation status update only; no plugin source-code edits).

### Fixture-only Parent/Guardian password-reset completion (7 December follow-up)

Environment confirmed before testing:

- Isolated fixture root: `%TEMP%\\spp-guardian-4c4d493c7bb2`
- Database prefix: `guardian_fixture_`
- Theme stack: Amelia child stylesheet active (`amelia-child`)
- Required stack active: Secure Custom Fields + Sports Player Platform

Browser results (fixture only):

- ✅ Created a disposable Parent/Guardian account in the fixture.
- ✅ Opened `/reset-password/` and submitted the reset request from the browser form.
- ✅ Opened the fixture-captured reset link and set a new password successfully.
- ✅ Confirmed old password is rejected (`?spp_auth=invalid_login`).
- ✅ Confirmed new password signs in and lands on Parent Dashboard (`/dashboard/` with Parent navigation and Shortlist tab visible).

PHP syntax results (separate):

- ✅ `includes/auth/class-spp-auth.php` lint passed in fixture.
- ✅ Fixture mail-capture mu-plugin lint passed.

Files changed in this follow-up:

- `SPP_Professional_Plan.md`
- `%TEMP%\\spp-guardian-4c4d493c7bb2\\wp-content\\mu-plugins\\guardian-fixture-guard.php` (fixture-only email capture persistence for local reset-link retrieval; no SPP plugin source changes).

Open blocker status for this scope:

- None. Parent/Guardian password-reset browser QA is complete in the isolated fixture.

### Fixture-only Coach monthly messaging quota completion (7 December follow-up)

Setup used in isolated fixture (`%TEMP%\\spp-guardian-4c4d493c7bb2`):

- Verified Coach account with active **Monthly** membership.
- Eligible Player recipient with published, password-free Player profile.
- Published, password-free Coach profile linked to the Coach account.
- Compose recipient select on `/dashboard/messages/` confirmed the Player is selectable before quota checks.
- Monthly usage baseline prepared at **49** for the current site month (`messages_month` aligned to the fixture WordPress site timezone month).

Browser and authenticated endpoint results:

- ✅ **Send 50** (normal signed-in messaging flow): message persisted in conversation thread and monthly usage advanced to **50**.
- ✅ **Send 51** (reply attempt at limit): server returned **429** quota response (`spp_message_quota`) with the configured quota message.
- ✅ Post-51 verification: monthly usage remained **50** and stored sender message count did not increase.

PHP syntax results (separate):

- ✅ `includes/messaging/class-spp-messaging.php` lint passed.
- ✅ `includes/messaging/class-spp-message-store.php` lint passed.

Files changed in this follow-up:

- `SPP_Professional_Plan.md` (report update only; no Sports Player Platform source-code changes required).

Remaining blocker for this scope:

- None. Coach monthly quota boundary QA (49/50/51) is complete in the isolated fixture.

### Fixture-only Team roster two-tab stale-save completion (7 December follow-up)

Setup used in isolated fixture (`%TEMP%\\spp-guardian-4c4d493c7bb2`):

- Signed in as fixture admin in WordPress admin.
- Created disposable fixture records:
  - Teams: `Fixture Team Alpha`, `Fixture Team Beta`
  - Players: `Fixture Roster Player 1`, `Fixture Roster Player 2`, `Fixture Roster Player 3`
- Loaded the same Team editor (`Fixture Team Alpha`) in two browser tabs with the same initial roster fingerprint and order.

Browser results:

- ✅ **Tab A reorder + save** succeeded.
  - Saved order updated in Team editor.
  - Public Team Alpha roster reflected the saved order.
- ✅ **Tab B stale save without reload** correctly rejected.
  - Observed stale-roster admin notice:
    `This team roster was changed in another tab or by another editor after this page was loaded. Reload the Team editor and try again. No roster changes were applied.`
  - Tab A saved order remained intact after the stale attempt.
- ✅ **Tab B reload + fresh change** succeeded with updated roster fingerprint and saved order.
- ✅ **Player transfer between two fixture teams via roster editor** succeeded.
  - Team Alpha public roster removed transferred player.
  - Team Beta public roster showed transferred player.
  - Player current team metadata reflected destination Team Beta, while preserving historical Team Alpha row.

PHP syntax results (separate):

- ✅ `admin/class-spp-team-editor.php` lint passed.
- ✅ `includes/player/class-spp-player-profile.php` lint passed.

Files changed in this follow-up:

- `SPP_Professional_Plan.md` (report update only; no Sports Player Platform source-code changes required).

Remaining blocker for this scope:

- None. Team roster two-tab stale-save and transfer QA is complete in the isolated fixture.

### Fixture-only SCF shared header/footer verification (7 December follow-up)

Pages tested:

- `/` (Home)
- `/players/`
- `/rankings/`

Browser results:

- ✅ In **Amelia Settings** (`/wp-admin/admin.php?page=amelia-settings`), changed one header navigation label and one footer link label to temporary test values.
- ✅ Confirmed both temporary labels rendered on Home, Players, and Rankings without per-page edits.
- ✅ Desktop keyboard check: focused header nav link and activated it with Enter; navigation worked.
- ✅ Mobile check at narrow width:
  - menu button opened (`aria-expanded=true`) and closed (`aria-expanded=false`),
  - keyboard activation of a nav link worked,
  - focused nav link retained a visible focus style (outline/box-shadow present).
- ✅ Restored original fixture header/footer option snapshot and confirmed temporary labels no longer rendered on Home, Players, and Rankings.

PHP syntax results (separate):

- ✅ `template-parts/homepage/header.php` lint passed.
- ✅ `template-parts/homepage/footer.php` lint passed.

Files changed in this follow-up:

- `SPP_Professional_Plan.md` (report update only; no SPP plugin or Amelia source-code changes required).

Remaining blocker for this scope:

- None. Shared SCF header/footer propagation and restore checks are complete in the isolated fixture.

## Copilot QA reported on 4 December

- **Authentication and dashboard.** Player, Coach, and Parent/Guardian registered, signed in, and reached the expected landing pages. Player Edit Profile opened. A free Coach reached Recruiting and saw the plan gate. Parent Edit Profile and Recruiting redirected to Dashboard. Source inspection confirmed the redirect in the role-restricted dashboard route guard.
- **Guardian and Messages access.** Copilot observed pending, approved, revoked, and pending again after a new request. The profile link disappeared after revocation. An unpublished Player lookup was rejected. The Player decision controls have partial UI coverage. In the sampled free Parent case, Messages redirected to Pricing before approval and opened after approval.
- **Rankings and mobile navigation.** Copilot reported desktop, tablet, and mobile Rankings checks covering search, category and sport filters, sort, pagination, page size, reset, URL state, and loading and error states. It also reported opening and closing the mobile dashboard menu and dismissing it with Escape at 390px. Cross-module keyboard and visual QA remain open.
- **Local WebSocket relay.** Copilot reported successful startup, health HTTP 200, and signed publish HTTP 202. WordPress-to-browser delivery, reconnect or polling fallback, and production rollout still need acceptance.

## Remaining work in priority order

| Priority | Work | Acceptance criteria |
|---|---|---|
| 1 | Guardian decision controls and role boundaries | Verify Decline, owner binding, unrelated and unverified accounts, and protected profile lookup. Check visibility and feedback in the Player decision UI and Parent dashboard across the three stored states. |
| 2 | Authentication and signed-in role workflows | Keep broader signed-in regression open: role tabs, profile saves, account ownership boundaries, and paid-contact/shortlist/recruiting permission combinations. **Parent/Guardian password-reset browser flow is already verified in the isolated fixture.** |
| 3 | Messaging actions and limits | Continue cross-role Coach/Player and Coach/Parent delivery/read/reply regression and notification behavior. **Monthly Coach quota boundary (49/50/51) is already verified in the isolated fixture.** |
| 4 | Authenticated Admin browser QA | Continue remaining admin regression, especially Player editor stale-save and independent notice paths. **Team roster two-tab stale-save, reorder persistence, and roster transfer are already verified in the isolated fixture.** |
| 5 | SCF public-site and content acceptance | Verify SCF field edits on the homepage, shared header and footer, and editable public-page sections in the isolated Amelia, SCF, and SPP setup. Check cross-module mobile and keyboard behavior, public filters and pagination, shared navigation, gallery, and form submissions. Confirm the Blog or Articles publishing workflow. Replace demo legal text with approved copy. |
| 6 | Release checks and QA fixture cleanup | Verify changed permissions and cache boundaries. Profile representative directory, Rankings, roster, and Analytics requests. Review the local QA accounts, profiles, and Guardian link and remove test data from the release dataset before launch. |

### On hold

- Payment gateway work, provider settings, sandbox checkout and verification, refunds, and live provider checks until the non-payment priorities are complete.
- WordPress-to-relay browser delivery, reconnect or polling fallback, and production WebSocket deployment checks. The relay passed the 4 December loopback smoke test. The current WordPress relay setting is disabled.
- Admin email resend and live SMTP delivery until the client's email setup is available.
- Player Directory canonical policy, filtered pagination SEO, and release-wide sitemap and metadata coverage.

## Build phases

### 1. Foundation and database

- `sports-player-platform.php` loads the core module. The plugin has activation, versioned migration with locks, page provisioning, and a separate uninstall entry point. Shared role, membership, page, and metadata helpers live in `includes/functions.php`.
- `class-spp-db-schema.php` defines 18 tables. They cover Players, Teams, Rankings and history, categories, memberships, conversations, message threads, messages, recruiting lists and players, interest, saved players, guardian links, notifications, views, payment logs, and email logs.
- The v7 page installer provisions missing paths on activation or upgrade and preserves existing pages. The current version guard returns early after successful provisioning. Fresh-install, upgrade, and an already-current site's missing-page scenario are separate checks. The earlier [Rankings provisioning audit](IMPLEMENTATION_AUDIT.md) applies to its original version.

### 2. Authentication

- Role-first registration supports Player/Athlete, Coach/Recruiter, and Parent/Guardian. It creates linked draft directory records for new Players and Coaches. Parent accounts use the relationship request flow.
- Email verification can be enabled in settings. When enabled, the confirmation flow consumes the verification token and pending users are blocked from sign-in. Password recovery uses WordPress reset keys. Login rate limiting is configured for five attempts per 15 minutes.
- Default landing pages are Dashboard for Player and Parent/Guardian, Recruiting for Coach, and WordPress Admin for administrators. Role-restricted dashboard routes redirect to Dashboard. Embedded shortcodes also apply access checks. Copilot covered the sampled landing pages and Parent redirects. Verification, reset, return URLs, and broader signed-in actions remain open.

### 3. Dashboard and guardian links

| Section | Intended access |
|---|---|
| Dashboard and Membership | Signed-in accounts with dashboard access |
| Edit Profile | Player editing their own profile |
| Messages | Eligible paid accounts, approved family access, or an eligible existing conversation, with participant checks |
| Shortlist | Coach and Parent/Guardian. Saving a player requires active paid access. |
| Recruiting | Coach. List operations require the appropriate membership and ownership. |

- Player editing includes personal, athletic, academic, award, and media fields, profile completion, AJAX saves, and moderation. The membership tab displays current status and payment history.
- Parents can request a link on registration or from their dashboard. The Player can approve or decline from Edit Profile and later revoke an approved link. The code stores states in `spp_guardian_links` and creates in-app request and decision notifications.
- Guardian contact uses in-app messages. The recruiting contact box displays administrator-provided details. The earlier contact fixture passed **25/25 contact checks** and **63/63 Guardian workflow checks**. The newer request lookup requires a published password-free Player profile. Copilot covered the sampled published and unpublished cases on 4 December. Decline, decision controls, owner binding, and unverified access remain open.

### 4. Membership and billing

| Plan | Current local price | Core entitlement |
|---|---:|---|
| Free | $0 | Public browsing. Family or existing-thread messaging follows the separate eligibility rules. |
| Monthly | $29/month | Paid contact and messaging where eligible, 50 messages per month, and up to five active recruiting lists for Coaches. |
| Annual | $249/year | Eligible paid features and unlimited messaging and recruiting lists. Priority support is available when configured. |

- **Players → Pricing**, the homepage, and `/pricing/` use the same catalogue. Earlier isolated validation kept Free at zero, including legacy settings, and rejected nonfinite prices.
- WordPress HTTP integrations for Stripe and PayPal, hosted checkout, signed webhook handling, and cancellation paths exist. Manual admin membership change, extension, and cancellation were tested earlier, with provider results mocked. Provider work and refunds remain on hold.

### 5. Messaging

- Implemented threaded inbox, replies, unread counts, recipient lookup, AJAX polling, notification read state, optional email preferences, and a standalone WebSocket relay. Monthly users have a 50-message limit. Annual users have no monthly quota.
- Copilot's 4 December authenticated exercise covered the sampled Parent Messages access gate and the free Coach Recruiting plan notice. Current cross-role message delivery, read and reply behavior, quotas, and notifications remain open. The local relay smoke test and current configuration are recorded above.
- Current code checks verified roles and conversation eligibility. Coach/Player messages require public linked profiles, Coach/Parent messages require a public Coach and an approved Parent link, and Parent/Player messages require the link for that Player. Verify the rules across inbox, compose, profile shortcuts, REST/AJAX, and replies. Reconcile the Pricing comparison with family messaging and the rules for existing threads.

### 6. Public frontend

| Route | Implementation and evidence |
|---|---|
| `/players/` | Semantic table, responsive scrolling, shared server/AJAX row template, name, sport, position, graduation year, ranking, location and height filters, sorting, and pagination. Current base, Cricket, second-page, and empty results were checked. |
| Player detail | Dynamic biography, stats, academics, awards, gallery/lightbox, highlights, paid contact, and recruiting controls. The earlier 26-profile demo run included Ayan Kestrel. Public Player detail requests record views, so details were left out of the current HTTP checks. |
| `/teams/` and Team detail | Sport filter, paginated cards, metadata, and public roster. Managed rosters render the saved order and preserve legacy team and season support. Demo City Cricket Club was used in earlier local acceptance. |
| `/rankings/` | WordPress page, active category selector, public rankings, rank history indicators, and configurable player links. Rankings AJAX search, filter, and sort with pagination are implemented. Live GET `/wp-json/spp/v1/rankings` returned HTTP 200 with 10 rows at per_page=10 (25 total); unmatched search returned 0. Earlier fixture checks passed for omitted, `true`, `1`, `false`, and `0` link settings. |
| `/coach-profiles/` and Coach detail | Dynamic profiles with name and experience filters, debounced AJAX, reset, pagination, history, optional contact and booking details, and linked-account messaging entry points. |
| `/tournaments/` and Tournament detail | Upcoming event cards, category filtering, AJAX pagination, grid/list switch, and dynamic detail, schedule, fees, venue, and registration status. |
| Homepage | Live pricing, next-event countdown, Coach cards, rankings preview, testimonials, carousels, and the latest six articles. |
| `/blog/`, `/articles/`, and article detail | Blog lists regular WordPress posts. Articles is a separate custom post type archive. Prior Gutenberg QA covered publishing, archive pagination, protected content, fallback images, and navigation. Current Blog pagination works with 12 posts, while the Articles archive is empty. |
| `/about/`, `/contact/`, and legal pages | Shared presentation and Contact form entry point. Disclaimer, Privacy Policy, and Terms & Conditions use shared templates and currently render demo copy. Approved legal copy and current Contact submission or delivery acceptance remain open. |

#### Public page design references

- Player Directory at `/players/`. [Figma Player Directory](https://www.figma.com/proto/mDxXPyMlwp24uqTeA6DUtk/Amelia?node-id=300-150)
- Coaches at `/coach-profiles/`. [Figma Coaches](https://www.figma.com/proto/mDxXPyMlwp24uqTeA6DUtk/Amelia?node-id=242-169)
- Tournament at `/tournaments/`. [Figma Tournament](https://www.figma.com/proto/mDxXPyMlwp24uqTeA6DUtk/Amelia?node-id=259-1816)
- Pricing at `/pricing/`. [Figma Pricing](https://www.figma.com/proto/mDxXPyMlwp24uqTeA6DUtk/Amelia?node-id=256-1391)

### 7. Recruiting

- Coach lists support Add to List, list notes, individual player notes, removal, CSV export, and owner-controlled read-only sharing. Share links expose public players and basic list information. Descriptions and per-player notes remain private.
- Coach views are counted as distinct viewers per month for the Player dashboard. Coach identity stays private.
- Coach and Parent/Guardian have separate shortlist access, with saving limited to eligible paid accounts. Recheck save and remove access, plan limits and ownership alongside the new role changes.

### 8. Admin panel

- Native Player, Team, Coach, and Tournament lists have contextual columns and public View links. Player moderation, Rankings and CSV import, membership management, message moderation, Analytics, settings, and dashboard widgets are implemented.
- The new **Players → Player Accounts** screen lists Player, Coach, and Parent/Guardian accounts with role filters, verification state, linked profile, and registration date. Pagination (50 per page) enables access to all matching accounts via WP_User_Query. Browser verification of the admin screen is pending.
- Team editors enforce an ordered roster, preserve history and the active season, synchronize the Player's current team, and enforce a 50-player limit. Earlier verification covered 75 fixture assertions, two independent-worker concurrency cases, separate save notices, a lock timeout, and successful retry. Initial browser smoke passed. The post-lock authenticated two-tab run remains pending.
- Dashboard and Analytics use seven calendar days in the site timezone, including today. Public view reporting filters to published, password-free Players. Earlier isolated checks covered boundary times, cache agreement, and restricted access. Three narrow-screen report tables have labelled, focusable scroll regions. Verify them in an authenticated mobile-width browser.
- Settings map Login, Register, Reset Password, Dashboard, and Pricing to published shortcode pages. Earlier fixture work covered save, clear, invalid mapping fallback, and pretty and plain permalink behavior.

### 9. Email

- Templates exist for welcome, verification, password reset, membership confirmation, payment receipt and failure, message notifications, and profile approval and rejection.
- **Players → Email Logs** supports search, Sent/Failed filtering, pagination, and failure details. Earlier mocks verified success, failure, and denial for non-admins. Sent reflects acceptance by WordPress for sending.
- Admin resend, From/SMTP setup as needed, and real delivery verification await the client's email setup.

### 10. SEO

- `includes/frontend/class-spp-frontend.php` emits public Player and Team social metadata and Person/SportsTeam JSON-LD, archive canonical and pagination links, and filters WordPress sitemaps for protected content. Earlier Player and Team checks covered pretty and plain permalinks.
- Sampled Player Directory routes already emit canonical tags. The remaining review covers approved indexing behavior for filtered and paginated routes, metadata and sitemap coverage across public sections, and protected content.

### 11. Frontend polish

- Shared Amelia header and footer, branded authentication, responsive public templates, carousels, WordPress-backed images/media, and AJAX states are implemented. Earlier carousel and Articles browser checks apply to those earlier builds.
- The pending visual pass covers latest Dashboard and account flows, public directories and new information pages, focus behavior, loading/error feedback, gallery and video, and narrow layouts.

### 12. Security and performance

- Earlier automated review covered selected REST/AJAX responses, authenticated admin action checks, native listings, HTML semantics, and Rankings upload limits of 2 MB and 5,000 rows. Current guest REST behavior and PHP/JavaScript syntax were rechecked.
- Validate the latest role capabilities, contact visibility, ownership, consent and revocation, authenticated actions and cache boundaries. Include anonymous, unverified, free, paid, and unrelated accounts in the role matrix.
- Existing performance work includes schema indexes, lazy-loaded directory images, view deduplication, and a short Analytics cache. The earlier wishlist for Rankings caching, membership caching, and production asset minification remains subject to measured release needs.

## Plugin layout

| Area | Current source |
|---|---|
| Bootstrap, lifecycle, content types, pages | `sports-player-platform.php`, `uninstall.php`, `modules/core/` |
| Core services and guardian relationships | `includes/database/`, `includes/auth/`, `includes/relationships/`, `includes/dashboard/`, `includes/functions.php` |
| Memberships, messaging, recruiting, email | `includes/membership/`, `includes/payment/`, `includes/messaging/`, `includes/recruiting/`, `includes/email/`, `ws-server/` |
| Admin screens and editors | `admin/`, `includes/settings/` |
| Public pages and assets | `public/`, `includes/frontend/`, `modules/homepage/`, `templates/`, `spp/`, `assets/` |

## Shortcodes in current use

| Area | Shortcodes |
|---|---|
| Authentication | `[spp_login_form]`, `[spp_register_form]`, `[spp_password_reset_form]` |
| Dashboard | `[spp_dashboard]`, `[spp_edit_profile]`, `[spp_my_membership]`, `[spp_shortlist]` |
| Messaging and recruiting | `[spp_messages]`, `[spp_message_form]`, `[spp_recruiting]`, `[spp_recruiting_lists]` |
| Public directories and content | `[spp_players]`, `[spp_rankings]`, `[spp_teams]`, `[spp_events]`, `[spp_articles]`, `[spp_contact_form]` |
| Pricing and membership | `[spp_pricing_table]`, `[spp_membership_status]` |

## Registered REST routes

All paths below are under `/wp-json/spp/v1`. Player detail and profile edits use the WordPress page and dashboard flows. Public Rankings uses its page and shortcode.

| Method | Path | Access |
|---|---|---|
| GET | `/players` | Public player summary |
| GET | `/rankings` | Public rankings with search, filter, and sort |
| GET | `/teams` | Signed in with `read` |
| POST, PUT, DELETE | `/teams` | Administrator |
| GET, POST | `/messages` | Eligible authenticated messaging account and REST nonce |
| GET | `/messages/{id}` | Eligible thread participant and REST nonce |
| POST | `/messages/{id}/read` | Eligible thread participant and REST nonce |
| GET, POST | `/messages/preferences` | Eligible authenticated messaging account and REST nonce |
| GET | `/notifications` | Eligible authenticated messaging account and REST nonce |
| POST | `/notifications/read` | Eligible authenticated messaging account and REST nonce |
| GET, POST | `/recruiting-lists` | Eligible paid Coach or administrator. WordPress REST authentication applies. |
| POST | `/recruiting-lists/{id}/players` | Eligible paid Coach or administrator who owns the list. WordPress REST authentication applies. |
| POST | `/stripe-webhook`, `/paypal-webhook` | Provider signature verification |

## Provisioned WordPress pages

| Slug | Content or handler |
|---|---|
| `/login/`, `/register/`, `/reset-password/` | Matching authentication shortcode |
| `/verify-email/` | Email verification handler |
| `/dashboard/`, `/dashboard/edit-profile/`, `/dashboard/membership/`, `/dashboard/messages/`, `/dashboard/shortlist/`, `/dashboard/recruiting/` | Matching dashboard shortcode |
| `/pricing/` | `[spp_pricing_table]` |
| `/rankings/` | `[spp_rankings]` |
| `/contact/` | `[spp_contact_form]` |
| `/about/` | About template |
| `/blog/`, `/disclaimer/`, `/privacy-policy/`, `/terms-conditions/` | Shared information-page template |

## Fixture follow-up · About SCF editability (2026-12-07)

Environment: isolated Amelia + SCF + SPP fixture at `http://127.0.0.1:49322` (`guardian_fixture_` prefix). Elementor and KPH were not touched.

### Fields added for `/about/`

Using Amelia's existing SCF local-field registration pattern, an About-specific field group was added to the About page editor:

- `amelia_about_hero` (eyebrow, heading, body, image, media card title/text, primary CTA link, secondary CTA link)
- `amelia_about_values` (eyebrow, heading, body, values cards repeater with number, title, description)
- `amelia_about_story` (eyebrow, heading, paragraphs repeater, highlights/checks repeater)
- `amelia_about_cta` (eyebrow, heading, CTA label, CTA URL)

### Browser results

1. **Open About before saving any fields**
   - Passed. `/about/` rendered the existing copy, hero media, values cards, story, and CTA defaults.
2. **Edit About heading, one values card, and CTA label in WP Admin**
   - Passed. In About edit screen, changed:
     - Hero heading → `Built for the next level (Fixture QA)`
     - Values card 1 heading → `Showcase talent (Edited)`
     - CTA label → `Join FAAST Today`
3. **Reload `/about/` and confirm saved edits on desktop + mobile**
   - Passed.
   - Desktop: edited hero heading, edited values card heading, and CTA label rendered.
   - Mobile (`390x844`): same edits rendered and links remained valid.
4. **Confirm Home still displays its own content**
   - Passed. `/` continued to render Home-specific SCF content (no About copy leakage).

### Notes on defaults and rendering behavior

- About template now uses safe field-level fallbacks so partial About saves keep existing default copy and link destinations.
- Shared Amelia header, footer, and global game CTA remain in place.

### Files changed

- `wp-content/themes/amelia-child/inc/scf-fields.php`
- `wp-content/plugins/sports-player-platform/templates/about/page-about.php`
- `wp-content/plugins/sports-player-platform/SPP_Professional_Plan.md`

### Checks run

- PHP syntax:
  - `php -l wp-content/themes/amelia-child/inc/scf-fields.php` ✅
  - `php -l wp-content/plugins/sports-player-platform/templates/about/page-about.php` ✅
- Browser QA:
  - About admin edit + frontend verification (desktop + mobile) ✅
  - Home content isolation check ✅

### Blocker

None in this scope.

## Fixture follow-up · Contact SCF editability and SCF-only form flow (2026-12-07)

Environment: isolated Amelia + SCF + SPP fixture at `http://127.0.0.1:49322` (`guardian_fixture_` prefix). Elementor, KPH, live SMTP, and legal pages stayed out of scope.

### Editable fields added for `/contact/`

Added a Contact-specific SCF group on the Contact page editor using Amelia's local SCF registration pattern:

- `amelia_contact_contact` with:
  - page eyebrow
  - page title
  - intro copy
  - support kicker
  - support heading
  - support intro
  - support topics repeater (number + text)
  - form eyebrow
  - form heading

Defaults preserve the current Contact copy when fields are unsaved. Contact details remain sourced from the shared Amelia footer contacts data.

### SCF-only `[spp_contact_form]` behavior

- Preserved existing Contact Form 7 behavior when CF7 output is actually available.
- Added SCF-only fallback for `[spp_contact_form]` to render Amelia's native contact form template + submit handler when CF7 is unavailable.
- Added source/anchor handling so redirects and status messaging return to the correct form instance.
- Ensured Contact page and footer form IDs do not conflict:
  - Contact page shortcode form ID: `spp-contact-form`
  - Footer form ID: `amelia-footer-contact-form`
  - Duplicate ID check on `/contact/` passed (no duplicate form IDs rendered).

### Browser QA results

1. **Default Contact page before saving fields**
   - Passed. Existing heading/intro/support copy rendered with defaults.
2. **Admin save: Contact heading + one topic edit**
   - Updated heading to `Get in touch with FAAST (Fixture QA)`.
   - Updated first topic to `Fixture topic: Player profile support`.
   - Saved in WP Admin and confirmed frontend reflects edits.
3. **Desktop + mobile render after save**
   - Passed on desktop and at `390x844` mobile viewport.
4. **One test enquiry submission (fixture-only capture)**
   - Submitted Contact form with fixture data.
   - Confirmation shown: `Your message was sent.`
   - Fixture mail capture verified message payload at:
     - `wp-content/uploads/spp-fixture-mail-capture.json`
     - includes expected recipient, subject, and submitted body text.

### Files changed

- `wp-content/themes/amelia-child/inc/scf-fields.php`
- `wp-content/themes/amelia-child/inc/contact.php`
- `wp-content/themes/amelia-child/template-parts/homepage/contact-form.php`
- `wp-content/themes/amelia-child/template-parts/homepage/footer.php`
- `wp-content/plugins/sports-player-platform/templates/contact/page-contact.php`
- `wp-content/plugins/sports-player-platform/includes/frontend/class-spp-frontend.php`
- `wp-content/plugins/sports-player-platform/SPP_Professional_Plan.md`

### Checks run

- PHP syntax:
  - `php -l` passed for all changed PHP files above.
- Browser:
  - `/contact/` default render, admin edits, desktop/mobile render, send confirmation, and fixture mail capture verification all passed.

### Blocker

None in this scope.

## Fixture follow-up · Legal pages SCF editability (2026-12-07)

Environment: isolated Amelia + SCF + SPP fixture at `http://127.0.0.1:49322` (`guardian_fixture_` prefix). Elementor and KPH stayed out of scope.

### Fields added (`/disclaimer/`, `/privacy-policy/`, `/terms-conditions/`)

Added page-specific SCF groups (Amelia local registration pattern) for each legal page, each storing:

- page title
- page intro
- ordered sections repeater:
  - section heading
  - rich-text body (WYSIWYG)

Field groups are page-scoped and saved separately per route, so each legal page keeps independent content.

### Template behavior update

Updated the legal-page branch in `templates/pages/page-info.php` to:

- read per-page legal SCF values when present
- render section headings with escaped text
- render section body as sanitized rich text (`wp_kses_post`)
- fall back to existing sample title/intro/sections and keep the existing **Demo content** notice when no SCF legal content is saved
- preserve Blog branch rendering and pagination behavior in the same template

### Browser QA (fixture)

1. **Defaults before edits**
   - Verified `/disclaimer/`, `/privacy-policy/`, and `/terms-conditions/` all rendered current sample defaults + Demo content notice before any legal SCF edits.
2. **Saved distinct test content via WP Admin**
   - Disclaimer: title `Disclaimer (Fixture QA)` + section `Fixture Disclaimer Section`
   - Privacy: title `Privacy Policy (Fixture QA)` + section `Fixture Privacy Section`
   - Terms: title `Terms & Conditions (Fixture QA)` + section `Fixture Terms Section`
3. **Verified route separation + Blog**
   - Each legal route displayed its own saved title/section content only.
   - `/blog/` still loaded normally with article listing and no legal-content regression.
4. **Restored fixture values**
   - Restored original legal-page SCF values from a pre-test fixture snapshot.
   - Rechecked all three legal routes returned to their original sample defaults.

### Files changed

- `wp-content/themes/amelia-child/inc/scf-fields.php`
- `wp-content/plugins/sports-player-platform/templates/pages/page-info.php`
- `wp-content/plugins/sports-player-platform/SPP_Professional_Plan.md`

### Checks run

- PHP syntax:
  - `php -l wp-content/themes/amelia-child/inc/scf-fields.php` ✅
  - `php -l wp-content/plugins/sports-player-platform/templates/pages/page-info.php` ✅
- Browser:
  - default legal-page render, per-page admin edits, per-route verification, Blog verification, and post-test restore verification ✅

### Blocker

None in this scope. Approved legal copy and publication remain pending.

## Fixture follow-up · Blog SCF hero + publishing workflow QA (2026-12-07)

Environment: isolated Amelia + SCF + SPP fixture at `http://127.0.0.1:49322` (`guardian_fixture_` prefix). Elementor, KPH, and final legal copy remained out of scope.

### Blog SCF fields added

Added a Blog-page SCF group with Amelia page-specific registration pattern:

- `amelia_blog_blog`
  - eyebrow
  - heading/title
  - intro

Template behavior:

- Blog branch in `templates/pages/page-info.php` now reads those three fields only for `/blog/`.
- Unsaved values fall back to existing defaults.
- Blog card design, recent-post ordering, query, and pagination remain unchanged.
- Legal-page branch in the same template was not altered in this pass.

### Browser QA results

1. **Blog default + temporary SCF edit**
   - Verified default `/blog/` copy before edits.
   - Saved temporary Blog SCF values in WP Admin (eyebrow, heading, intro).
   - Confirmed updated Blog hero copy rendered on `/blog/`.
2. **Disposable WordPress Post workflow**
   - Published disposable WordPress Posts and verified they appeared on `/blog/` in date-desc order.
   - Opened a disposable post from its Blog card successfully.
   - Verified Blog pagination still worked (`/blog/?paged=2` rendered page 2 and nav links).
   - Verified disposable draft and password-protected posts did not appear in the public Blog listing.
3. **Disposable SPP Article workflow**
   - Published a disposable `spp_article` and verified it appeared on `/articles/`.
   - Verified it appeared in homepage **Latest Articles** section while the section was enabled for the fixture check.
4. **Fixture restore/cleanup**
   - Restored original Blog SCF hero values.
   - Restored homepage Programs-section enabled state used for the article visibility check.
   - Deleted all disposable WordPress Posts and disposable SPP Article records created for this pass.
   - Rechecked `/blog/`, `/articles/`, and homepage returned to expected baseline fixture state.

### Admin screens feeding each surface

- `/blog/` surface: WordPress Posts (`/wp-admin/edit.php?post_type=post`).
- `/articles/` archive and homepage Latest Articles cards: SPP Articles CPT (`/wp-admin/edit.php?post_type=spp_article`).

### Files changed

- `wp-content/themes/amelia-child/inc/scf-fields.php`
- `wp-content/plugins/sports-player-platform/templates/pages/page-info.php`
- `wp-content/plugins/sports-player-platform/SPP_Professional_Plan.md`

### Checks run

- PHP syntax:
  - `php -l wp-content/themes/amelia-child/inc/scf-fields.php` ✅
  - `php -l wp-content/plugins/sports-player-platform/templates/pages/page-info.php` ✅
- Browser:
  - Blog default/edit render, post-card open, pagination, draft/password exclusion, Articles archive visibility, homepage Latest Articles visibility, and full restore verification ✅

### Remaining decisions

- Final editorial values for Blog eyebrow/heading/intro.
- Publishing policy for homepage Latest Articles section visibility in production content states.

## Fixture follow-up · Player Directory SCF hero (2026-12-07)

Environment: isolated Amelia + SCF + SPP fixture at `http://127.0.0.1:49322` (`guardian_fixture_` prefix). Elementor and KPH stayed out of scope.

### Fields added under Amelia Settings

Added an `Amelia · Player Directory Hero` settings group:

- eyebrow
- heading
- intro
- background image

`/players/` uses the current eyebrow, heading, intro, and built-in theme image when these settings are unsaved. Filters, reset behavior, AJAX result rendering, pagination, and player-detail links were not changed.

### Browser QA results

1. **Defaults**
   - Verified `/players/` initially rendered the existing `Player Directory` hero and built-in basketball background.
2. **Saved heading + image**
   - Saved `Player Directory Fixture Hero` and a disposable Media Library image through Amelia Settings.
   - Desktop: saved heading and uploaded background image rendered.
   - Mobile (`390x844`): same heading and background image rendered without replacing the Directory layout.
3. **Directory behavior**
   - Sport filter selected a fixture-only sport and reduced results from 13 to 9.
   - Reset Filters restored all 13 fixture results.
   - Pagination rendered and page 2 loaded the thirteenth player with the correct row number.
   - Player card/detail links remained unchanged and available.
4. **Restore and cleanup**
   - Restored the pre-test Amelia Settings values.
   - Deleted disposable player records and the temporary attachment.
   - Cleared Directory filter transients and verified `/players/` returned to the original 4-player fixture result set and default hero.

### Files changed

- `wp-content/themes/amelia-child/inc/scf-fields.php`
- `wp-content/themes/amelia-child/inc/render-helpers.php`
- `wp-content/plugins/sports-player-platform/templates/player/archive-player.php`
- `wp-content/plugins/sports-player-platform/SPP_Professional_Plan.md`

### Checks run

- PHP syntax:
  - `php -l wp-content/themes/amelia-child/inc/scf-fields.php` ✅
  - `php -l wp-content/themes/amelia-child/inc/render-helpers.php` ✅
  - `php -l wp-content/plugins/sports-player-platform/templates/player/archive-player.php` ✅
- Browser:
  - Amelia Settings save, default/saved hero, desktop/mobile rendering, filter, reset, pagination, and restore verification ✅

### Blocker

None in this scope.
