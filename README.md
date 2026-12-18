# DealHarbor — Business Marketplace on WordPress

A WordPress website where people can **buy, sell and invest in businesses**. It is set up for India by default: prices in ₹ shown as lakh and crore, Indian cities and sectors. Both can be changed in settings.

It has two parts:

| Folder | What it is |
| --- | --- |
| `wp-content/plugins/bizmarket-core/` | **BizMarket Core plugin.** All marketplace features: listings, buyer requests, search filters, forms, dashboard and emails. It works with any theme. |
| `wp-content/themes/dealharbor/` | **DealHarbor theme.** The design: homepage, search results, listing pages and the member area. It is responsive and accessible. |

## Features

**For buyers and investors**
- Search businesses by keyword, industry, city, **deal type**, price range, minimum net profit and availability. Results can be sorted by price, profit, turnover or date.
- **Deal types:** full acquisition, majority stake, minority stake / investment, franchise resale, and asset sale, with "% stake offered".
- Every listing shows the asking price, turnover, net profit, EBITDA, inventory, plant & equipment, and the **price-to-profit multiple**.
- Send an **expression of interest** under NDA. It goes straight to the seller by email and appears in their dashboard.
- **Save** businesses to a shortlist.
- **Post an acquisition request** with a budget, industry, city and buyer type (individual, strategic acquirer, HNI / family office, PE / VC). Sellers can then contact them.

**For sellers**
- A 4-step **"Sell Your Business"** form covering basics, deal type, financials, details and a cover photo. Listings can stay confidential.
- **Browse active buyers** and pitch your business to the ones that match.
- A **dashboard** to see your listings, edit them, mark them "Under offer" or "Sold", and read messages.
- A free **valuation estimator** on the homepage.

**For the site owner (admin)**
- New listings and buyer requests wait for **your approval** before going live. You get an email when one arrives.
- Mark listings as **Featured** (shown on the homepage) or **Verified** (shows a ✓ badge once you have checked the seller).
- All buyer messages and advisor requests are kept under **Listings → Inquiries**.
- A **"Talk to an Advisor"** lead form for people who want help.
- **Settings** under Listings → Settings: currency symbol, Indian or international number format, notification email, approval on/off, and listings per page.
- Anti-spam protection on forms: a hidden trap field, plus a limit of one message per minute per person.
- Listing data is also available through the WordPress REST API.

## Pages created automatically

Activating the plugin creates these pages:

| Page | URL | Shortcode |
| --- | --- | --- |
| Businesses for sale | `/businesses/` | (archive) |
| Buyers & investors | `/buyers/` | (archive) |
| Sell Your Business | `/sell-your-business/` | `[bizmarket_submit_listing]` |
| Post an Acquisition Request | `/post-an-acquisition-request/` | `[bizmarket_submit_buyer]` |
| My Dashboard | `/my-dashboard/` | `[bizmarket_dashboard]` |
| Talk to an Advisor | `/talk-to-an-advisor/` | `[bizmarket_advisor_form]` |

Industry and city pages are also created automatically, e.g. `/industry/manufacturing/` and `/location/pune/`.

## Option A: run it on your computer with Docker

You need [Docker Desktop](https://www.docker.com/products/docker-desktop/).

```bash
docker compose up -d                          # start WordPress + database
docker compose run --rm cli setup             # install, activate, add demo content
```

Open http://localhost:8080. The admin panel is at http://localhost:8080/wp-admin (user `admin`, password `admin`).

## Option B: install on your hosting (Hostinger, GoDaddy, Bluehost, etc.)

1. Build the upload files: `sh bin/build-zips.sh`. This creates `dist/dealharbor.zip` and `dist/bizmarket-core.zip`.
   (Or zip the two folders yourself.)
2. In WordPress admin, go to **Plugins → Add New → Upload Plugin**, upload `bizmarket-core.zip` and **Activate** it.
3. Go to **Appearance → Themes → Add New → Upload Theme**, upload `dealharbor.zip` and **Activate** it.
4. Go to **Settings → Permalinks**, choose **Post name** and click **Save**.
5. Go to **Settings → General** and set your site title and tagline.
6. Go to **Listings → Settings** and check the currency, number format and notification email.
7. (Optional) Load demo content with WP-CLI: `wp bizmarket seed`. Delete it before launch.

**Email:** make sure your site can send email so inquiries reach sellers. Most hosts need an SMTP plugin such as *WP Mail SMTP*.

## Daily admin work

- **Approve listings:** Listings → All Listings → filter by *Pending*. Open one, check it, then click **Publish**.
- **Feature or verify a listing:** open it and tick *Featured listing* or *Verified by our team* in the "Promotion & verification" box.
- **Read inquiries and advisor requests:** Listings → Inquiries.
- **Add or rename industries and cities:** Listings → Industries / Locations.
- **Menus:** Appearance → Menus, then assign to "Primary menu". Until you do, a sensible default menu is shown.
- **Logo:** Appearance → Customize → Site Identity.

## Customising

- **Colours and fonts:** the tokens at the top of `wp-content/themes/dealharbor/style.css` (`--primary`, `--accent`, `--ink`, …).
- **Listing fields:** `bm_fields()` in `wp-content/plugins/bizmarket-core/includes/fields.php`. Fields added there appear automatically in the admin, the seller form and the REST API.
- **Deal types and buyer types:** `bm_deal_types()` / `bm_buyer_types()` in `includes/helpers.php`.

## Project structure

```
wp-content/
├── plugins/bizmarket-core/
│   ├── bizmarket-core.php        # bootstrap, activation (pages, terms, registration)
│   └── includes/
│       ├── post-types.php        # business_listing, buyer_request, bm_inquiry + taxonomies
│       ├── fields.php            # field definitions, sanitising, REST meta
│       ├── admin.php             # meta boxes, list columns, pending notices
│       ├── settings.php          # Listings → Settings
│       ├── search.php            # archive filters & sorting
│       ├── forms.php             # submit / inquiry / save / status / advisor handlers
│       ├── shortcodes.php        # front-end forms & dashboard
│       ├── helpers.php           # ₹ lakh/crore formatting, template helpers
│       ├── cli.php               # wp bizmarket seed
│       └── views/                # form & dashboard templates
└── themes/dealharbor/
    ├── front-page.php            # homepage
    ├── archive-business_listing.php, single-business_listing.php
    ├── archive-buyer_request.php, single-buyer_request.php
    ├── template-parts/           # listing card, buyer card, filters
    ├── style.css, assets/js/main.js
docker-compose.yml, bin/setup.sh, bin/build-zips.sh
```

Requires WordPress 6.2+ and PHP 7.4+.
