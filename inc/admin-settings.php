<?php
/**
 * WordPress Admin Settings: Bookings/Accounting Ledger, Stripe/AI/WhatsApp Config, Instructional Video Guides
 *
 * @package MDV_Safety_Training
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function() {
	add_menu_page(
		__( 'Safety Platform', 'mdv-safety' ),
		__( 'Safety Platform', 'mdv-safety' ),
		'manage_options',
		'mdv-safety-platform',
		'mdv_render_admin_bookings_page',
		'dashicons-clipboard',
		26
	);

	add_submenu_page(
		'mdv-safety-platform',
		__( 'Bookings & Accounting', 'mdv-safety' ),
		__( 'Bookings & Accounting', 'mdv-safety' ),
		'manage_options',
		'mdv-safety-platform',
		'mdv_render_admin_bookings_page'
	);

	add_submenu_page(
		'mdv-safety-platform',
		__( 'Stripe, WhatsApp & AI Settings', 'mdv-safety' ),
		__( 'Platform Settings', 'mdv-safety' ),
		'manage_options',
		'mdv-safety-settings',
		'mdv_render_admin_settings_page'
	);

	add_submenu_page(
		'mdv-safety-platform',
		__( 'Video Guides & Elementor Help', 'mdv-safety' ),
		__( 'Video Guides', 'mdv-safety' ),
		'manage_options',
		'mdv-safety-guides',
		'mdv_render_admin_guides_page'
	);
} );

function mdv_render_admin_bookings_page() {
	global $wpdb;
	$rows       = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}mdv_bookings ORDER BY created_at DESC LIMIT 100", ARRAY_A );
	$export_url = wp_nonce_url( admin_url( 'admin.php?page=mdv-safety-platform&mdv_export_csv=1' ), 'mdv_export_accounting' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Course Bookings, Fiscal Receipts & Stripe Accounting Ledger', 'mdv-safety' ); ?></h1>
		<p><a href="<?php echo esc_url( $export_url ); ?>" class="button button-primary"><?php esc_html_e( 'Export Accounting CSV (Stripe & VAT)', 'mdv-safety' ); ?></a></p>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Receipt No', 'mdv-safety' ); ?></th>
					<th><?php esc_html_e( 'Date', 'mdv-safety' ); ?></th>
					<th><?php esc_html_e( 'Course', 'mdv-safety' ); ?></th>
					<th><?php esc_html_e( 'Session', 'mdv-safety' ); ?></th>
					<th><?php esc_html_e( 'Participants', 'mdv-safety' ); ?></th>
					<th><?php esc_html_e( 'Customer', 'mdv-safety' ); ?></th>
					<th><?php esc_html_e( 'Method', 'mdv-safety' ); ?></th>
					<th><?php esc_html_e( 'Subtotal', 'mdv-safety' ); ?></th>
					<th><?php esc_html_e( 'VAT', 'mdv-safety' ); ?></th>
					<th><?php esc_html_e( 'Total', 'mdv-safety' ); ?></th>
					<th><?php esc_html_e( 'Status', 'mdv-safety' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr><td colspan="11"><?php esc_html_e( 'No bookings recorded yet.', 'mdv-safety' ); ?></td></tr>
				<?php else :
					foreach ( $rows as $r ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $r['receipt_number'] ); ?></strong></td>
							<td><?php echo esc_html( $r['created_at'] ); ?></td>
							<td><?php echo esc_html( $r['course_title'] ); ?></td>
							<td><?php echo esc_html( $r['session_label'] ); ?></td>
							<td><?php echo intval( $r['participants'] ?? 1 ); ?></td>
							<td><?php echo esc_html( $r['customer_name'] ); ?><br><small><?php echo esc_html( $r['customer_email'] ); ?></small></td>
							<td><?php echo esc_html( $r['payment_method'] ); ?></td>
							<td>&euro;<?php echo esc_html( $r['subtotal'] ); ?></td>
							<td>&euro;<?php echo esc_html( $r['vat_amount'] ); ?></td>
							<td><strong>&euro;<?php echo esc_html( $r['total_amount'] ); ?></strong></td>
							<td><?php echo esc_html( strtoupper( $r['status'] ) ); ?></td>
						</tr>
					<?php endforeach;
				endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}

function mdv_render_admin_settings_page() {
	if ( isset( $_POST['mdv_save_settings'] ) && check_admin_referer( 'mdv_settings_nonce' ) ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'mdv-safety' ) );
		}

		$plain_keys = array(
			'mdv_stripe_publishable_key',
			'mdv_vat_rate',
			'mdv_currency',
			'mdv_company_legal_name',
			'mdv_company_vat',
			'mdv_whatsapp_number',
		);
		foreach ( $plain_keys as $k ) {
			if ( isset( $_POST[ $k ] ) ) {
				update_option( $k, sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) );
			}
		}

		// Secret keys are only updated when a new non-empty value is submitted (never echoed in HTML).
		foreach ( array( 'mdv_stripe_secret_key', 'mdv_gemini_api_key' ) as $secret_key ) {
			if ( isset( $_POST[ $secret_key ] ) ) {
				$val = trim( sanitize_text_field( wp_unslash( $_POST[ $secret_key ] ) ) );
				if ( '' !== $val ) {
					update_option( $secret_key, $val );
				}
			}
		}

		echo '<div class="notice notice-success"><p>' . esc_html__( 'Settings saved.', 'mdv-safety' ) . '</p></div>';
	}

	$has_stripe_sk = ! empty( get_option( 'mdv_stripe_secret_key', '' ) );
	$has_gemini    = ! empty( get_option( 'mdv_gemini_api_key', '' ) );
	$currency      = get_option( 'mdv_currency', 'EUR' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Platform Settings (Stripe, Fiscal Receipts, WhatsApp & AI)', 'mdv-safety' ); ?></h1>
		<form method="post">
			<?php wp_nonce_field( 'mdv_settings_nonce' ); ?>
			<table class="form-table">
				<tr><th>Stripe Publishable Key</th><td><input type="text" name="mdv_stripe_publishable_key" value="<?php echo esc_attr( get_option( 'mdv_stripe_publishable_key', '' ) ); ?>" class="regular-text"></td></tr>
				<tr>
					<th>Stripe Secret Key</th>
					<td>
						<input type="password" name="mdv_stripe_secret_key" value="" autocomplete="new-password" placeholder="<?php echo $has_stripe_sk ? esc_attr__( 'Saved (enter new key to replace)', 'mdv-safety' ) : 'sk_live_...'; ?>" class="regular-text">
					</td>
				</tr>
				<tr>
					<th>Currency</th>
					<td>
						<select name="mdv_currency">
							<option value="EUR" <?php selected( $currency, 'EUR' ); ?>>EUR (&euro;)</option>
							<option value="GBP" <?php selected( $currency, 'GBP' ); ?>>GBP (&pound;)</option>
							<option value="USD" <?php selected( $currency, 'USD' ); ?>>USD ($)</option>
						</select>
					</td>
				</tr>
				<tr><th>VAT Rate (%)</th><td><input type="number" step="0.1" name="mdv_vat_rate" value="<?php echo esc_attr( get_option( 'mdv_vat_rate', '18' ) ); ?>" class="small-text"></td></tr>
				<tr><th>Company Legal Name</th><td><input type="text" name="mdv_company_legal_name" value="<?php echo esc_attr( get_option( 'mdv_company_legal_name', 'I&G Training Academy' ) ); ?>" class="regular-text"></td></tr>
				<tr><th>Company VAT Number</th><td><input type="text" name="mdv_company_vat" value="<?php echo esc_attr( get_option( 'mdv_company_vat', 'MT-28491022' ) ); ?>" class="regular-text"></td></tr>
				<tr><th>WhatsApp Number (with country code)</th><td><input type="text" name="mdv_whatsapp_number" value="<?php echo esc_attr( get_option( 'mdv_whatsapp_number', '35699764900' ) ); ?>" class="regular-text"></td></tr>
				<tr>
					<th>AI Chatbot API Key (Optional Gemini)</th>
					<td>
						<input type="password" name="mdv_gemini_api_key" value="" autocomplete="new-password" placeholder="<?php echo $has_gemini ? esc_attr__( 'Saved (enter new key to replace)', 'mdv-safety' ) : 'AIza...'; ?>" class="regular-text">
					</td>
				</tr>
			</table>
			<p><button type="submit" name="mdv_save_settings" class="button button-primary"><?php esc_html_e( 'Save Platform Settings', 'mdv-safety' ); ?></button></p>
		</form>
	</div>
	<?php
}

function mdv_render_admin_guides_page() {
	?>
	<div class="wrap" style="max-width:920px;">
		<h1><?php esc_html_e( 'Website Management & Elementor Instructional Guides', 'mdv-safety' ); ?></h1>
		<div style="background:#fff;border:1px solid #ccd0d4;padding:20px;border-radius:6px;margin-top:16px;">
			<h2>1. Editing Any Text or Image with Elementor</h2>
			<p>Go to <strong>Pages &rarr; All Pages</strong>, hover over <strong>Home</strong> (or any page), and click <strong>Edit with Elementor</strong>. Click any headline, paragraph, course section, or image to update text and swap images directly from the WordPress Media Library.</p>
			<h2>2. Adding Face-to-Face, Live Online, or Pre-Recorded Courses</h2>
			<p>Go to <strong>Safety Courses &rarr; Add New</strong>. Choose the Course Delivery Type, set the Euro price, enter available dates/locations, or paste pre-recorded video URLs and quiz questions in the course details box.</p>
			<h2>3. Exporting Accounting & Stripe Invoices</h2>
			<p>Visit <strong>Safety Platform &rarr; Bookings &amp; Accounting</strong> and click <strong>Export Accounting CSV</strong> to download VAT-ready reconciliation records for your accountant.</p>
		</div>
	</div>
	<?php
}
