# Authenticated admin redesign — WhatsApp-first workspace

## Scope

Only the authenticated shared admin shell, dashboard, representative campaign list, and shared presentation layer change. Public site, sign-in controllers, existing routes, WhatsApp provider calls, payment handling, authentication/CSRF, and module business rules are not changed. Bootstrap/Aquiry remains the foundation. Inbox, Flow Studio, existing campaign form and all commerce/voice/settings modules retain their existing controllers and templates; the new shell and shared styles apply consistently around them.

## Navigation and roles

- Quick top links: Overview, Inbox, Campaigns, Flows. Product search remains available on wide screens.
- Sidebar: Overview and Inbox, Marketing (broadcast/Flow campaigns, sources, leads, journey, tasks, ROI), Automation (Flow Studio/responses, templates, AI sales, voice and call centre), Commerce, Reports, Settings, Platform where authorized.
- Business and platform dashboard use the current authenticated vendor context. Platform is available only to existing authorized admin/superadmin context without a scoped vendor. Impersonation retains existing Meta access but hides platform vendor/billing/settings links. Vendor login keeps password and shop controls. Marketing Hub navigation follows its existing role gate; legacy controller permissions still apply to every route.
- Existing active route aliases, query-selected Hub tabs, nested campaign/template/Flow paths and direct underscore-style controller URLs map to a unique current navigation item. Desktop collapsible sidebar keeps the choice locally; mobile uses a dismissible drawer, focus restoration, escape and keyboard focus handling. Existing table wrappers are keyboard scrollable.

## Dashboard semantics

Platform prioritizes actual non-deleted vendor records, pending requests, saved active WhatsApp account records, final vendor-day bill records and logged usage. Business prioritizes WhatsApp account status records, unread and logged sent/inbound messages, broadcast and Flow campaign counts, completed Flow responses, current lead and internal task counters. Commerce is secondary.

All new metrics use read-only database queries with tenant-bound where conditions. A missing table, scope column or query yields unavailable, never a fallback to globally aggregated tenant data. Zero means a successful aggregate with no matching rows. The account status is a **saved record**, not a live provider reachability assertion. Existing unscoped legacy sidebar counters are no longer shown in the business UI. Platform aggregation requires explicit platform authorization. A no-scope staff session does not read platform dashboard stats. Legacy commerce model and controllers remain unchanged. Refund charts are hidden where the existing schema/tenant scope cannot support them.

Marketing Hub flags are not changed. When disabled or absent, lead metrics remain unavailable, and the old Hub page retains its activation explanation. No schema migration, job/worker setup, provider call or customer message is introduced in this release.

## Regression and release checklist

1. Review the separate feature branch, no public-site diff. Run PHP lint on the modified files and JS syntax check.
2. `php tests/admin_navigation_smoke.php` verifies role links, route coverage and current state.
3. Run `MARKETING_MYSQL_DISPOSABLE=1 MARKETING_TEST_PORT=43331 php tests/admin_workspace_metrics_mysql_smoke.php` against a dedicated local disposable loopback MySQL/MariaDB with mysqli. It creates and drops its own random test schema; never use production credentials or server. It records read-only metric queries and checks scope separation, missing tables/columns, unknown versus real zero, Hub flags, and platform role behavior.
4. Use a local Chromium installation and Playwright dev dependency. Run `TAP_PHP=/path/to/php TAP_CHROME=/path/to/chromium TAP_SCREEN_DIR=/path/to/synthetic-screens node tests/admin_browser_smoke.cjs` from repository checkout. This renders the actual PHP admin views through a totally synthetic fixture (CLI-only fixture file, local HTTP server, requests outside the local fixture blocked, mutation endpoints rejected). It does not authenticate against production or test a live provider. Check desktop and mobile navigation, active state, dashboard, contrast, campaign form and CSRF token injection, scrolling table, inbox and Flow editor layout. Screenshots contain demonstrative fixture values only, never customer data.
5. Prior to production activation of separately developed Marketing Hub features, follow their own migration/flag/webhook review instructions. This redesign neither installs the Hub migration nor turns on any Hub flags.
6. Following deployment, read-only review of the real signed-in admin is recommended: platform/owner scopes, normal and flow campaigns, inbox, Flow editor, orders, products, reports, settings. Do not submit live customer messages or modify records as a layout test.
