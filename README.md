# Nimbo Agency website

WordPress code for nimboagency.com, built from the Figma file "final-draft" (frame "Desktop - 9").

Only code lives here. Pages, services, leads and images live in the WordPress database and are edited in the dashboard.

## What's in this repo

| Folder | What it does |
| --- | --- |
| `wp-content/themes/nimbo` | The look. `theme.json` holds the Figma colours (navy `#00203f`, cyan `#00e8e8`, mist `#f1f1f1`), fonts (IBM Plex Sans JP, Comfortaa, Open Sans, self-hosted) and spacing. `patterns/` has one file per Figma section. |
| `wp-content/plugins/nimbo-core` | The backend: Services (shown as cards, no prices), Projects, the enquiry form, the Leads inbox, Settings → Nimbo, structured data for Google and AI, and robots.txt rules. |
| `wp-content/plugins/nimbo-core/cli/seed.php` | One-time setup for a fresh install: activates the theme and plugin, uploads the logo, creates the 6 services, Home, About and FAQ pages. Safe to re-run. |
| `.github/workflows` | `ci.yml` checks the code on every push. `deploy.yml` sends the theme and plugin (via the cPanel API) to staging, then to live after approval. `create-staging.yml` installs WordPress on staging once. |

## How changes flow

1. **Content** (text, photos, new pages, projects): edit in the WordPress dashboard. No code, no deploy.
2. **Design** (a new kind of section, colours, fonts): update Figma, then change the theme here, push to `main`.
3. Checks run, the code goes to **staging**, and you click **Approve** in GitHub Actions to send it **live**.

## Editing the site

- **Homepage:** Pages → Home. Each section (hero, project tiles, about, services, contact) is a block group you can edit or reorder.
- **Services:** Services in the menu. The sentence on the homepage card is the *Excerpt*; the big "Start here" card, small label, bullet points and icon are in the *Homepage card* box. Choose *Not a card* for extras like domains and care plans. Order with *Page Attributes → Order*.
- **Projects:** Projects → Add project, with a featured image. The tile row on the homepage appears once there's at least one project.
- **Leads:** every form enquiry lands in Leads (with a count of new ones) and is emailed to you. Set a status as you follow up.
- **Settings → Nimbo:** business email, phone, WhatsApp, where leads are emailed, and social/Google profile links. Footer, form and structured data update automatically.
- **New sections:** in any page, click + → Patterns → Nimbo sections.

## Setting up hosting (once)

Afrihost blocks SSH and FTP logins from GitHub's servers, so deploys upload through cPanel's own HTTPS API (port 2083) with an API token.

1. Hosting: Afrihost Silver Linux (cPanel user `nimboar4i8i3`). Live WordPress is in `public_html`; staging is the `staging.nimboagency.com` subdomain. The plan has one database, so staging shares it using its own `stg_` tables.
2. In cPanel → *Manage API Tokens*, create a token named `github` with no expiry.
3. In GitHub, *Settings → Secrets and variables → Actions*, add repository secrets `SSH_HOST` (`ibis.aserv.co.za`, the server shown in the cPanel address bar) and `CPANEL_TOKEN` (the token) or, if API tokens are hidden on the plan, `CPANEL_PASSWORD` (the cPanel login password). *Actions → Test cPanel connection* checks it.
4. In *Settings → Environments*: `staging` with `WP_PATH` = `/home/nimboar4i8i3/staging.nimboagency.com`, and `production` with `WP_PATH` = `/home/nimboar4i8i3/public_html` and you as required reviewer.
5. Run *Actions → Create staging site* once, then open https://staging.nimboagency.com and finish the WordPress install screen.
6. Push to `main` (or re-run *Deploy*). Staging updates; approve to update live.
7. On each site, in *Settings → Nimbo*, click **Set up starting content** once.
8. Install an SMTP plugin (for example WP Mail SMTP with your business mailbox) so lead emails don't land in spam.
9. Submit `https://nimboagency.com/wp-sitemap.xml` to Google Search Console and Bing Webmaster Tools.

## Running it locally

```bash
# needs PHP 8.1+ with pdo_sqlite, and WP-CLI
wp core download --path=wp-local
# add the SQLite Database Integration plugin as db.php, or point wp-config at MySQL
ln -s "$PWD/wp-content/themes/nimbo" wp-local/wp-content/themes/nimbo
ln -s "$PWD/wp-content/plugins/nimbo-core" wp-local/wp-content/plugins/nimbo-core
wp core install --path=wp-local --url=http://localhost:8080 --title="Nimbo Agency" --admin_user=admin --admin_email=you@example.com
wp eval-file wp-content/plugins/nimbo-core/cli/seed.php --path=wp-local
php -S localhost:8080 -t wp-local
```
