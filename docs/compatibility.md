# Compatibility test: store plugins with Business Deal Karo Core

47 of 47 plugins passed. Run on 19 December 2026.

Each plugin was installed from WordPress.org and activated on its own next to Business Deal Karo Core 2.0.0, WooCommerce 11.4.1, Razorpay for WooCommerce 4.9.1, Elementor 4.4.3 and Hello Elementor 3.5.2 on WordPress 7.2 (PHP 8.3, MariaDB 10.11 in strict mode). After activation an admin opened wp-admin once, as happens when a plugin is activated there (some plugins open their set-up wizard on that first visit). With the plugin active, these flows ran in a real browser: home page, Buy a business with listing cards, a listing page with the NDA gate, sign-up with the role choice, a valuation estimate, the contact form (creates a lead and sends email, with the thank-you notice), and a seller logging in and opening the dashboard. Cookie banners were accepted first, as a visitor would. The PHP error log was checked for errors from Business Deal Karo Core and for fatal errors. The database was restored between plugins.

The test cannot send real SMS or WhatsApp messages or take payments: those need your accounts with the providers. Test them once on your site after adding your keys.

| Need | Plugin (WordPress.org slug) | Version tested | Result | Notes |
| --- | --- | --- | --- | --- |
| Payments | [`cashfree`](https://wordpress.org/plugins/cashfree/) | 4.8.1 | Works |  |
| Payments | [`payu-india`](https://wordpress.org/plugins/payu-india/) | 3.9.2 | Works |  |
| Payments | [`phonepe-payment-solutions`](https://wordpress.org/plugins/phonepe-payment-solutions/) | 3.1.1 | Works |  |
| GST invoices | [`woocommerce-pdf-invoices-packing-slips`](https://wordpress.org/plugins/woocommerce-pdf-invoices-packing-slips/) | 6.0.2 | Works |  |
| GST invoices | [`woo-gst`](https://wordpress.org/plugins/woo-gst/) | 2.1 | Works |  |
| GST invoices | [`webplanex-gst-invoice-india`](https://wordpress.org/plugins/webplanex-gst-invoice-india/) | 1.9 | Works | 5 PHP warning(s) from the plugin itself |
| OTP / SMS | [`login-with-phone-number`](https://wordpress.org/plugins/login-with-phone-number/) | 1.8.87 | Works |  |
| OTP / SMS | [`mobile-login-woocommerce`](https://wordpress.org/plugins/mobile-login-woocommerce/) | 2.7.4 | Works | 16 PHP warning(s) from the plugin itself |
| OTP / SMS | [`miniorange-otp-verification`](https://wordpress.org/plugins/miniorange-otp-verification/) | 5.7.1 | Works |  |
| OTP / SMS | [`wp-sms`](https://wordpress.org/plugins/wp-sms/) | 7.2.16 | Works |  |
| WhatsApp automation | [`bit-pi`](https://wordpress.org/plugins/bit-pi/) | 1.35.1 | Works |  |
| WhatsApp automation | [`uncanny-automator`](https://wordpress.org/plugins/uncanny-automator/) | 8.3.0 | Works |  |
| WhatsApp automation | [`notifier`](https://wordpress.org/plugins/notifier/) | 3.2.0 | Works |  |
| WhatsApp chat button | [`click-to-chat-for-whatsapp`](https://wordpress.org/plugins/click-to-chat-for-whatsapp/) | 4.48 | Works |  |
| WhatsApp chat button | [`creame-whatsapp-me`](https://wordpress.org/plugins/creame-whatsapp-me/) | 6.4.6 | Works |  |
| WhatsApp chat button | [`wp-whatsapp`](https://wordpress.org/plugins/wp-whatsapp/) | 3.8.3 | Works |  |
| Google sign-in | [`nextend-facebook-connect`](https://wordpress.org/plugins/nextend-facebook-connect/) | 3.1.27 | Works |  |
| Google sign-in | [`miniorange-login-openid`](https://wordpress.org/plugins/miniorange-login-openid/) | 7.9.4 | Works |  |
| Google sign-in | [`login-with-google`](https://wordpress.org/plugins/login-with-google/) | 1.4.5 | Works |  |
| SEO | [`seo-by-rank-math`](https://wordpress.org/plugins/seo-by-rank-math/) | 1.0.285 | Works |  |
| SEO | [`wordpress-seo`](https://wordpress.org/plugins/wordpress-seo/) | 29.1 | Works |  |
| SEO | [`all-in-one-seo-pack`](https://wordpress.org/plugins/all-in-one-seo-pack/) | 5.0.7 | Works |  |
| SEO | [`wp-seopress`](https://wordpress.org/plugins/wp-seopress/) | 10.5.2 | Works |  |
| Analytics | [`google-site-kit`](https://wordpress.org/plugins/google-site-kit/) | 1.194.0 | Works |  |
| Analytics | [`pixelyoursite`](https://wordpress.org/plugins/pixelyoursite/) | 11.4.9.1 | Works |  |
| Analytics | [`official-facebook-pixel`](https://wordpress.org/plugins/official-facebook-pixel/) | 5.2.2 | Works |  |
| SMTP | [`wp-mail-smtp`](https://wordpress.org/plugins/wp-mail-smtp/) | 4.11.0 | Works |  |
| SMTP | [`fluent-smtp`](https://wordpress.org/plugins/fluent-smtp/) | 2.5.0 | Works |  |
| SMTP | [`post-smtp`](https://wordpress.org/plugins/post-smtp/) | 4.0.4 | Works |  |
| Cache | [`litespeed-cache`](https://wordpress.org/plugins/litespeed-cache/) | 7.9.5 | Works |  |
| Cache | [`wp-super-cache`](https://wordpress.org/plugins/wp-super-cache/) | 3.1.7 | Works |  |
| Cache | [`w3-total-cache`](https://wordpress.org/plugins/w3-total-cache/) | 2.11.1 | Works |  |
| Images | [`webp-converter-for-media`](https://wordpress.org/plugins/webp-converter-for-media/) | 6.7.5 | Works |  |
| Images | [`ewww-image-optimizer`](https://wordpress.org/plugins/ewww-image-optimizer/) | 8.9.4 | Works |  |
| Images | [`wp-smushit`](https://wordpress.org/plugins/wp-smushit/) | 4.4.1 | Works |  |
| Backups | [`updraftplus`](https://wordpress.org/plugins/updraftplus/) | 1.26.17 | Works |  |
| Backups | [`backwpup`](https://wordpress.org/plugins/backwpup/) | 5.7.9 | Works |  |
| Backups | [`duplicator`](https://wordpress.org/plugins/duplicator/) | 5.3.0 | Works |  |
| Security | [`wordfence`](https://wordpress.org/plugins/wordfence/) | 9.2.1 | Works |  |
| Security | [`better-wp-security`](https://wordpress.org/plugins/better-wp-security/) | 10.0.10 | Works |  |
| Security | [`all-in-one-wp-security-and-firewall`](https://wordpress.org/plugins/all-in-one-wp-security-and-firewall/) | 5.5.1 | Works |  |
| Hindi / languages | [`polylang`](https://wordpress.org/plugins/polylang/) | 3.9.3 | Works |  |
| Hindi / languages | [`translatepress-multilingual`](https://wordpress.org/plugins/translatepress-multilingual/) | 3.4.3 | Works |  |
| Hindi / languages | [`gtranslate`](https://wordpress.org/plugins/gtranslate/) | 5.0.2 | Works |  |
| Cookie consent | [`complianz-gdpr`](https://wordpress.org/plugins/complianz-gdpr/) | 7.5.9 | Works |  |
| Cookie consent | [`cookie-law-info`](https://wordpress.org/plugins/cookie-law-info/) | 3.6.0 | Works |  |
| Cookie consent | [`cookie-notice`](https://wordpress.org/plugins/cookie-notice/) | 3.1.25 | Works |  |

