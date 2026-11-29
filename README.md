# Nimbo Agency website

WordPress code for nimboagency.com, built from the Figma file "final-draft" (frame "Desktop - 9").

Only code lives here. Pages, services, leads and images live in the WordPress database and are edited in the dashboard.

## What's in this repo

| Folder | What it does |
| --- | --- |
| `wp-content/themes/nimbo` | The look. `theme.json` holds the Figma colours (navy `#00203f`, cyan `#00e8e8`, mist `#f1f1f1`), fonts (IBM Plex Sans JP, Comfortaa, Open Sans, self-hosted) and spacing. `patterns/` has one file per Figma section. |
| `wp-content/plugins/nimbo-core` | The backend: Services (with "From" prices), Projects, the enquiry form, the Leads inbox, Settings → Nimbo, structured data for Google and AI, and robots.txt rules. |
| `wp-content/plugins/nimbo-core/cli/seed.php` | One-time setup for a fresh install: activates the theme and plugin, uploads the logo, creates the 6 services, Home, About and FAQ pages. Safe to re-run. |
| `.github/workflows` | `ci.yml` checks the code on every push. `deploy.yml` sends the theme and plugin to staging, then to live after approval. |

## How changes flow

1. **Content** (text, prices, photos, new pages, projects): edit in the WordPress dashboard. No code, no deploy.
2. **Design** (a new kind of section, colours, fonts): update Figma, then change the theme here, push to `main`.
3. Checks run, the code goes to **staging**, and you click **Approve** in GitHub Actions to send it **live**.

## Editing the site

- **Homepage:** Pages → Home. Each section (hero, project tiles, about, services, contact) is a block group you can edit or reorder.
- **Services:** Services in the menu. The short line on the homepage is the *Excerpt*; the price and icon are in the *Price and icon* box. Order with *Page Attributes → Order*.
- **Projects:** Projects → Add project, with a featured image. The tile row on the homepage appears once there's at least one project.
- **Leads:** every form enquiry lands in Leads (with a count of new ones) and is emailed to you. Set a status as you follow up.
- **Settings → Nimbo:** business email, phone, WhatsApp, where leads are emailed, and social/Google profile links. Footer, form and structured data update automatically.
- **New sections:** in any page, click + → Patterns → Nimbo sections.

## Setting up hosting (once)

1. Buy a WordPress hosting plan with SSH access (Afrihost or Xneelo), renew the domain and point it at the hosting.
2. Install WordPress twice: the live site at the domain and staging at e.g. `staging.nimboagency.com`. On staging, tick *Settings → Reading → Discourage search engines*.
3. In GitHub, *Settings → Environments*: create `staging` and `production`. Add secrets `SSH_HOST`, `SSH_USER`, `SSH_KEY`, `SSH_PORT` and variable `WP_PATH` to each. Add yourself as a required reviewer on `production`.
4. Push to `main` and approve, then on each site run `wp eval-file wp-content/plugins/nimbo-core/cli/seed.php` once to create the starting content.
5. Install an SMTP plugin (for example WP Mail SMTP with your business mailbox) so lead emails don't land in spam.
6. Submit `https://nimboagency.com/wp-sitemap.xml` to Google Search Console and Bing Webmaster Tools.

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
