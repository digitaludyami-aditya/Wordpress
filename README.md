# Business Deal Karo Core

One WordPress plugin that runs the Business Deal Karo business-for-sale marketplace: sellers list a business anonymously, staff approve it, buyers sign an NDA to see the full details, and both sides work in a private deal room. Buyers and sellers pay each other directly for the business. The site only charges for the listing fee, the featured upgrade and the valuation report, through WooCommerce and Razorpay.

The plugin works with any theme. It was built and tested with **Hello Elementor + Elementor (Pro)**, so every page can be designed in Elementor with the plugin's shortcodes.

Everything that a store plugin already does well (payments, GST invoices, OTP, WhatsApp, SEO, caching, backups…) is left to those plugins. The list of three or more options for each one is [below](#plugins-to-install-from-the-wordpress-store).

- Plugin folder: `wp-content/plugins/settle-y-lyf-core`
- Upload zip: run `bin/build-zips.sh` → `dist/settle-y-lyf-core.zip`
- Needs: WordPress 6.2 or newer for this plugin (tested on 6.2.6 and 7.2). Current WooCommerce needs WordPress 7.1 and Elementor needs 6.8, so run the latest WordPress. PHP 7.4 or newer with the `sodium` extension (standard on most hosts), MySQL or MariaDB (tested on MariaDB 10.11 in strict mode)

---

## What the plugin does

**Sign up and list a business: how a visitor does it**
1. They press **List your business** in the header (or **Sign up**, then pick Seller).
2. They describe the business. A guest creates the account in the same form.
3. The listing waits "In review" in their dashboard. You get an email and a number beside **Business Deal Karo** in wp-admin.
4. You open **Business Deal Karo → Listings**, read it and press **Publish**. It is now on the site, without the business name. The seller gets an email.

**Header menu**
- The plugin makes a menu called "Business Deal Karo menu". Visitors see List your business, Log in and Sign up. Members see My dashboard and Log out. It is shown when your header has no menu yet, and never replaces a menu you chose.
- If you have your own menu, go to Business Deal Karo → Settings → Pages and press **Add these links to my menu**.
- If you built your header in Elementor Pro, add the Nav Menu widget and choose "Business Deal Karo menu".

**Accounts and roles**
- One sign-up form. The person picks a role: Seller, Buyer or investor, Startup or company, or Partner (CA, CS, lawyer, valuer, broker). Only the questions for that role are shown. People can add another role later from their profile.
- Works with OTP and Google sign-in plugins: anyone who signs up through another plugin is asked to pick a role on their first visit.
- Every new account is assigned to a staff member (in turn, or always to one person) and gets a welcome email naming their advisor. The same event can send a WhatsApp message through your WhatsApp plugin.
- Members never see wp-admin. Staff (role "Business Deal Karo staff") get wp-admin for listings and leads but not for site settings.

**Listings**
- Sellers list a business from the "Sell your business" page; a guest creates their account in the same form. The seller must tick three statements: they own the business or are authorised to sell it, it is not a listed company, and the details are true. The confirmation is stored with the date, time and IP address, and staff see it when they review the listing.
- The public listing is anonymous: industry, city, figures as ranges, and a reference like `SYL-1011`. The business name, exact figures, website and documents stay hidden until an NDA is signed.
- Every new listing, and every change to a live one, waits for staff approval. If a listing fee is set, the listing waits for payment first.
- Sellers mark a listing available, under offer or sold. Featured listings are shown first for 30 days (you can change the number of days).
- Search and filters (keyword, industry, city, budget, deal type), industry and city pages (`/businesses-for-sale-in/pune/`), and pagination.

**NDA and deal room**
- A buyer asks for full details. The seller or staff approves (you choose who), then the buyer reads and e-signs the NDA. The signed record keeps the name, date, time, IP address and a fingerprint (SHA-256) of the exact NDA text.
- The deal room opens for that buyer only. It holds documents, messages, offers with counter-offers (accept, reject, withdraw), and an activity log for the seller and staff.
- Documents are encrypted on the server and served only to the seller, staff and buyers with a signed NDA. They are view-only by default, and images carry a watermark with the viewer's name and email. You can allow downloads in Settings.

**Buyers**
- Save listings, save searches, and get an email when a new listing matches a saved search.
- Valuation estimator that shows a range marked "indicative only", with a button to buy the full report prepared by an IBBI-registered valuer.

**Leads CRM (wp-admin → Business Deal Karo → Leads)**
- Every sign-up, contact form, valuation request, Elementor form and API lead becomes a lead. Each lead records the page it came from and its UTM source, medium and campaign.
- Statuses: New, Contacted, Qualified, Not qualified, Signed up, Closed. Notes, follow-up dates with a daily reminder email, filters, and export to a spreadsheet (CSV that opens in Excel).

**Dashboards**
- Members get one dashboard with tabs for each role: overview, my listings, NDA requests, deal rooms, saved and matched listings, search alerts, documents, payments and invoices, profile and privacy.

**Privacy and legal (DPDP Act)**
- Consent boxes start unticked, and each consent is stored with a timestamp. Members can withdraw consent, download their data and ask for deletion from their dashboard. Requests use WordPress's own export and erase tools.
- Grievance officer details in the footer and on the privacy tab. Wording: "indicative only" on valuations, "IBBI-registered valuer" on the paid report, and "shares of listed companies are not offered" on listings.

---

## Plugins to install from the WordPress store

Every plugin below is on WordPress.org. Each was checked on 19 December 2026: it exists, it is maintained, and it works with WordPress 7.x. You need one plugin from each row. The first one is the recommendation.

How they connect to Business Deal Karo Core:
- Payments and invoices work on WooCommerce orders. The plugin only waits for an order to be paid.
- OTP and Google sign-in create normal WordPress users. The plugin then asks those people to pick a role.
- WhatsApp and SMS plugins listen to the plugin's events (see [Events](#events-for-whatsapp-sms-and-automation)).

| Need | Options (WordPress.org slug) | Notes |
|---|---|---|
| **Shop engine** | WooCommerce (`woocommerce`) | Required for paid listings and reports. Without it, listing is free. |
| **Payment gateway** | Razorpay for WooCommerce (`woo-razorpay`) · Cashfree for WooCommerce (`cashfree`) · PayU India (`payu-india`) · PhonePe Payment Solutions (`phonepe-payment-solutions`) | Any WooCommerce gateway works. |
| **GST invoices** | PDF Invoices & Packing Slips for WooCommerce (`woocommerce-pdf-invoices-packing-slips`) · GST Invoice for WooCommerce (`woo-gst`) · WebPlanex: GST Invoice India (`webplanex-gst-invoice-india`) | Set the 18% GST rate in WooCommerce → Settings → Tax. The plugin's products are already marked taxable. |
| **OTP sign-up / SMS** | OTP Login With Phone Number (`login-with-phone-number`) · OTP Login & Register WooCommerce (`mobile-login-woocommerce`) · miniOrange OTP Verification (`miniorange-otp-verification`) · WSMS, formerly WP SMS (`wp-sms`) | Paste the plugin's sign-up shortcode into Business Deal Karo → Settings → Sign-up and integrations. |
| **WhatsApp messages** (welcome message, alerts) | Bit Flows (`bit-pi`) · Uncanny Automator (`uncanny-automator`) · WANotifier (`notifier`) | Use the "WordPress action hook" trigger with `syl_event_account_created`, and so on. You need a WhatsApp Business API account (Meta, or a provider such as Interakt, AiSensy or Gupshup). |
| **WhatsApp chat button** | Click to Chat (`click-to-chat-for-whatsapp`) · Joinchat (`creame-whatsapp-me`) · WP Chat App (`wp-whatsapp`) | |
| **Google sign-in** | Nextend Social Login (`nextend-facebook-connect`) · miniOrange Social Login (`miniorange-login-openid`) · Log in with Google (`login-with-google`) | Put its button shortcode in Settings → Sign-up and integrations. |
| **SEO** | Rank Math (`seo-by-rank-math`) · Yoast SEO (`wordpress-seo`) · All in One SEO (`all-in-one-seo-pack`) · SEOPress (`wp-seopress`) | Listings, industries and cities are public and indexable. Dashboards and deal rooms send `noindex`. |
| **Analytics / ads pixel** | Site Kit by Google (`google-site-kit`) · PixelYourSite (`pixelyoursite`) · Meta pixel for WordPress (`official-facebook-pixel`) | |
| **Email delivery (SMTP)** | WP Mail SMTP (`wp-mail-smtp`) · FluentSMTP (`fluent-smtp`) · Post SMTP (`post-smtp`) | Strongly recommended: welcome, NDA, alert and follow-up emails all go through `wp_mail`. |
| **Cache** | LiteSpeed Cache (`litespeed-cache`, if your host runs LiteSpeed) · WP Super Cache (`wp-super-cache`) · W3 Total Cache (`w3-total-cache`) | Private pages already tell caches not to store them. Also exclude `/dashboard/`, `/sign-up/`, `/log-in/`, `/cart/`, `/checkout/` and `/my-account/`. |
| **Image optimisation** | Converter for Media (`webp-converter-for-media`) · EWWW Image Optimizer (`ewww-image-optimizer`) · Smush (`wp-smushit`) | Deal-room documents are encrypted and never touched by these. |
| **Backups** | UpdraftPlus (`updraftplus`) · BackWPup (`backwpup`) · Duplicator (`duplicator`) | Include `wp-content/uploads/syl-private/` and the database. See [the encryption key](#important-notes). |
| **Security** | Wordfence (`wordfence`) · Kadence Security (`better-wp-security`) · All-In-One Security (`all-in-one-wp-security-and-firewall`) | |
| **Hindi / other languages** | Polylang (`polylang`) · TranslatePress (`translatepress-multilingual`) · GTranslate (`gtranslate`) | All plugin text is translatable (text domain `settle-y-lyf`). |
| **Cookie consent** | Complianz (`complianz-gdpr`) · CookieYes (`cookie-law-info`) · Cookie Compliance by Hu-manity.co (`cookie-notice`) | |
| **Meta / Google lead ads → CRM** | Uncanny Automator · Bit Flows · or Zapier / Make / Pabbly calling the leads API | See [Leads from other places](#leads-from-other-places). |

### Compatibility test

Each plugin above was installed and activated, one at a time, next to Business Deal Karo Core, WooCommerce 11.4.1, Razorpay 4.9.1, Elementor 4.4.3 and Hello Elementor 3.5.2 on WordPress 7.2 with MariaDB 10.11. With it active, these checks ran:
- the home, listings, listing, sign-up and valuation pages
- the contact form, which creates a lead and sends email
- a seller logging in and opening the dashboard
- the PHP error log, checked for errors from Business Deal Karo Core and for fatal errors

All 47 plugins passed on 19 December 2026. Two of them (`mobile-login-woocommerce` and `webplanex-gst-invoice-india`) log PHP warnings from their own code before they are set up; these do not affect Business Deal Karo Core. Results are in [`docs/compatibility.md`](docs/compatibility.md). This test proves the plugins run together without errors. It cannot send real SMS or WhatsApp messages or take real payments, because those need your accounts with the providers. Test those once on your site after adding your keys.

---

## Install on your site

1. **Theme and builder.** Install and activate Hello Elementor, Elementor and Elementor Pro.
2. **WooCommerce.** Install WooCommerce and Razorpay for WooCommerce, or another gateway. Install and activate WooCommerce *before* Elementor if you use WP-CLI. Skip WooCommerce's set-up wizard or fill it in for India and INR.
3. **Business Deal Karo Core.** Go to Plugins → Add New Plugin → Upload Plugin, choose `settle-y-lyf-core.zip`, then Activate. This creates the pages, roles, database tables, and the default industries and cities.

   | Page | Address | Shortcode on it |
   |---|---|---|
   | Buy a business | `/buy-a-business/` | `[syl_listings]` |
   | Sell your business | `/sell-your-business/` | `[syl_sell]` |
   | My dashboard | `/dashboard/` | `[syl_dashboard]` |
   | Sign up | `/sign-up/` | `[syl_register]` |
   | Log in | `/log-in/` | `[syl_login]` |
   | Contact | `/contact/` | `[syl_lead_form type="enquiry" title="Talk to an advisor"]` |

   The dashboard is at `/dashboard/` because WooCommerce uses `/my-account/` for orders and invoices. You can redesign these pages in Elementor; keep the shortcode on each.
4. **Business Deal Karo → Settings → Company.** Fill in the company name, CIN, GSTIN, registered office, phone, WhatsApp, email and grievance officer. These appear in the footer block `[syl_company_details]` and on the privacy tab.
5. **Settings → Payments.** Click **Create the missing products**. It creates the listing fee (₹4,999), the featured upgrade (₹2,999) and the valuation report (₹9,999) as virtual, hidden, taxable WooCommerce products, and selects them. Change the prices in WooCommerce → Products. To keep listing free, set "Listing fee product" to None.
6. **WooCommerce → Settings → Payments → Razorpay.** Add your Key ID and Key Secret.
7. **WooCommerce → Settings → Site visibility → Live.** A new WooCommerce store starts in "Coming soon" mode, which hides the checkout from visitors. Business Deal Karo shows a warning in wp-admin until the store is live.
8. **Staff.** Go to Users → Add New and give each advisor the role **Business Deal Karo staff** with their phone number. In Settings → Marketplace, choose how new accounts are assigned and who approves NDA requests.
9. **Sign-up and integrations.** Paste your OTP plugin's sign-up shortcode and your Google button shortcode. Note the API key for lead ads. Optionally set a webhook URL.
10. **Legal.** Go to Settings → Legal and paste your lawyer-approved NDA text (it may use placeholders), and set the WordPress privacy policy page (Settings → Privacy).
11. **Home page.** Import the ready-made page `elementor/settle-y-lyf-home.json` as an Administrator (Elementor needs that to keep the page's custom HTML):
    1. Elementor → Templates → Saved Templates → **Import Templates**. Choose the file, then **Import Now** → **Continue** → **Import Without Enabling**.
    2. Pages → Add New, name it "Home", then **Edit with Elementor**. Click the folder icon → **Templates** → **Insert** next to "Business Deal Karo – Home".
    3. In Page Settings, turn on **Hide Title** and set Page Layout to **Elementor Full Width**. Publish.
    4. WordPress Settings → Reading → **A static page** → Homepage: Home.

    Three sections are hidden until you have real content: numbers, testimonials and partner firms. Open the section in the Structure panel and switch off Hide under Advanced → Responsive. The page uses standard Elementor widgets and this plugin's shortcodes, and was tested on Elementor 3.28 and 4.4.

    **Without importing:** paste all of `elementor/settle-y-lyf-home.html` into one HTML widget on the Home page, as an Administrator, with Page Layout set to "Elementor Full Width". This version has its own design: animated shop shutters, live listings with industry filters, and two tools (ready to sell, can I afford it). Listings, industries and cities are read from the Buy a business page and the call-back form from the Contact page, so keep those published at `/buy-a-business/` and `/contact/`. The words are typed in the code. The photos are free Pexels photos loaded from pexels.com; replace the `images.pexels.com` addresses with your own Media Library photos when you have them.
12. **Header.** Without Elementor Pro: switch on **Settings → Look → Show the plugin’s header on every page**. That is all; listings get it too. With Elementor Pro you can import the ready-made header instead (then leave that setting off). Import the ready-made header `elementor/settle-y-lyf-header.json` as an Administrator. It needs Elementor Pro and version 2.0.2 or newer of this plugin, which makes the menu it shows.
    1. Elementor → Theme Builder → **Import icon** (top right). Choose the file. If Elementor asks about unfiltered file uploads, choose **Import Without Enabling**.
    2. On the new header, click **Edit Conditions** → **Add Condition** → **Entire Site** → **Save & Close**. If another header is already set to Entire Site, remove that condition from it.
    3. To use your logo, open the header, delete the name "Business Deal Karo" and drag the **Site Logo** widget to the same place.

    The links come from Appearance → Menus → "Business Deal Karo menu". Tablets and phones show the menu button with "List your business" beside it. In the editor that second button looks grey on the desktop view because it is hidden there. The header stays at the top while people scroll; the note in the "Header styles" widget says how to switch that off.

    **Without importing:** paste all of `elementor/settle-y-lyf-header.html` into one HTML widget in a Theme Builder header. This version matches the home page HTML and has a simple menu: every word links straight to its page. On phones the menu rolls down. For a white bar, change `class="syl-hd"` to `class="syl-hd white"`. It needs no menu widget, but its links are typed in the code, so changes under Appearance → Menus do not reach it. Members see My dashboard; Log out is inside the dashboard.

    The layout, links and import were tested on Elementor 4.4.3 with a stand-in for the Pro Nav Menu widget, because Elementor Pro needs a licence. Every setting name was checked against Elementor's own list.

    **Buy a business page.** Open the page with Elementor, delete what is on it, and paste all of `elementor/settle-y-lyf-buy.html` into one HTML widget, as an Administrator, with Page Layout set to "Elementor Full Width". The `[syl_listings]` search and results are inside the code. Industry, city, budget and sorting work without reloading the page, the address changes with each choice so a search can be shared, and buyers can compare up to three listings. The home page keeps reading its listings from this page.

    **Sell your business page.** Open the page with Elementor, delete what is on it, and paste all of `elementor/settle-y-lyf-sell.html` into one HTML widget, as an Administrator, with Page Layout set to "Elementor Full Width". The `[syl_sell]` form is inside the code: WordPress runs it with the rest of the page, and the code shows it in steps with a live preview of the listing. If the form also sits in another widget on the page, only one is shown.

    **The page of a single business.** Nothing to paste: the plugin draws it for every listing (`templates/single-listing.php`, styles in `assets/single.css`). It uses the main colour and accent from Settings → Look. To show your own header on it, the header must be in the Elementor Theme Builder (Entire Site); a header pasted into the pages one by one does not appear on listings. To change the layout, copy the template to `yourtheme/settle-y-lyf/single-listing.php`.
13. **Design.** Build the footer and other pages in Elementor with the shortcodes below. Set the main and accent colours in Settings → Look.
14. **Cron.** WordPress runs scheduled jobs (search alerts, follow-up reminders, featured expiry) when people visit the site. On a live site, ask your host for a real cron job that calls `wp-cron.php` every 5–15 minutes.

---

## The other pages of the site

**Settings → Pages → Add these pages** creates Services, Deal support, Compliance, Start a company, Pricing, Guides and About us, plus drafts of Privacy policy, Terms of use, Disclaimer and Refunds. Pages that already exist are not replaced; only a Contact page that still has the plugin's original content gets the new layout. The text is ordinary WordPress content. Have a lawyer check the four drafts before publishing them; the footer links to them once they are published. Put the company address, phone, CIN, GSTIN and grievance officer in Settings → Company: the pages and the footer show them.

## Shortcodes for Elementor

Use Elementor's **Shortcode** widget.

| Shortcode | What it shows |
|---|---|
| `[syl_search_bar]` | Compact search for the hero section; it opens the listings page with the filters. |
| `[syl_listing_grid count="6" featured="no" industry="" city=""]` | A grid of listing cards for the home page. |
| `[syl_listings per_page="12" industry="" city="" search="yes"]` | Full search page with filters, results, pagination and "save this search". |
| `[syl_industries count="12" counts="yes" empty="yes"]` | Industry tiles linking to each industry page. |
| `[syl_cities count="12" counts="yes" empty="yes"]` | City tiles ("Businesses for sale in Pune"). |
| `[syl_stats]` | Live numbers: businesses for sale, registered buyers, NDAs signed. Deals closed and businesses valued are added if you enter them in Settings. |
| `[syl_valuation_estimator]` | The valuation estimator with the button to buy the full report. |
| `[syl_pricing]` | Cards with the current prices of the listing fee and featured upgrade. |
| `[syl_footer]` | Links and company details for the bottom of a page. Can also be shown on every page: Settings → Look. |
| `[syl_due_dates]` | The next GST, TDS, income tax and company filing dates, with filter buttons. |
| `[syl_lead_form type="enquiry" title="" intro="" button="" fields="city,message" redirect=""]` | Call-back form that creates a lead. `type` is stored on the lead, for example `seller`, `buyer` or `startup`. |
| `[syl_register role=""]` | Sign-up. `role="syl_seller"` (or `syl_buyer`, `syl_founder`, `syl_partner`) preselects a role. |
| `[syl_login]` | Log-in form. |
| `[syl_sell]` | Listing form (guests create their account in it). |
| `[syl_dashboard]` | Member dashboard. |
| `[syl_company_details show="name,cin,address,phone,email,gstin,grievance"]` | Company block for the footer. |
| `[syl_account_links]` | "Log in · Sign up", or "My account · Log out", for the header. |

Templates can be changed without editing the plugin. Copy a file from `settle-y-lyf-core/templates/` to `your-theme/settle-y-lyf/` and edit the copy, for example `listing-card.php`.

---

## Events for WhatsApp, SMS and automation

Each event fires the WordPress action `syl_event` (arguments: name, data) and `syl_event_{name}` (argument: data). It is also POSTed as JSON to the webhook URL if you set one. The body is signed with `X-SYL-Signature: sha256=…` using the webhook secret. Settings → **Events for WhatsApp / SMS** lists them all with the data each one carries. The data includes the member's name, phone and email, `whatsapp_opt_in` (yes/no), and the advisor's name and phone.

`account_created`, `lead_created`, `lead_status_changed`, `listing_submitted`, `listing_published`, `listing_status_changed`, `nda_requested`, `nda_approved`, `nda_rejected`, `nda_signed`, `nda_revoked`, `message_posted`, `document_uploaded`, `offer_made`, `offer_accepted`, `offer_rejected`, `search_alert`, `valuation_requested`, `payment_received`, `follow_ups_due`

Example (Bit Flows): trigger **WP Action Hook** → hook `syl_event_account_created` → action **WhatsApp: send template** to `user_phone`, with the advisor's name as a template variable. Send marketing messages only when `user_whatsapp_opt_in` is `yes`.

---

## Leads from other places

- **Elementor Pro forms** become leads automatically, with the page address and UTM tags. Give the fields these IDs: `name`, `email`, `phone` (or `mobile`), `city`, `message`. An optional hidden field `lead_type` (for example `seller`) sets the lead type. Other fields are kept with the lead. The form name becomes the lead source (`elementor:home-hero-sell-enquiry`).
- **Leads API** for Meta lead ads, Google lead forms, Zapier, Make or Pabbly: `POST /wp-json/syl/v1/leads` with header `X-SYL-Key: <API key from Settings>` and a JSON body: `name`, `email`, `phone`, `city`, `type`, `source`, `message`, `utm_source`, `utm_medium`, `utm_campaign`. It replies `201` with the lead ID.
- **UTM tags** from ads are remembered for 90 days in a cookie, so they are attached to the lead even if the person signs up later.

---

## Important notes

- **Do not enable Cash on Delivery** for these products. The plugin treats an order in "Processing" as paid, and Cash on Delivery orders start in "Processing". If you allow bank transfer, those orders wait "On hold" until staff mark them "Processing" once the money arrives.
- **Encryption key.** Documents are encrypted with a key stored in the database, or in wp-config.php if you add `define( 'SYL_ENCRYPTION_KEY', '<base64 of 32 random bytes>' );`. Add it **before** the first document is uploaded and never change it, because documents uploaded under one key cannot be opened with another. Keep a copy of the key with your backups: losing it means losing the documents.
- **Nginx hosting.** Apache obeys the `.htaccess` file that protects `wp-content/uploads/syl-private/`; Nginx ignores it. The files are encrypted either way. On Nginx, also add `location ~* /wp-content/uploads/syl-private/ { deny all; }`, or define `SYL_PRIVATE_DIR` as a folder outside the web root. wp-admin shows a reminder.
- **Real IP behind Cloudflare.** NDA records use the `CF-Connecting-IP` header when present. If you are not behind Cloudflare, add `add_filter( 'syl_trust_proxy_headers', '__return_false' );` to a small mu-plugin.
- **Valuation wording.** The estimator always shows "indicative only". The paid report must be prepared and signed by an IBBI-registered valuer; the plugin only records the request.

## Not in this plugin

- Listed shares (out of scope by design). Listings carry a note that shares of listed companies are not offered.
- Holding or moving money between buyer and seller (no escrow): they pay each other directly.
- A compliance desk for filings, and a partner portal. Startup and partner sign-ups are captured as leads with their role for staff to follow up.
- Sending SMS or WhatsApp messages itself. The plugin emits events and your chosen plugin sends them.

---

## For developers

**Local stack (Docker)**

```sh
docker compose up -d                    # WordPress + MariaDB on http://localhost:8080
docker compose run --rm cli             # installs WordPress, Hello Elementor, WooCommerce, Razorpay,
                                        # Elementor, activates the plugin, creates pages and products
docker compose run --rm -e SEED=1 cli   # the same, plus demo staff, members and listings
```

The plugin folder is mounted from this repository. `bin/setup.sh` is safe to run again. `bin/build-zips.sh` builds `dist/settle-y-lyf-core.zip`.

**WP-CLI**

| Command | Does |
|---|---|
| `wp syl install` | Creates tables, roles, pages and default terms again (safe to repeat). |
| `wp syl products` | Creates any missing WooCommerce product and selects it in Settings. |
| `wp syl daily` | Runs the daily job now (follow-up reminders, featured expiry). |
| `wp syl seed [--password=…]` | Demo staff, members and listings. Never on the live site. |

**Filters**: `syl_listing_fields`, `syl_profile_fields`, `syl_dashboard_views`, `syl_dashboard_content`, `syl_listing_query_args`, `syl_event_payload`, `syl_new_lead`, `syl_email_staff_on_lead`, `syl_advisor_pool`, `syl_capture_elementor_form`, `syl_nda_signing_url`, `syl_consent_version`, `syl_listing_slug`, `syl_industry_slug`, `syl_location_slug`, `syl_load_assets`, `syl_trust_proxy_headers`.

**Constants**: `SYL_ENCRYPTION_KEY`, `SYL_PRIVATE_DIR`.

**Data**: post type `business_listing` (not exposed in the REST API), taxonomies `industry` and `business_location`, and tables `wp_syl_leads`, `wp_syl_notes`, `wp_syl_ndas`, `wp_syl_docs`, `wp_syl_activity`, `wp_syl_messages`, `wp_syl_offers` and `wp_syl_searches`.
