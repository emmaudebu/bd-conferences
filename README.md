# BusinessDay Conferences

Custom WordPress code for conferences.businessday.ng. This repository is the site's `wp-content` folder, tracking only:

- `themes/bdconf` – the BD Conferences theme (home page, events listing, single event, organiser dashboard page).
- `plugins/bd-events` – the BD Events plugin: events, Fluent Forms registration, automatic closing, organisers, registrant export and FluentCRM email blasts.

WordPress core, uploads and third-party plugins are not tracked.

## Required plugins

- Fluent Forms
- FluentCRM
- WP Mail SMTP

## Setup

1. Copy `themes/bdconf` and `plugins/bd-events` into the site's `wp-content`.
2. Activate Fluent Forms, FluentCRM, WP Mail SMTP and BD Events, then the BD Conferences theme.
3. Set **Settings → General → Timezone** to Lagos so events close at the right time.
4. Optional: **Events → Import old events** copies events from the old Evacon theme.
5. Create organisers under **Users → Add New** with the **Event Organiser** role and assign them on each event.
