<?php
/**
 * Dedicated Blog Free Tools:
 * - 3-Tool Navigation Bar (mwib_render_tools_nav)
 * - Kalkulator PPN 11%, DPP Nilai Lain & PPh ([mw_tax_calculator])
 * - Contoh & Generator Kwitansi Resmi ([mw_receipt_generator])
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Render clean 3-tool switcher bar across all 3 dedicated blog tool pages.
 */
function mwib_render_tools_nav( string $active = '' ): string {
	$tabs = array(
		'tax'     => array(
			'label' => __( 'Kalkulator PPN & PPh', 'mw-invoice-blog' ),
			'url'   => home_url( '/kalkulator-ppn-pph/' ),
		),
		'invoice' => array(
			'label' => __( 'Generator Invoice Gratis', 'mw-invoice-blog' ),
			'url'   => home_url( '/generator-invoice-gratis/' ),
		),
		'receipt' => array(
			'label' => __( 'Contoh & Generator Kwitansi', 'mw-invoice-blog' ),
			'url'   => home_url( '/contoh-kwitansi/' ),
		),
	);

	$html = '<nav class="mwib-tools-nav" aria-label="' . esc_attr__( 'Alat Bisnis Gratis', 'mw-invoice-blog' ) . '">';
	foreach ( $tabs as $key => $tab ) {
		$cls   = 'mwib-tool-tab' . ( $active === $key ? ' is-active' : '' );
		$curr  = $active === $key ? ' aria-current="page"' : '';
		$html .= '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $tab['url'] ) . '"' . $curr . '>' . esc_html( $tab['label'] ) . '</a>';
	}
	$html .= '</nav>';
	return $html;
}

/**
 * Enqueue shared JS for Tax Calculator & Receipt Generator.
 */
function mwib_enqueue_tools_js(): void {
	$js_ver = file_exists( MWIB_DIR . '/assets/js/tools-tax-receipt.js' )
		? (string) filemtime( MWIB_DIR . '/assets/js/tools-tax-receipt.js' )
		: MWIB_VERSION;

	wp_enqueue_script(
		'mwib-tools-tax-receipt',
		MWIB_URI . '/assets/js/tools-tax-receipt.js',
		array(),
		$js_ver,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}

/**
 * Render Kalkulator PPN & PPh UI ([mw_tax_calculator]).
 */
function mwib_render_tax_calculator(): string {
	mwib_enqueue_tools_js();
	$reg_url = mwib_parent_url( 'register' );

	ob_start();
	?>
	<div class="mwib-gen-app" id="mwib-tax-app">
		<div class="mwib-gen-grid">
			<div class="mwib-gen-form-col">
				<section class="mwib-gen-card">
					<h2 class="mwib-gen-card-title"><?php esc_html_e( 'Input Nilai Transaksi & Pajak', 'mw-invoice-blog' ); ?></h2>
					<div class="mwib-gen-fields">
						<div class="mwib-field">
							<label for="mwt-dpp"><?php esc_html_e( 'Nilai Transaksi / Subtotal (Rp)', 'mw-invoice-blog' ); ?></label>
							<input id="mwt-dpp" class="mwib-mono-input" type="text" inputmode="numeric" value="10.000.000" autocomplete="off">
						</div>
						<div class="mwib-field">
							<label for="mwt-ppn"><?php esc_html_e( 'Skema PPN', 'mw-invoice-blog' ); ?></label>
							<select id="mwt-ppn">
								<option value="ppn11" selected><?php esc_html_e( 'PPN 11% (Eksklusif — ditambahkan)', 'mw-invoice-blog' ); ?></option>
								<option value="nilai_lain"><?php esc_html_e( 'PPN 12% DPP Nilai Lain 11/12 (PMK 131/2024)', 'mw-invoice-blog' ); ?></option>
								<option value="include11"><?php esc_html_e( 'Sudah Termasuk PPN 11% (Inklusif)', 'mw-invoice-blog' ); ?></option>
								<option value="exempt"><?php esc_html_e( 'Non-PKP / Bebas PPN (0%)', 'mw-invoice-blog' ); ?></option>
							</select>
						</div>
						<div class="mwib-field">
							<label for="mwt-pph"><?php esc_html_e( 'Pemotongan PPh', 'mw-invoice-blog' ); ?></label>
							<select id="mwt-pph">
								<option value="none"><?php esc_html_e( 'Tanpa Potongan PPh', 'mw-invoice-blog' ); ?></option>
								<option value="pph_umkm"><?php esc_html_e( 'PPh Final UMKM PP 55/2022 (0,5%)', 'mw-invoice-blog' ); ?></option>
								<option value="pph23" selected><?php esc_html_e( 'PPh 23 Jasa (2%)', 'mw-invoice-blog' ); ?></option>
								<option value="pph42_2"><?php esc_html_e( 'PPh Final 4(2) Konstruksi (2%)', 'mw-invoice-blog' ); ?></option>
								<option value="pph42_10"><?php esc_html_e( 'PPh Final 4(2) Sewa Tanah/Bangunan (10%)', 'mw-invoice-blog' ); ?></option>
								<option value="pph21"><?php esc_html_e( 'PPh 21 Tenaga Ahli (2,5%)', 'mw-invoice-blog' ); ?></option>
							</select>
						</div>
						<label class="mwib-check-label">
							<input id="mwt-meterai" type="checkbox" checked>
							<span><?php esc_html_e( 'Tambahkan Bea Meterai Elektronik Rp10.000 (transaksi ≥ Rp5 juta)', 'mw-invoice-blog' ); ?></span>
						</label>
					</div>
				</section>
			</div>

			<div class="mwib-gen-preview-col">
				<section class="mwib-gen-card mwib-tax-result-card">
					<div class="mwib-gen-card-head">
						<h2 class="mwib-gen-card-title"><?php esc_html_e( 'Hasil Perhitungan Pajak', 'mw-invoice-blog' ); ?></h2>
						<button type="button" class="mwib-btn mwib-btn-outline mwib-btn-xs" id="mwt-btn-copy" data-mwib-track="tax_copy"><?php esc_html_e( 'Salin Ringkasan', 'mw-invoice-blog' ); ?></button>
					</div>

					<div class="mwib-paper-totals" id="mwt-summary"></div>

					<div class="mwib-paper-terbilang">
						<span><?php esc_html_e( 'Terbilang:', 'mw-invoice-blog' ); ?></span>
						<em id="mwt-terbilang"></em>
					</div>

					<div class="mwib-gen-actions-bar" style="margin-top:16px">
						<a class="mwib-btn mwib-btn-primary mwib-btn-block" href="<?php echo esc_url( mwib_register_utm_url( 'kalkulator_pajak' ) ); ?>" data-mwib-track="cta_tax">
							<?php esc_html_e( 'Jadikan Invoice PDF & Kirim WA Gratis di MW Invoice →', 'mw-invoice-blog' ); ?>
						</a>
						<div class="mwib-gen-actions-row">
							<a class="mwib-btn mwib-btn-outline" id="mwt-btn-wa" href="#" target="_blank" rel="noopener noreferrer" data-mwib-track="tax_wa"><?php esc_html_e( 'Kirim Hasil via WhatsApp', 'mw-invoice-blog' ); ?></a>
							<a class="mwib-btn mwib-btn-outline" href="<?php echo esc_url( home_url( '/generator-invoice-gratis/' ) ); ?>"><?php esc_html_e( 'Buka Generator Invoice', 'mw-invoice-blog' ); ?></a>
						</div>
					</div>
				</section>
			</div>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'mw_tax_calculator', 'mwib_render_tax_calculator' );

/**
 * Render Contoh & Generator Kwitansi Resmi UI ([mw_receipt_generator]).
 */
function mwib_render_receipt_generator(): string {
	mwib_enqueue_tools_js();
	$reg_url      = mwib_parent_url( 'register' );
	$today        = wp_date( 'Y-m-d' );
	$kwt_no       = 'KWT/' . wp_date( 'Y/m' ) . '/0001';
	$sample_logo  = MWIB_URI . '/assets/svg/sample-logo.svg';
	$sample_sign  = MWIB_URI . '/assets/svg/sample-signature.svg';
	$sample_stamp = MWIB_URI . '/assets/svg/sample-stamp.svg';

	ob_start();
	?>
	<div class="mwib-gen-app" id="mwib-receipt-app"
		data-sample-logo="<?php echo esc_url( $sample_logo ); ?>"
		data-sample-sign="<?php echo esc_url( $sample_sign ); ?>"
		data-sample-stamp="<?php echo esc_url( $sample_stamp ); ?>">

		<div class="mwib-gen-status-bar">
			<span class="mwib-gen-badge is-live">
				<span class="mwib-gen-dot" aria-hidden="true"></span>
				<span><?php esc_html_e( 'Generator Kwitansi Resmi · Terbilang Otomatis & PDF Siap Cetak', 'mw-invoice-blog' ); ?></span>
			</span>
			<div class="mwib-gen-top-actions">
				<button type="button" class="mwib-btn mwib-btn-primary" id="mwr-btn-print"><?php esc_html_e( 'Cetak / Unduh PDF', 'mw-invoice-blog' ); ?></button>
			</div>
		</div>

		<div class="mwib-gen-grid">
			<div class="mwib-gen-form-col">
				<section class="mwib-gen-card">
					<h2 class="mwib-gen-card-title"><?php esc_html_e( '1. Detail Kwitansi Pembayaran', 'mw-invoice-blog' ); ?></h2>
					<div class="mwib-gen-fields">
						<div class="mwib-field-row mwib-field-row-3">
							<div class="mwib-field">
								<label for="mwr-number"><?php esc_html_e( 'Nomor Kwitansi', 'mw-invoice-blog' ); ?></label>
								<input id="mwr-number" class="mwib-mono-input" type="text" value="<?php echo esc_attr( $kwt_no ); ?>">
							</div>
							<div class="mwib-field">
								<label for="mwr-city"><?php esc_html_e( 'Kota', 'mw-invoice-blog' ); ?></label>
								<input id="mwr-city" type="text" value="Jakarta">
							</div>
							<div class="mwib-field">
								<label for="mwr-date"><?php esc_html_e( 'Tanggal', 'mw-invoice-blog' ); ?></label>
								<input id="mwr-date" type="date" value="<?php echo esc_attr( $today ); ?>">
							</div>
						</div>
						<div class="mwib-field">
							<label for="mwr-payer"><?php esc_html_e( 'Telah Terima Dari (Pembayar / Klien)', 'mw-invoice-blog' ); ?></label>
							<input id="mwr-payer" type="text" value="PT Klien Maju Bersama">
						</div>
						<div class="mwib-field-row">
							<div class="mwib-field">
								<label for="mwr-amount"><?php esc_html_e( 'Uang Sejumlah (Rp)', 'mw-invoice-blog' ); ?></label>
								<input id="mwr-amount" class="mwib-mono-input" type="text" inputmode="numeric" value="9.157.500" autocomplete="off">
							</div>
							<div class="mwib-field">
								<label for="mwr-method"><?php esc_html_e( 'Metode Pembayaran', 'mw-invoice-blog' ); ?></label>
								<select id="mwr-method">
									<option value="Transfer Bank" selected><?php esc_html_e( 'Transfer Bank', 'mw-invoice-blog' ); ?></option>
									<option value="Tunai / Cash"><?php esc_html_e( 'Tunai / Cash', 'mw-invoice-blog' ); ?></option>
									<option value="QRIS / E-Wallet"><?php esc_html_e( 'QRIS / E-Wallet', 'mw-invoice-blog' ); ?></option>
									<option value="Virtual Account"><?php esc_html_e( 'Virtual Account', 'mw-invoice-blog' ); ?></option>
								</select>
							</div>
						</div>
						<div class="mwib-field">
							<label for="mwr-purpose"><?php esc_html_e( 'Untuk Pembayaran', 'mw-invoice-blog' ); ?></label>
							<textarea id="mwr-purpose" rows="2">Pelunasan Invoice INV/2026/12/0001 — Jasa Pembuatan Website & Maintenance</textarea>
						</div>
					</div>
				</section>

				<section class="mwib-gen-card">
					<h2 class="mwib-gen-card-title"><?php esc_html_e( '2. Penerima, Logo, Tanda Tangan & Stempel', 'mw-invoice-blog' ); ?></h2>
					<div class="mwib-gen-fields">
						<div class="mwib-field-row">
							<div class="mwib-field">
								<label for="mwr-receiver"><?php esc_html_e( 'Nama Perusahaan / Penerima', 'mw-invoice-blog' ); ?></label>
								<input id="mwr-receiver" type="text" value="PT Nusantara Kreatif Digital">
							</div>
							<div class="mwib-field">
								<label for="mwr-signer"><?php esc_html_e( 'Nama Penandatangan', 'mw-invoice-blog' ); ?></label>
								<input id="mwr-signer" type="text" value="Budi Santoso">
							</div>
						</div>
						<div class="mwib-field-row mwib-field-row-3">
							<div class="mwib-field">
								<span class="mwib-field-lbl"><?php esc_html_e( 'Logo Usaha', 'mw-invoice-blog' ); ?></span>
								<label class="mwib-dropzone mwib-dropzone--sm" for="mwr-logo-file">
									<input id="mwr-logo-file" class="mwib-dz-input" type="file" accept="image/png,image/jpeg,image/webp">
									<span class="mwib-dz-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg></span>
									<span class="mwib-dz-text"><strong data-dz-label="mwr-logo-file"><?php esc_html_e( 'Unggah Logo', 'mw-invoice-blog' ); ?></strong><small>PNG / JPG · 2 MB</small></span>
								</label>
								<label class="mwib-mini-check"><input id="mwr-sample-logo" type="checkbox" checked><span><?php esc_html_e( 'Sample Logo', 'mw-invoice-blog' ); ?></span></label>
							</div>
							<div class="mwib-field">
								<span class="mwib-field-lbl"><?php esc_html_e( 'Tanda Tangan', 'mw-invoice-blog' ); ?></span>
								<label class="mwib-dropzone mwib-dropzone--sm" for="mwr-sign-file">
									<input id="mwr-sign-file" class="mwib-dz-input" type="file" accept="image/png,image/jpeg,image/webp">
									<span class="mwib-dz-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg></span>
									<span class="mwib-dz-text"><strong data-dz-label="mwr-sign-file"><?php esc_html_e( 'Unggah TTD', 'mw-invoice-blog' ); ?></strong><small>PNG / JPG · 2 MB</small></span>
								</label>
								<label class="mwib-mini-check"><input id="mwr-sample-sign" type="checkbox" checked><span><?php esc_html_e( 'Sample TTD', 'mw-invoice-blog' ); ?></span></label>
							</div>
							<div class="mwib-field">
								<span class="mwib-field-lbl"><?php esc_html_e( 'Stempel', 'mw-invoice-blog' ); ?></span>
								<label class="mwib-dropzone mwib-dropzone--sm" for="mwr-stamp-file">
									<input id="mwr-stamp-file" class="mwib-dz-input" type="file" accept="image/png,image/jpeg,image/webp">
									<span class="mwib-dz-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg></span>
									<span class="mwib-dz-text"><strong data-dz-label="mwr-stamp-file"><?php esc_html_e( 'Unggah Stempel', 'mw-invoice-blog' ); ?></strong><small>PNG / JPG · 2 MB</small></span>
								</label>
								<label class="mwib-mini-check"><input id="mwr-sample-stamp" type="checkbox" checked><span><?php esc_html_e( 'Sample Stempel', 'mw-invoice-blog' ); ?></span></label>
							</div>
						</div>
						<div class="mwib-upload-alert" id="mwr-upload-alert" role="alert" hidden></div>
						<p class="mwib-sec-note"><?php esc_html_e( 'Proteksi Keamanan 6 Lapis: Hanya PNG/JPG/WEBP asli (maks 2 MB), divalidasi magic bytes & dirender ulang di browser tanpa disimpan ke server.', 'mw-invoice-blog' ); ?></p>
					</div>
				</section>
			</div>

			<div class="mwib-gen-preview-col">
				<div class="mwib-gen-preview-sticky">
					<div class="mwib-pdf-viewport">
						<div class="mwib-paper mwib-receipt-paper" id="mwr-paper">
							<div class="mwib-receipt-head">
								<div class="mwib-paper-brand">
									<img id="pr-logo" class="mwib-paper-logo" src="<?php echo esc_url( $sample_logo ); ?>" alt="Logo">
									<div>
										<b id="pr-receiver">PT Nusantara Kreatif Digital</b>
										<div class="mwib-receipt-sub"><?php esc_html_e( 'KWITANSI PEMBAYARAN RESMI', 'mw-invoice-blog' ); ?></div>
									</div>
								</div>
								<div class="mwib-receipt-badge-col">
									<span class="mwib-lunas-badge">LUNAS</span>
									<strong id="pr-number"><?php echo esc_html( $kwt_no ); ?></strong>
								</div>
							</div>

							<div class="mwib-receipt-body">
								<div class="mwib-receipt-row">
									<span><?php esc_html_e( 'Telah terima dari', 'mw-invoice-blog' ); ?></span>
									<b id="pr-payer">PT Klien Maju Bersama</b>
								</div>
								<div class="mwib-receipt-row">
									<span><?php esc_html_e( 'Uang sejumlah', 'mw-invoice-blog' ); ?></span>
									<em id="pr-terbilang" class="mwib-receipt-words"></em>
								</div>
								<div class="mwib-receipt-row">
									<span><?php esc_html_e( 'Untuk pembayaran', 'mw-invoice-blog' ); ?></span>
									<div id="pr-purpose">Pelunasan Invoice INV/2026/12/0001 — Jasa Pembuatan Website &amp; Maintenance</div>
								</div>
								<div class="mwib-receipt-row">
									<span><?php esc_html_e( 'Metode bayar', 'mw-invoice-blog' ); ?></span>
									<div id="pr-method">Transfer Bank</div>
								</div>

								<div class="mwib-receipt-foot">
									<div class="mwib-receipt-amount-box">
										<small><?php esc_html_e( 'Total Diterima', 'mw-invoice-blog' ); ?></small>
										<strong id="pr-amount">Rp9.157.500</strong>
									</div>
									<div class="mwib-paper-sign-box">
										<span id="pr-city-date">Jakarta, <?php echo esc_html( $today ); ?></span>
										<div class="mwib-sign-media">
											<img id="pr-stamp" class="mwib-sign-stamp" src="<?php echo esc_url( $sample_stamp ); ?>" alt="Stempel">
											<img id="pr-sign" class="mwib-sign-img" src="<?php echo esc_url( $sample_sign ); ?>" alt="Tanda Tangan">
										</div>
										<b id="pr-signer">Budi Santoso</b>
										<small id="pr-receiver-foot">PT Nusantara Kreatif Digital</small>
									</div>
								</div>
							</div>
						</div>
					</div>

					<div class="mwib-gen-actions-bar">
						<button type="button" class="mwib-btn mwib-btn-primary mwib-btn-block" id="mwr-btn-print-2" data-mwib-track="receipt_print"><?php esc_html_e( 'Cetak / Unduh Kwitansi PDF', 'mw-invoice-blog' ); ?></button>
						<div class="mwib-gen-actions-row">
							<a class="mwib-btn mwib-btn-outline" id="mwr-btn-wa" href="#" target="_blank" rel="noopener noreferrer" data-mwib-track="receipt_wa"><?php esc_html_e( 'Kirim via WhatsApp', 'mw-invoice-blog' ); ?></a>
							<a class="mwib-btn mwib-btn-outline" href="<?php echo esc_url( mwib_register_utm_url( 'generator_kwitansi' ) ); ?>" data-mwib-track="cta_receipt"><?php esc_html_e( 'Kelola di MW Invoice Gratis →', 'mw-invoice-blog' ); ?></a>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'mw_receipt_generator', 'mwib_render_receipt_generator' );
