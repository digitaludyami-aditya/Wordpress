<?php
/**
 * The other pages of the site (services, guides, about, legal), created with one button in
 * Settings → Pages. Their text is ordinary WordPress content, so it can be edited like any page.
 * Also: the shared look (assets/look.css), the footer and the due-dates tool.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/* ---------------------------------------------------------------- blocks */

/**
 * One block of page content.
 *
 * @param string       $type  p, h1, h2, h3, ul, btn, code.
 * @param string|array $value Text (trusted HTML), list items, [ text, path ] pairs or a shortcode.
 * @return string Block markup.
 */
function syl_block( $type, $value ) {
	switch ( $type ) {
		case 'h1':
		case 'h2':
		case 'h3':
			$level = (int) substr( $type, 1 );
			return '<!-- wp:heading' . ( 2 === $level ? '' : ' {"level":' . $level . '}' ) . " -->\n<h$level class=\"wp-block-heading\">$value</h$level>\n<!-- /wp:heading -->\n\n";
		case 'ul':
			$items = '';
			foreach ( $value as $item ) {
				$items .= "<!-- wp:list-item -->\n<li>$item</li>\n<!-- /wp:list-item -->";
			}
			return "<!-- wp:list -->\n<ul class=\"wp-block-list\">$items</ul>\n<!-- /wp:list -->\n\n";
		case 'btn':
			$buttons = '';
			foreach ( $value as $text => $path ) {
				$buttons .= "<!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"" . esc_url( syl_path( $path ) ) . "\">$text</a></div>\n<!-- /wp:button -->";
			}
			return "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\">$buttons</div>\n<!-- /wp:buttons -->\n\n";
		case 'code':
			return "<!-- wp:shortcode -->\n$value\n<!-- /wp:shortcode -->\n\n";
		default:
			return "<!-- wp:paragraph -->\n<p>$value</p>\n<!-- /wp:paragraph -->\n\n";
	}
}

/**
 * A group with a class.
 *
 * @param string $class   Class.
 * @param string $content Blocks.
 * @return string
 */
function syl_block_group( $class, $content ) {
	return "<!-- wp:group {\"className\":\"$class\"} -->\n<div class=\"wp-block-group $class\">" . trim( $content ) . "</div>\n<!-- /wp:group -->\n\n";
}

/**
 * Columns.
 *
 * @param array $columns Blocks per column.
 * @return string
 */
function syl_block_columns( array $columns ) {
	$html = '';
	foreach ( $columns as $column ) {
		$html .= "<!-- wp:column -->\n<div class=\"wp-block-column\">" . trim( $column ) . "</div>\n<!-- /wp:column -->\n\n";
	}
	return "<!-- wp:columns -->\n<div class=\"wp-block-columns\">" . trim( $html ) . "</div>\n<!-- /wp:columns -->\n\n";
}

/**
 * Questions that open on a click.
 *
 * @param array $faq Question => answer.
 * @return string
 */
function syl_block_faq( array $faq ) {
	$html = '';
	foreach ( $faq as $q => $a ) {
		$html .= "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>$q</summary>" . trim( syl_block( 'p', $a ) ) . "</details>\n<!-- /wp:details -->\n\n";
	}
	return syl_block( 'h2', 'Common questions' ) . $html;
}

/**
 * The simple banner at the top of a page.
 *
 * @param string $title Heading.
 * @param string $line  One line under it.
 * @return string
 */
function syl_block_banner( $title, $line ) {
	return syl_block_group( 'syl-banner', syl_block( 'h1', $title ) . syl_block( 'p', $line ) );
}

/**
 * A path on this site without the domain, so content survives a change of domain.
 *
 * @param string $slug Page slug.
 * @return string
 */
function syl_path( $slug ) {
	return wp_make_link_relative( home_url( '/' . trim( $slug, '/' ) . '/' ) );
}

/* ---------------------------------------------------------------- pages */

/**
 * The pages: slug => [ title, status, content ]. Legal pages start as drafts: a lawyer should check them first.
 *
 * @return array
 */
function syl_site_pages() {
	$p    = 'syl_block';
	$link = function ( $slug, $text ) {
		return '<a href="' . esc_url( syl_path( $slug ) ) . '">' . $text . '</a>';
	};
	$ask  = function ( $type, $title, $button ) {
		return syl_block_group( 'syl-ask', syl_block( 'code', '[syl_lead_form type="' . $type . '" title="' . $title . '" intro="Leave your number and an advisor will call you." button="' . $button . '"]' ) );
	};
	$legal = $p( 'code', '[syl_note]This is a starting draft. Ask your lawyer to check it before you publish the page. Only people who can edit the page see this note.[/syl_note]' );
	$pages = array();

	$pages['services'] = array(
		'Services',
		'publish',
		syl_block_banner( 'Help before, during and after a sale', 'Selling, buying or running a company in India: one advisor stays with you.' )
		. syl_block_group(
			'syl-cards',
			syl_block_columns(
				array(
					$p( 'h2', 'Sell a business' ) . $p( 'p', 'List quietly. You approve every buyer before they see your name.' ) . $p( 'btn', array( 'List my business' => 'sell-your-business' ) ),
					$p( 'h2', 'Buy a business' ) . $p( 'p', 'Search what is for sale by industry, city and budget.' ) . $p( 'btn', array( 'Browse businesses' => 'buy-a-business' ) ),
					$p( 'h2', 'Deal support' ) . $p( 'p', 'Help with talks, checks and papers until the deal is signed.' ) . $p( 'btn', array( 'See deal support' => 'deal-support' ) ),
				)
			)
			. syl_block_columns(
				array(
					$p( 'h2', 'Compliance' ) . $p( 'p', 'Filings after a transfer, and the yearly MCA, GST, TDS and tax work.' ) . $p( 'btn', array( 'See compliance' => 'compliance' ) ),
					$p( 'h2', 'Start a company' ) . $p( 'p', 'Pvt Ltd, LLP or OPC registration, DPIIT recognition and trademarks.' ) . $p( 'btn', array( 'Start my company' => 'start-a-company' ) ),
					$p( 'h2', 'Guides' ) . $p( 'p', 'Checklists for sellers and buyers, and the next filing dates.' ) . $p( 'btn', array( 'Read the guides' => 'guides' ) ),
				)
			)
		)
		. $ask( 'enquiry', 'Not sure where to start?', 'Call me back' ),
	);

	$pages['deal-support'] = array(
		'Deal support',
		'publish',
		syl_block_banner( 'Deal support, from first offer to signing', 'A neutral person in the middle, so talks keep moving and the papers match what was agreed.' )
		. $p( 'h2', 'What we help with' )
		. syl_block_columns(
			array(
				$p( 'h3', 'Talks' ) . $p( 'p', 'We carry questions, offers and counter-offers between both sides and write down what is agreed.' ),
				$p( 'h3', 'Checks' ) . $p( 'p', 'A due diligence list covering accounts, tax, licences, contracts, staff, loans and disputes.' ),
				$p( 'h3', 'Papers' ) . $p( 'p', 'Term sheet, then a share purchase agreement or a business transfer agreement, drafted by a lawyer.' ),
			)
		)
		. $p( 'h2', 'How a deal usually runs' )
		. syl_block_group(
			'syl-steps-list',
			syl_block_columns(
				array(
					$p( 'h3', 'Term sheet' ) . $p( 'p', 'Price, what is included and how it is paid, on one or two pages.' ),
					$p( 'h3', 'Due diligence' ) . $p( 'p', 'The buyer and their CA check the documents in the private deal room.' ),
					$p( 'h3', 'Agreement' ) . $p( 'p', 'Lawyers write the final agreement. Both sides read it before anyone signs.' ),
					$p( 'h3', 'Handover' ) . $p( 'p', 'The buyer pays the seller directly, and the transfer filings begin.' ),
				)
			)
		)
		. syl_block_faq(
			array(
				'Share sale or business transfer: what is the difference?' => 'In a share sale the buyer takes over the company itself, with its history and its debts. In a business transfer the buyer takes the business or chosen assets, and the old company stays with the seller. Tax and paperwork differ, so ask a CA and a lawyer which one fits.',
				'Does Business Deal Karo hold the money?' => 'No. The buyer pays the seller directly. If both sides want the money held until conditions are met, a bank or lawyer can set up an escrow account.',
				'Can I use my own CA or lawyer?' => 'Yes, and we encourage it. We work alongside them.',
			)
		)
		. $ask( 'mediation', 'Talk to an advisor about your deal', 'Call me back' ),
	);

	$pages['compliance'] = array(
		'Compliance',
		'publish',
		syl_block_banner( 'Company filings, done on time', 'After you buy or sell a business, and every year after that.' )
		. syl_block_columns(
			array(
				$p( 'h2', 'After a business changes hands' ) . $p( 'ul', array( 'Change of directors', 'Transfer of shares', 'Change of registered office', 'Updates to GST, bank and licence records' ) ),
				$p( 'h2', 'Every year' ) . $p( 'ul', array( 'Yearly MCA filings: AOC-4, MGT-7, LLP Form 8 and Form 11', 'GST returns', 'TDS payments and statements', 'Income tax returns' ) ),
			)
		)
		. $p( 'h2', 'Next due dates' )
		. $p( 'code', '[syl_due_dates]' )
		. syl_block_faq(
			array(
				'My company did no business this year. Do I still file?' => 'Yes. A registered company or LLP files its yearly MCA forms even with no sales.',
				'What do the filings cost?' => 'It depends on the company and how many filings it needs. Your advisor gives you the fee in writing before any work starts.',
				'We have missed some filings. Can you help?' => 'Yes. Tell us which years are open. We list what is pending and the late fees first, so you can decide.',
			)
		)
		. $ask( 'compliance', 'Get a compliance plan', 'Call me back' ),
	);

	$pages['start-a-company'] = array(
		'Start a company',
		'publish',
		syl_block_banner( 'Start your company', 'Registration, startup recognition and trademarks, with an advisor to ask.' )
		. $p( 'h2', 'Which type fits you?' )
		. syl_block_group(
			'syl-cards',
			syl_block_columns(
				array(
					$p( 'h3', 'Private limited' ) . $p( 'p', 'For founders who plan to bring in partners or investors.' ) . $p( 'ul', array( 'At least 2 shareholders and 2 directors', 'Can issue shares to investors', 'Yearly audit and MCA filings' ) ),
					$p( 'h3', 'LLP' ) . $p( 'p', 'For partners who run a business or practice together.' ) . $p( 'ul', array( 'At least 2 partners', 'Run by an LLP agreement', 'Audit needed only above set limits' ) ),
					$p( 'h3', 'One Person Company' ) . $p( 'p', 'For one owner who wants a separate legal company.' ) . $p( 'ul', array( 'One shareholder and one nominee', 'Can become a private limited later', 'Yearly audit and MCA filings' ) ),
				)
			)
		)
		. $p( 'h2', 'What we can do for you' )
		. $p( 'ul', array( 'Name, digital signatures, incorporation papers, PAN and TAN', 'Help with DPIIT startup recognition', 'Trademark search and application', 'GST registration and the first filings' ) )
		. syl_block_faq(
			array(
				'What do I need to begin?' => 'PAN, Aadhaar, a photo and proof of address for each director or partner, and proof of the office address. Your advisor sends you the full list.',
				'Can I work from my home address?' => 'Yes. A home address can be the registered office if you have proof of address and the owner’s consent.',
				'Is registration certain?' => 'No one can promise it. The Registrar of Companies decides. We check the name and papers first, to avoid the common reasons for refusal.',
			)
		)
		. $ask( 'startup', 'Start my company', 'Call me back' ),
	);

	$pages['pricing'] = array(
		'Pricing',
		'publish',
		syl_block_banner( 'Clear fees, before you pay', 'Searching and signing up are free. Any fee is shown before you pay it.' )
		. $p( 'h2', 'Listing a business' )
		. $p( 'code', '[syl_pricing]' )
		. $p( 'h2', 'Buyers' )
		. $p( 'p', 'Searching, saving a search, asking for details and signing an NDA are free.' )
		. $p( 'h2', 'Deal support, filings and registration' )
		. $p( 'p', 'These depend on your business. An advisor tells you the fee and what it includes in writing. Work starts only after you agree.' )
		. $p( 'btn', array( 'List my business' => 'sell-your-business', 'Ask for a quote' => 'contact' ) ),
	);

	$pages['guides'] = array(
		'Guides',
		'publish',
		syl_block_banner( 'Guides for buyers, sellers and founders', 'Short checklists in plain words.' )
		. $p( 'h2', 'Before you sell' )
		. $p( 'ul', array( 'Get accounts for the last 3 years signed by a CA.', 'File any pending GST and income tax returns.', 'Move licences and registrations into the business’s name.', 'Ask your landlord in writing if the lease can pass to a buyer.', 'List every loan, claim and dispute on one page.', 'Train someone to run the business for a month without you.' ) )
		. $p( 'btn', array( 'List my business' => 'sell-your-business' ) )
		. $p( 'h2', 'Before you buy' )
		. $p( 'ul', array( 'Ask why the owner is selling, and check the answer against the papers.', 'Match the sales in the accounts with GST returns and bank statements.', 'Look at how much of the sales comes from one customer.', 'Read the lease, the main contracts and the licences, and check they can pass to you.', 'Ask about loans, unpaid tax, staff dues and court cases.', 'Have your own CA and lawyer check everything before you pay.' ) )
		. $p( 'btn', array( 'Browse businesses' => 'buy-a-business' ) )
		. $p( 'h2', 'Next filing dates' )
		. $p( 'code', '[syl_due_dates]' )
		. $p( 'h2', 'Words you will meet' )
		. syl_block_faq_plain(
			array(
				'NDA' => 'A non-disclosure agreement: a signed promise to keep what you are shown private.',
				'Due diligence' => 'The buyer’s checks on a business before paying: accounts, tax, contracts, staff and disputes.',
				'Term sheet' => 'A short paper with the main points of a deal. The full agreement comes later.',
				'Stake' => 'The share of a business on offer. 100% means the whole business.',
				'Escrow' => 'Money held by a bank or lawyer until both sides have done what they agreed.',
			)
		),
	);

	$pages['about'] = array(
		'About us',
		'publish',
		syl_block_banner( 'About Business Deal Karo', 'We want India to be the easiest place to start, grow and exit a business.' )
		. $p( 'code', '[syl_note]Add your own story, team names, photos and qualifications here. Real photos of your team and office build trust. Only people who can edit the page see this note.[/syl_note]' )
		. $p( 'h2', 'What we do' )
		. $p( 'p', 'Owners often have no safe way to say a business is for sale, and buyers struggle to find real ones. Business Deal Karo brings them together, keeps names private until an NDA is signed, and helps with the papers.' )
		. $p( 'h2', 'How we work' )
		. syl_block_columns(
			array(
				$p( 'h3', 'Private first' ) . $p( 'p', 'A buyer sees the business name only after the owner approves them and they sign the NDA.' ),
				$p( 'h3', 'Checked by people' ) . $p( 'p', 'Our team reviews every listing before it goes live.' ),
				$p( 'h3', 'Plain about limits' ) . $p( 'p', 'We do not guarantee a sale, a buyer or a price, and we never hold the money for the business.' ),
			)
		)
		. $p( 'h2', 'Company details' )
		. $p( 'code', '[syl_company_details show="name,cin,address,gstin,phone,email"]' )
		. $p( 'btn', array( 'Contact us' => 'contact' ) ),
	);

	$pages['privacy'] = array(
		'Privacy policy',
		'draft',
		syl_block_banner( 'Privacy policy', 'What we collect, why, who sees it and how to have it deleted.' )
		. $legal
		. $p( 'p', 'This website is run by [syl_name]. In this policy “we” means that company.' )
		. $p( 'h2', 'What we collect' )
		. $p( 'ul', array( 'Your name, mobile number, email and city when you sign up or ask for a call.', 'If you sell: details of your business, its figures and any documents you upload.', 'If you buy: your budget, interests and the details you give in a request.', 'When you sign an NDA: your name, the date and time, your IP address and your browser.', 'The page or advertisement that brought you here, kept in a cookie for up to 90 days.' ) )
		. $p( 'h2', 'Why we use it' )
		. $p( 'ul', array( 'To run your account, your listings and your requests.', 'To call you about what you asked for.', 'To keep a record of NDAs, offers and payments.', 'To send WhatsApp, SMS or email updates, only if you ticked those boxes.' ) )
		. $p( 'h2', 'Who sees it' )
		. $p( 'ul', array( 'Our staff who work on your account.', 'Private business details: only buyers the owner has approved and who have signed the NDA.', 'Companies that run payments, messages and hosting for us, only for that work.', 'Authorities, where the law requires it.' ) )
		. $p( 'p', 'We do not sell your personal data. Uploaded financial documents are stored encrypted.' )
		. $p( 'h2', 'How long we keep it' )
		. $p( 'p', 'As long as your account is open, and after that only for as long as the law or an open deal needs it.' )
		. $p( 'h2', 'Your choices' )
		. $p( 'p', 'You can correct your details, ask for a copy of your data, withdraw your consent and ask us to delete your account. Log in and open Privacy in your dashboard, or write to the grievance officer.' )
		. $p( 'h2', 'Complaints' )
		. $p( 'code', '[syl_company_details show="name,address,email,grievance"]' ),
	);

	$pages['terms'] = array(
		'Terms of use',
		'draft',
		syl_block_banner( 'Terms of use', 'The rules for using this website.' )
		. $legal
		. $p( 'p', 'This website is run by [syl_name]. By using it you agree to these terms.' )
		. $p( 'h2', 'What this website does' )
		. $p( 'p', 'It lets owners list a business and buyers ask about it. We are not the buyer, the seller or a party to the sale.' )
		. $p( 'h2', 'If you sell' )
		. $p( 'ul', array( 'You own the business or have the owners’ permission to sell it.', 'What you tell us is true and complete, and you keep it up to date.', 'We may refuse, edit or remove a listing.' ) )
		. $p( 'h2', 'If you buy' )
		. $p( 'ul', array( 'You use private details only to decide about the purchase, as the NDA says.', 'You do not contact the business, its staff or its customers directly.', 'You make your own checks, with your own advisers, before you pay.' ) )
		. $p( 'h2', 'Not offered here' )
		. $p( 'p', 'Shares of companies listed on a stock exchange are not offered on this website.' )
		. $p( 'h2', 'Fees' )
		. $p( 'p', 'Our fees are shown before you pay. See ' . $link( 'refunds', 'refunds and cancellation' ) . '. The buyer pays the seller directly for the business.' )
		. $p( 'h2', 'No guarantee' )
		. $p( 'p', 'We review listings, but we do not audit them. We do not guarantee any listing, buyer, seller, price or sale.' )
		. $p( 'h2', 'Law' )
		. $p( 'p', 'The laws of India apply.' )
		. $p( 'code', '[syl_company_details show="name,address,email,grievance"]' ),
	);

	$pages['disclaimer'] = array(
		'Disclaimer',
		'draft',
		syl_block_banner( 'Disclaimer', 'Please read this before you act on anything here.' )
		. $legal
		. $p( 'ul', array( 'Information in a listing comes from the seller and has not been audited.', 'We do not guarantee any listing, buyer, seller, price or sale.', 'The tools, guides and dates on this website are general information, not legal, tax or investment advice.', 'Filing dates can change. Check with an adviser or the official website.', 'Shares of listed companies are not offered here.' ) )
		. $p( 'p', 'Ask your own CA, company secretary or lawyer before you buy, sell or sign.' ),
	);

	$pages['refunds'] = array(
		'Refunds and cancellation',
		'draft',
		syl_block_banner( 'Refunds and cancellation', 'When you get the listing fee back.' )
		. $p( 'code', '[syl_note]You must decide these rules yourself. The text below is only a suggestion. Change it to what you will really do, then ask your lawyer to check it. Only people who can edit the page see this note.[/syl_note]' )
		. $p( 'ul', array( 'If we do not accept your listing, we refund the listing fee.', 'If you cancel before your listing goes live, we refund the listing fee.', 'Once a listing is live, the fee is not refunded, because the service has been given.', 'If you are charged twice by mistake, we refund the extra payment.' ) )
		. $p( 'p', 'To ask for a refund, write to us with your order number. Refunds go back to the way you paid.' )
		. $p( 'code', '[syl_company_details show="name,email,phone,grievance"]' ),
	);

	return $pages;
}

/**
 * Terms explained, without the "Common questions" heading.
 *
 * @param array $faq Word => meaning.
 * @return string
 */
function syl_block_faq_plain( array $faq ) {
	return str_replace( syl_block( 'h2', 'Common questions' ), '', syl_block_faq( $faq ) );
}

/**
 * New content for the Contact page.
 *
 * @return string
 */
function syl_contact_content() {
	return syl_block_banner( 'Talk to an advisor', 'Leave your number and we will call you back.' )
		. syl_block_group(
			'syl-contact',
			syl_block_columns(
				array(
					syl_block( 'code', '[syl_lead_form type="enquiry"]' ),
					syl_block( 'h2', 'Business Deal Karo' ) . syl_block( 'code', '[syl_company_details show="name,address,phone,email,cin,gstin,grievance"]' )
					. syl_block( 'h3', 'Looking for something else?' )
					. syl_block( 'ul', array( '<a href="' . esc_url( syl_path( 'buy-a-business' ) ) . '">Businesses for sale</a>', '<a href="' . esc_url( syl_path( 'sell-your-business' ) ) . '">List your business</a>', '<a href="' . esc_url( syl_path( 'guides' ) ) . '">Guides and filing dates</a>' ) ),
				)
			)
		);
}

/**
 * Pages of the list above that do not exist yet.
 *
 * @return array slug => title
 */
function syl_missing_site_pages() {
	$missing = array();
	foreach ( syl_site_pages() as $slug => $page ) {
		if ( ! get_page_by_path( $slug ) ) {
			$missing[ $slug ] = $page[0];
		}
	}
	return $missing;
}

/**
 * Create the missing pages. Existing pages are never changed, except a Contact page that still has
 * exactly the content this plugin gave it.
 *
 * @return int How many were created.
 */
function syl_create_site_pages() {
	$made = 0;
	foreach ( syl_site_pages() as $slug => $page ) {
		if ( get_page_by_path( $slug ) ) {
			continue;
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => $page[1],
					'post_title'   => $page[0],
					'post_name'    => $slug,
					'post_content' => trim( $page[2] ),
				)
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		++$made;
		if ( 'privacy' === $slug && 'publish' !== get_post_status( (int) get_option( 'wp_page_for_privacy_policy' ) ) ) {
			update_option( 'wp_page_for_privacy_policy', $id );
		}
	}
	$pages   = (array) get_option( 'syl_pages', array() );
	$contact = ! empty( $pages['contact'] ) ? get_post( $pages['contact'] ) : null;
	if ( $contact && ! get_post_meta( $contact->ID, '_elementor_edit_mode', true ) && trim( $contact->post_content ) === syl_page_definitions()['contact'][1] ) {
		wp_update_post( wp_slash( array( 'ID' => $contact->ID, 'post_content' => trim( syl_contact_content() ) ) ) );
	}
	return $made;
}

/* ---------------------------------------------------------------- admin */

/**
 * Card in Settings → Pages with the button.
 */
function syl_render_site_pages_card() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$made    = isset( $_GET['syl_made'] ) ? absint( $_GET['syl_made'] ) : -1;
	$missing = syl_missing_site_pages();
	if ( $made >= 0 ) {
		echo '<div class="notice notice-success inline"><p>' . esc_html( sprintf( /* translators: %d: number of pages */ __( 'Added %d pages. Open Pages to read and edit them. The legal pages are drafts: have them checked, then publish them.', 'settle-y-lyf' ), $made ) ) . '</p></div>';
	}
	if ( ! $missing ) {
		return;
	}
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-admin-card">
		<input type="hidden" name="action" value="syl_create_site_pages">
		<?php wp_nonce_field( 'syl_create_site_pages' ); ?>
		<p><strong><?php esc_html_e( 'Add the other pages of the site', 'settle-y-lyf' ); ?></strong></p>
		<p><?php echo esc_html( implode( ', ', $missing ) ); ?></p>
		<p class="description"><?php esc_html_e( 'The text can be edited afterwards. The legal pages are added as drafts. Your existing pages are not replaced.', 'settle-y-lyf' ); ?></p>
		<p><label><input type="checkbox" name="footer" value="1" checked> <?php esc_html_e( 'Show the new footer on every page (untick if you already have your own footer)', 'settle-y-lyf' ); ?></label></p>
		<?php submit_button( __( 'Add these pages', 'settle-y-lyf' ), 'primary', 'submit', false ); ?>
	</form>
	<?php
}

/**
 * The button.
 */
function syl_handle_create_site_pages() {
	check_admin_referer( 'syl_create_site_pages' );
	if ( ! current_user_can( 'syl_manage_settings' ) || ! current_user_can( 'publish_pages' ) ) {
		wp_die( esc_html__( 'You do not have access to that.', 'settle-y-lyf' ) );
	}
	$made = syl_create_site_pages();
	if ( ! empty( $_POST['footer'] ) ) {
		syl_save_settings( array( 'auto_footer' => 1 ) );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=syl-settings&tab=pages&syl_made=' . $made ) );
	exit;
}
add_action( 'admin_post_syl_create_site_pages', 'syl_handle_create_site_pages' );

/**
 * Tell the site owner once that the pages can be added.
 */
function syl_site_pages_notice() {
	$screen = get_current_screen();
	if ( ! current_user_can( 'syl_manage_settings' ) || ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'edit-page' ), true ) || get_page_by_path( 'services' ) ) {
		return;
	}
	echo '<div class="notice notice-info"><p>' . esc_html__( 'Business Deal Karo: the other pages of your site (services, pricing, guides, about, legal) are ready to add.', 'settle-y-lyf' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=syl-settings&tab=pages' ) ) . '">' . esc_html__( 'Add the pages', 'settle-y-lyf' ) . '</a></p></div>';
}
add_action( 'admin_notices', 'syl_site_pages_notice' );

/* ---------------------------------------------------------------- look */

/**
 * Whether this page uses the shared look: the plugin's own account pages, and pages with its banner.
 *
 * @return bool
 */
function syl_has_look() {
	if ( is_tax( array( 'industry', 'business_location' ) ) ) {
		return true;
	}
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		return true;
	}
	$post = is_page() ? get_post() : null;
	if ( ! $post ) {
		return false;
	}
	$pages = (array) get_option( 'syl_pages', array() );
	foreach ( array( 'dashboard', 'register', 'login', 'contact' ) as $key ) {
		if ( ! empty( $pages[ $key ] ) && (int) $pages[ $key ] === $post->ID ) {
			return true;
		}
	}
	return false !== strpos( $post->post_content, 'syl-banner' ) || false !== strpos( (string) get_post_meta( $post->ID, '_elementor_data', true ), 'syl-banner' );
}

/**
 * Styles and body class.
 */
function syl_enqueue_look() {
	$footer = (int) syl_setting( 'auto_footer' );
	$look   = syl_has_look();
	if ( $look || $footer ) {
		wp_enqueue_style( 'syl-font', 'https://fonts.googleapis.com/css2?family=Anek+Latin:wdth,wght@75..125,400..800&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google Fonts.
		wp_enqueue_style( 'syl-look', SYL_URL . 'assets/look.css', $look ? array( 'syl' ) : array(), SYL_VERSION );
	}
}
add_action( 'wp_enqueue_scripts', 'syl_enqueue_look', 21 );

add_filter(
	'body_class',
	function ( $classes ) {
		if ( syl_has_look() ) {
			$classes[] = 'syl-look';
		}
		return $classes;
	}
);

/**
 * Banner on the account pages, which hold only a shortcode.
 *
 * @param string $content Content.
 * @return string
 */
function syl_account_banner( $content ) {
	if ( ! is_page() || ! in_the_loop() || ! is_main_query() || get_post_meta( get_the_ID(), '_elementor_edit_mode', true ) || false !== strpos( $content, 'syl-banner' ) ) {
		return $content;
	}
	$pages = (array) get_option( 'syl_pages', array() );
	$lines = array(
		'register'  => array( __( 'Create your free account', 'settle-y-lyf' ), __( 'One account to sell, to buy or to run a company. You get a named advisor.', 'settle-y-lyf' ) ),
		'login'     => array( __( 'Log in', 'settle-y-lyf' ), __( 'Open your listings, requests and deal rooms.', 'settle-y-lyf' ) ),
		'dashboard' => array( __( 'My dashboard', 'settle-y-lyf' ), '' ),
		'contact'   => array( __( 'Talk to an advisor', 'settle-y-lyf' ), __( 'Leave your number and we will call you back.', 'settle-y-lyf' ) ),
	);
	foreach ( $lines as $key => $line ) {
		if ( ! empty( $pages[ $key ] ) && (int) $pages[ $key ] === get_the_ID() ) {
			return '<div class="wp-block-group syl-banner syl-banner--' . esc_attr( $key ) . '"><h1>' . esc_html( $line[0] ) . '</h1>' . ( $line[1] ? '<p>' . esc_html( $line[1] ) . '</p>' : '' ) . '</div>' . $content;
		}
	}
	return $content;
}
add_filter( 'the_content', 'syl_account_banner', 30 );

/* ---------------------------------------------------------------- shortcodes */

add_action(
	'init',
	function () {
		add_shortcode( 'syl_name', 'syl_shortcode_name' );
		add_shortcode( 'syl_note', 'syl_shortcode_note' );
		add_shortcode( 'syl_due_dates', 'syl_shortcode_due_dates' );
		add_shortcode( 'syl_footer', 'syl_shortcode_footer' );
	}
);

/**
 * [syl_name] The registered company name.
 *
 * @return string
 */
function syl_shortcode_name() {
	return esc_html( syl_setting( 'company_name' ) );
}

/**
 * [syl_note]…[/syl_note] A note only people who can edit the page see.
 *
 * @param array  $atts    Attributes.
 * @param string $content Text.
 * @return string
 */
function syl_shortcode_note( $atts, $content = '' ) {
	return current_user_can( 'edit_pages' ) ? '<p class="syl-note">' . esc_html( $content ) . '</p>' : '';
}

/**
 * The usual filing dates in a period.
 *
 * @param DateTimeImmutable $from First day.
 * @param int               $days Length.
 * @return array[] date (Y-m-d), kind, text
 */
function syl_due_dates( DateTimeImmutable $from, $days = 100 ) {
	$to   = $from->modify( "+$days days" );
	$out  = array();
	$add  = function ( $date, $kind, $text ) use ( &$out, $from, $to ) {
		if ( $date >= $from && $date <= $to ) {
			$out[] = array( $date->format( 'Y-m-d' ), $kind, $text );
		}
	};
	$once = array(
		'01-31' => array( 'tds', __( 'TDS statement for October to December', 'settle-y-lyf' ) ),
		'03-15' => array( 'tax', __( 'Advance tax, last instalment (100%)', 'settle-y-lyf' ) ),
		'04-30' => array( 'tds', __( 'TDS payment for March', 'settle-y-lyf' ) ),
		'05-30' => array( 'mca', __( 'LLP Form 11, annual return', 'settle-y-lyf' ) ),
		'05-31' => array( 'tds', __( 'TDS statement for January to March', 'settle-y-lyf' ) ),
		'06-15' => array( 'tax', __( 'Advance tax, first instalment (15%)', 'settle-y-lyf' ) ),
		'07-31' => array( 'tds', __( 'TDS statement for April to June', 'settle-y-lyf' ) ),
		'09-15' => array( 'tax', __( 'Advance tax, second instalment (45%)', 'settle-y-lyf' ) ),
		'09-30' => array( 'mca', __( 'Last day for the yearly general meeting (AGM)', 'settle-y-lyf' ) ),
		'10-30' => array( 'mca', __( 'AOC-4 if the AGM was on 30 September; LLP Form 8', 'settle-y-lyf' ) ),
		'10-31' => array( 'tds', __( 'TDS statement for July to September', 'settle-y-lyf' ) ),
		'11-29' => array( 'mca', __( 'MGT-7 or MGT-7A if the AGM was on 30 September', 'settle-y-lyf' ) ),
		'12-15' => array( 'tax', __( 'Advance tax, third instalment (75%)', 'settle-y-lyf' ) ),
		'12-31' => array( 'gst', __( 'GSTR-9, yearly GST return', 'settle-y-lyf' ) ),
	);
	for ( $year = (int) $from->format( 'Y' ); $year <= (int) $to->format( 'Y' ); $year++ ) {
		foreach ( $once as $day => $item ) {
			$add( $from->setDate( $year, (int) substr( $day, 0, 2 ), (int) substr( $day, 3 ) ), $item[0], $item[1] );
		}
		for ( $month = 1; $month <= 12; $month++ ) {
			$last = wp_date( 'F', $from->setDate( $year, $month, 1 )->modify( '-1 month' )->setTime( 12, 0 )->getTimestamp() );
			if ( 4 !== $month ) {
				/* translators: %s: month */
				$add( $from->setDate( $year, $month, 7 ), 'tds', sprintf( __( 'TDS payment for %s', 'settle-y-lyf' ), $last ) );
			}
			/* translators: %s: month */
			$add( $from->setDate( $year, $month, 11 ), 'gst', sprintf( __( 'GSTR-1 for %s, monthly filers', 'settle-y-lyf' ), $last ) );
			/* translators: %s: month */
			$add( $from->setDate( $year, $month, 20 ), 'gst', sprintf( __( 'GSTR-3B for %s, monthly filers', 'settle-y-lyf' ), $last ) );
		}
	}
	sort( $out );
	return $out;
}

/**
 * [syl_due_dates] The next filing dates, with buttons for GST, TDS, income tax and company filings.
 *
 * @return string
 */
function syl_shortcode_due_dates() {
	syl_use_assets();
	$kinds = array(
		''    => __( 'All', 'settle-y-lyf' ),
		'gst' => __( 'GST', 'settle-y-lyf' ),
		'tds' => __( 'TDS', 'settle-y-lyf' ),
		'tax' => __( 'Income tax', 'settle-y-lyf' ),
		'mca' => __( 'Company and LLP', 'settle-y-lyf' ),
	);
	$today = new DateTimeImmutable( 'today', wp_timezone() );
	$html  = '<div class="syl syl-dates"><p class="syl-dates__pick" hidden>';
	foreach ( $kinds as $kind => $label ) {
		$html .= '<button type="button" data-kind="' . esc_attr( $kind ) . '" aria-pressed="' . ( $kind ? 'false' : 'true' ) . '">' . esc_html( $label ) . '</button>';
	}
	$html .= '</p><ul>';
	$count = array( '' => 0 );
	foreach ( syl_due_dates( $today, 400 ) as $row ) {
		list( $date, $kind, $text ) = $row;
		$count[ $kind ]             = isset( $count[ $kind ] ) ? $count[ $kind ] + 1 : 1;
		++$count[''];
		if ( $count[''] > 8 && $count[ $kind ] > 6 ) {
			continue;
		}
		$day   = new DateTimeImmutable( $date, wp_timezone() );
		$left  = (int) $today->diff( $day )->days;
		/* translators: %d: days */
		$when  = 0 === $left ? __( 'Today', 'settle-y-lyf' ) : ( 1 === $left ? __( 'Tomorrow', 'settle-y-lyf' ) : sprintf( __( 'In %d days', 'settle-y-lyf' ), $left ) );
		$html .= '<li data-kind="' . esc_attr( $kind ) . '"' . ( $count[''] > 8 ? ' hidden' : '' ) . '><time datetime="' . esc_attr( $date ) . '">' . esc_html( wp_date( 'j M Y', $day->setTime( 12, 0 )->getTimestamp() ) ) . '</time><span>' . esc_html( $text ) . '</span><b>' . esc_html( $kinds[ $kind ] ) . '</b><em>' . esc_html( $when ) . '</em></li>';
	}
	return $html . '</ul><p class="syl-small">' . esc_html__( 'These are the usual dates. The government often extends them, and some depend on your turnover or the date of your AGM. Check with an advisor before you rely on one.', 'settle-y-lyf' ) . '</p></div>';
}

/**
 * [syl_footer] Links and company details for the bottom of every page. Only published pages are linked.
 *
 * @return string
 */
function syl_shortcode_footer() {
	$groups = array(
		__( 'Buy and sell', 'settle-y-lyf' ) => array( 'buy-a-business', 'sell-your-business', 'pricing', 'guides' ),
		__( 'Services', 'settle-y-lyf' )     => array( 'deal-support', 'compliance', 'start-a-company' ),
		__( 'Company', 'settle-y-lyf' )      => array( 'about', 'contact', 'privacy', 'terms', 'disclaimer', 'refunds' ),
	);
	$html   = '<div class="syl-footer"><div class="syl-footer__in"><div class="syl-footer__who"><p class="syl-footer__name"><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( syl_setting( 'brand_name' ) ) . '</a></p>' . syl_shortcode_company( array( 'show' => 'name,cin,address,phone,email,gstin,grievance' ) ) . '</div>';
	foreach ( $groups as $title => $slugs ) {
		$links = '';
		foreach ( $slugs as $slug ) {
			$page = get_page_by_path( $slug );
			if ( $page && 'publish' === $page->post_status ) {
				$links .= '<li><a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( get_the_title( $page ) ) . '</a></li>';
			}
		}
		if ( $links ) {
			$html .= '<nav aria-label="' . esc_attr( $title ) . '"><p>' . esc_html( $title ) . '</p><ul>' . $links . '</ul></nav>';
		}
	}
	return $html . '</div><p class="syl-footer__end">' . esc_html( sprintf( /* translators: 1: year, 2: business name */ __( '© %1$s %2$s. We do not guarantee any listing, buyer or price.', 'settle-y-lyf' ), wp_date( 'Y' ), syl_setting( 'brand_name' ) ) ) . '</p></div>';
}

/**
 * The header on every page, when switched on. Skipped on a page that has the same header pasted into it.
 */
function syl_print_header() {
	if ( ! syl_setting( 'auto_header' ) || is_admin() ) {
		return;
	}
	$post = is_singular() ? get_post() : null;
	if ( $post && false !== strpos( $post->post_content . get_post_meta( $post->ID, '_elementor_data', true ), 'syl-hd-menu' ) ) {
		return;
	}
	echo '<style>#site-header,.site-header,header.wp-block-template-part{display:none}.syl-header-auto{position:sticky;top:var(--wp-admin--admin-bar--height,0px);z-index:99}@media(max-width:600px){.syl-header-auto{top:0}}</style><header class="syl-header-auto">';
	readfile( SYL_PATH . 'templates/site-header.html' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- a file of this plugin.
	echo '</header>';
}
add_action( 'wp_body_open', 'syl_print_header', 5 );

/**
 * The footer on every page, when switched on.
 */
function syl_print_footer() {
	if ( ! syl_setting( 'auto_footer' ) || is_admin() || ( class_exists( '\Elementor\Plugin' ) && isset( $_GET['elementor-preview'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	echo '<style>#site-footer,.site-footer,footer.wp-block-template-part{display:none}</style><div class="syl-footer-auto">' . syl_shortcode_footer() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the function.
}
add_action( 'wp_footer', 'syl_print_footer', 1 );
