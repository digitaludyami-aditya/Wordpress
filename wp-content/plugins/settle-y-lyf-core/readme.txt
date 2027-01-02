=== Business Deal Karo Core ===
Contributors: settleylyf
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Business-for-sale marketplace: anonymous listings, NDA e-sign, private deal rooms, buyer alerts, valuation estimator and a leads CRM. Payments run through WooCommerce.

== Description ==

* One sign-up with a role pick (seller, buyer or investor, startup or company, partner); works with OTP and Google sign-in plugins.
* Every account is assigned to a staff advisor and gets a welcome email; events let your WhatsApp or SMS plugin send messages.
* Anonymous listings, staff approval, seller ownership confirmation, featured listings, search and filters, industry and city pages.
* NDA request → approval → e-signature (name, date, time, IP and text fingerprint stored) → private deal room.
* Deal room: encrypted documents (view-only and watermarked by default), messages, offers and counter-offers, activity log.
* Saved listings, saved searches with email alerts, valuation estimator ("indicative only") and paid valuation report.
* Leads CRM with UTM tracking, statuses, notes, follow-ups and spreadsheet export; Elementor Pro forms and a REST API feed it.
* DPDP: unticked consent boxes, consent withdrawal, data export and erasure, grievance officer details.
* WooCommerce bridge for the listing fee, featured upgrade and valuation report (Razorpay or any gateway). Buyers and sellers pay each other directly for the business.

== Installation ==

1. Install WooCommerce and a payment gateway such as Razorpay for WooCommerce (optional: without WooCommerce, listing is free).
2. Upload and activate this plugin. It creates its pages: Buy a business, Sell your business, Business valuation, My dashboard (/dashboard/), Sign up, Log in and Contact.
3. Business Deal Karo → Settings → Company: company details and grievance officer.
4. Settings → Payments: click "Create the missing products", then set prices and GST in WooCommerce.
5. WooCommerce → Settings → Site visibility: choose Live, or visitors cannot reach the checkout.
6. Users → Add New: give each advisor the role "Business Deal Karo staff".
7. Design the pages in Elementor with the Shortcode widget and the shortcodes below.

Do not enable Cash on Delivery for these products: orders in "Processing" are treated as paid.

If you set SYL_ENCRYPTION_KEY in wp-config.php, do it before the first document is uploaded and never change it.

== Shortcodes ==

* [syl_search_bar] hero search
* [syl_listing_grid count="6" featured="no"] listing cards for the home page
* [syl_listings] full search page with filters
* [syl_industries] and [syl_cities] tiles (counts="yes" empty="yes")
* [syl_stats] live numbers
* [syl_valuation_estimator] estimator with the paid report button
* [syl_pricing] prices of the three products
* [syl_lead_form type="enquiry" title="" fields="city,message"] call-back form (creates a lead)
* [syl_register role=""], [syl_login], [syl_sell], [syl_dashboard]
* [syl_company_details] footer block, [syl_account_links] header links

Copy any file from templates/ to your-theme/settle-y-lyf/ to change it.

== Changelog ==

= 2.5.0 =
* "I’m interested" on every card and listing: visitors leave their number without an account, and staff get a lead with the business attached. Sellers are told, without the buyer’s name.
* Listings show how many people are interested.
* Samples work like real listings. Untick "Sample" in the editor after replacing one with a real business.

= 2.4.0 =
* Add nine sample listings, each marked “Sample”, and remove them again with one button above the list of listings.

= 2.3.0 =
* The header can be shown on every page without Elementor Pro (Settings, Look).
* A new site no longer gets a Business valuation page.
* The price list says so when listing is free.

= 2.2.0 =
* One button in Settings, Pages adds the other pages of the site: Services, Deal support, Compliance, Start a company, Pricing, Guides, About us, and drafts of Privacy policy, Terms, Disclaimer and Refunds.
* New look for sign-up, log-in, dashboard and contact.
* New shortcodes: [syl_footer] and [syl_due_dates]. The footer can be shown on every page (Settings, Look).
* The pricing list no longer offers a valuation report.

= 2.1.0 =
* New business name, Business Deal Karo, on the site, in emails and in wp-admin.
* The business name and the registered company name are now two settings (Settings, Company). The NDA and company details use the registered name.

= 2.0.5 =
* New design for the page of a single business: a simple banner, the main figures, the steps to the full details, what opens after the NDA, and similar businesses. On phones the price and the next step stay in view.
* After the NDA is signed, the business name opens in the banner.
* Listings without a photo show a painted shop shutter with the industry in place of plain letters.

= 2.0.4 =
* Listings with the same price or date keep a fixed order, so none repeats or goes missing from one page of results to the next.

= 2.0.3 =
* The listing form no longer offers a valuation. A seller without a price ticks "I have not decided the price yet", and buyers see "On request" instead of "Valuation in progress".

= 2.0.2 =
* New header menu: visitors see List your business, Log in and Sign up; members see My dashboard and Log out. It is shown when your header has no menu yet. If you have your own menu, add the links with one button in Settings, Pages.
* A guest who fills in the listing form and already has an account no longer loses what they typed.
* The listing form asks for a price or a valuation before it is sent, not after.
* The sign-up limit no longer blocks people who share a mobile network address, and a blocked form keeps what was typed.
* Form error messages also show on sites with a persistent object cache such as Redis.

= 2.0.1 =
* The valuation estimator works when it is placed on the front page.
* After a form is sent, the message scrolls into view on long pages.
* Listing card pictures fill the full width of the card.
* The valuation note no longer repeats "Indicative only".

= 2.0.0 =
* First release of the full marketplace.
