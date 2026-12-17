# ltd.morched.tn: Bagisto edition

This zip goes **on top of a fresh Bagisto download**. It adds files and replaces only 2 Bagisto files:
`composer.json` (one autoload line) and `bootstrap/providers.php` (one provider). Everything else is new.
Bagisto's `LICENSE` file stays as it is (MIT: keep it).

## Install

1. Download Bagisto: `git clone https://github.com/bagisto/bagisto.git ltd-shop && cd ltd-shop`
2. Unzip this file into that folder and choose **Replace all**.
3. Push it to a private GitHub repo, with a `main` branch (prod) and a `test` branch (test).
4. In GitHub > Settings > Secrets > Actions, add `DOCKERHUB_USERNAME` and `DOCKERHUB_TOKEN`.
   Every push now builds `YOUR_USER/ltd-shop:latest` (main) or `:test` (test).
5. In Coolify, create **legal.morched.tn** as a Docker Compose resource from
   `docker/morched/docker-compose.central.yml`, and fill in the variables from `.env.morched.example`.
6. Point `*.ltd.morched.tn` (wildcard) and `legal.morched.tn` to the Coolify server, with a wildcard SSL certificate in Coolify.

7. Shops connect to the MySQL of legal.morched.tn: set `MORCHED_TENANT_DB_HOST_FOR_SHOPS` to the server's private IP and allow port 3306 **only** from the server/Docker networks in your firewall.

After that, everything runs by itself: Clone Me form > database > AI workspace > Coolify app > live shop.

## What you type by hand (only once)

| What | Where |
|---|---|
| Docker Hub token | GitHub secrets |
| Flouci public + private key | Coolify env of legal.morched.tn |
| Coolify API token + project/server UUID | Coolify env of legal.morched.tn |
| AnythingLLM URL + API key | Coolify env of legal.morched.tn |
| MySQL root password, SMTP login | Coolify env of legal.morched.tn |
| Logo URL | `MORCHED_LOGO_URL` |

## What is in it

| Feature | Where |
|---|---|
| Branding: Bagisto/Webkul text replaced in 23 languages, Morched logo downloaded and applied | `lang/vendor/*`, `morched:setup` |
| Yellow **Clone Me** banner on every storefront | `views/tenant/clone-banner` |
| Clone Me form: CIN (encrypted), 18+ check, subdomain check, terms + responsibility | `/clone` on legal.morched.tn |
| Automatic creation: MySQL database, AnythingLLM workspace + widget, Coolify app + storage | `Jobs/ProvisionTenant` |
| License: user picks 1–365 days, price = days × 1012 / 365 DT, paid with Flouci, verified on the server | `/license/{shop}` |
| Server-side paywall: "Coming soon" before the first payment, "Paused" after expiry, admin stays open | `Middleware/LicenseGate` |
| Reminders 7/3/1 days before expiry, deletion warnings, auto-delete after 60 days unpaid, CIN retention | `morched:license-reminders`, `morched:cleanup` (daily) |
| AI widget: setup assistant in the admin (opens full size until "I finished my setup"), shop assistant for visitors | `views/tenant/ai-widget` |
| Catalog sync: every product save is sent to the shop's AI workspace (through legal.morched.tn, shops never hold the AnythingLLM key) | `Listeners/ProductAiSync` |
| PDF manual with green QR banner + printable QR poster | admin top bar, end of Clone Me |
| Simpler admin: advanced menus hidden (`MORCHED_ADVANCED_ADMIN=true` shows them) | `config/morched.php` |
| Home page banners: Bagisto 2.5's built-in **Appearance** editor (drag to reorder, upload images, live preview, publish) | Admin > Appearance |

## Commands

```bash
php artisan morched:setup                # runs at every container start (install on first run)
php artisan morched:license-reminders    # daily, central
php artisan morched:cleanup --dry-run    # daily, central (remove --dry-run to act)
php artisan morched:sync-catalog         # shop: resend all products to the assistant
php artisan morched:redeploy-shops       # central: redeploy every shop on the newest image
```

## Before going live

- Have a Tunisian lawyer review `/terms` (it's marked DRAFT).
- Test the whole flow on the `test` branch with Flouci's test keys first.
