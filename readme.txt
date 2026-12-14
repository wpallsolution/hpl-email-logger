=== HPL Email Logger ===
Contributors: hplugin
Donate link: https://profiles.wordpress.org/hplugin/
Tags: email log, email logging, wp mail, cc bcc, email tracking
Requires at least: 5.9
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Log and monitor email activity with CC, BCC, Sender IP, Reply-To, attachments, import & export, search, filters, analytics, and email previews.

== Description ==

**HPL Email Logger** is a lightweight, secure email monitoring and diagnostic logger engineered for WordPress administrators, store managers, and developers. It intercepts and records outgoing email activity passing through the standard WordPress `wp_mail()` pipeline.

Whether you are debugging contact form submissions, auditing WooCommerce order confirmations, or investigating notification delivery problems, HPL Email Logger gives you clear visibility into every email attempt.

### Universal Compatibility
HPL Email Logger observes email activity triggered across your entire WordPress environment:
* **WordPress Core:** User registration notifications, password reset requests, comment notifications, core update alerts.
* **WooCommerce:** New order notifications, customer invoices, shipping confirmations, inventory alerts.
* **Form Plugins:** Contact Form 7, WPForms, Fluent Forms, Forminator, Gravity Forms, Ninja Forms, Elementor Forms.
* **Membership & LMS Plugins:** MemberPress, Paid Memberships Pro, LearnDash, Tutor LMS.
* **Any Plugin or Theme:** Any component using standard WordPress `wp_mail()` function.

### Key Features
* **Reliable Email Logging:** Intercepts `wp_mail` with zero duplicate entries, capturing timestamp, recipient (To), sender (From), subject, body, content type, CC, BCC, Reply-To, attachment metadata, triggering IP, status, and diagnostic transport error details.
* **Accurate Status Breakdown:** Clearly categorizes email events as **Accepted**, **Failed**, **Pending**, or **Unknown**. Note: "Accepted" confirms the mail transport or local SMTP server accepted the email without transport exceptions; it does not guarantee recipient inbox delivery.
* **Interactive List Table:** Filter records by preset date ranges (Today, Yesterday, Last 7 Days, Last 30 Days, This Month, Last Month) or custom date ranges, search by recipient or subject, and sort by date or status.
* **Email Analytics & Metrics:** Visual dashboard with timeline charts, status ratios, top triggering IP addresses with spam/bot frequency analysis, and common transport failure causes.
* **Safe HTML & Plain-Text Preview:** Inspect rendered email messages inside a secure, sandboxed iframe with strict Content Security Policy (CSP) blocking scripts and external resources to protect your administration dashboard.
* **Full Headers & Raw Body Inspection:** View raw email source code with one-click clipboard copying.
* **Streaming CSV Export:** Export selected or filtered email logs directly to UTF-8 CSV with built-in protection that neutralizes spreadsheet formula injection.
* **CSV Import Utility:** Import historical email records from local CSV files or your WordPress Media Library with duplicate record detection.
* **Configurable Data Retention:** Automatically purge logs older than a custom interval (days, hours, minutes, seconds, months, or years) via WP-Cron, with manual on-demand execution.
* **Diagnostic Test Email:** Send a diagnostic test email directly through `wp_mail()` to verify transport health and view the correlated log entry immediately.
* **Granular Role-Based Access:** Grant view permissions to custom or built-in user roles (e.g. Editor or Shop Manager) while maintaining strict administrator control over settings and operational actions.
* **Privacy & Core Compliance:** Integrates with WordPress Core Privacy Tools (Export Personal Data and Erase Personal Data) and provides an optional complete data cleanup toggle upon plugin uninstallation.
* **Dashboard Summary Widget:** Optional lightweight summary widget showing daily email activity counts on your main WordPress dashboard.

### Privacy
HPL Email Logger stores email data in your own WordPress database and sends nothing to external servers. Each log entry can contain the recipient, sender, subject, message body, headers, attachment metadata (name, size, type) and the IP address of the request that triggered the email. Message bodies can include sensitive content such as password-reset links, so you can turn off body logging, enable automatic deletion, or delete the data on uninstall in the plugin settings. Entries are included in the WordPress personal data export and erase tools.

### Third-party libraries
* **Chart.js 4.6.2** (MIT License), used for the analytics charts. Bundled unmodified as `admin/js/chart.min.js`. Source: https://github.com/chartjs/Chart.js/tree/v4.6.2 (unminified build: https://cdn.jsdelivr.net/npm/chart.js@4.6.2/dist/chart.umd.js).

== Installation ==

1. Upload the `hpl-email-logger` folder to your `/wp-content/plugins/` directory, or install directly through the WordPress Plugins menu.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Navigate to **HPL Email Logger** in your admin menu to view email activity.
4. Send a test email from the **Test Email** tab to verify your mail pipeline.

== Frequently Asked Questions ==

= Does "Accepted" mean the email reached the recipient's inbox? =
No. In WordPress, "Accepted" means `wp_mail()` successfully handed off the email to your local server mail agent or configured SMTP provider without throwing a transport exception. Receiving mail services (such as Gmail, Microsoft 365, or Yahoo) independently evaluate messages based on SPF, DKIM, DMARC, IP reputation, and content filters before placing them in the inbox or spam folder.

= Does this plugin route emails through third-party servers? =
No. HPL Email Logger does not alter your email routes, does not route emails through external relays, and does not require third-party accounts or API keys. It simply observes your WordPress mail activity.

= Does the plugin store actual file attachments? =
To conserve server storage space and protect privacy, HPL Email Logger records attachment metadata (filename, file size, and MIME type). If the source attachment file exists on the server, authorized administrators can download it through an authenticated, nonce-verified download link with path traversal protection.

= Can non-administrators change plugin settings? =
No. Plugin settings can only be modified by site administrators. Other user roles granted access can only view logs in read-only mode, or perform basic log operations if explicitly authorized by an administrator.

== Changelog ==

= 1.0.5 =
* Security: attachments can be downloaded only from the file path recorded when the email was sent, never by file name alone.
* Security: only administrators are treated as administrators; a role with manage_options alone no longer gets settings access.

= 1.0.4 =
* Changed: links in an email preview open in a new tab instead of inside the preview frame.

= 1.0.3 =
* Updated: Chart.js 4.6.2.
* Fixed: the cleanup event is scheduled on init, which avoids early translation notices from other plugins.
* Fixed: email previews no longer load remote images or other remote resources.

= 1.0.2 =
* Changed: the plugin is now called HPL Email Logger (a distinctive name, as requested by the WordPress.org plugin team); the folder and text domain are now hpl-email-logger.
* Changed: removed links to an external website from the admin screen and the test email.

= 1.0.2 =
* Security: a file path in an imported CSV is no longer accepted as an attachment; attachment downloads compare folders with a trailing separator and require a file name; the test-email result and attachment list no longer insert unescaped text into the page.
* Fixed: the "Email Activity Over Time" chart on the Analytics tab was empty (the date format of the chart query is now escaped correctly).
* Changed: Chart.js 2.9.4 is bundled and documented; leftover old plugin names were removed from the interface; PHP requirement stated as 8.0 everywhere.

= 1.0.0 =
* Initial release of HPL Email Logger.
* Real-time wp_mail activity monitoring with status classification (Accepted, Failed, Pending, Unknown).
* Interactive log viewer with responsive tables, column toggling, and date range filters.
* Analytics dashboard with status charts, timeline metrics, and top IP analysis.
* Sandboxed iframe email previews with Content Security Policy and raw body code viewer.
* Streaming CSV export with spreadsheet formula injection protection.
* CSV import utility with duplicate detection and progress feedback.
* Automated data retention cleanup with configurable time intervals via WP-Cron.
* Role capability management with read-only restriction for non-administrators.
* WordPress Core Privacy tools integration (Export & Erase personal data).
* CC, BCC, Reply-To, Sender IP, and attachment metadata logging.
