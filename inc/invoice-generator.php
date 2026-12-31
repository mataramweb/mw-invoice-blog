<?php
/**
 * Free Invoice Generator UI & Shortcode [mw_invoice_generator]
 * Connects to MW Invoice API (/api.php?action=public/invoice-preview)
 * with instant local calculation fallback.
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

function mwib_render_invoice_generator(): string {
	$api_url = rtrim( mwib_parent_url(), '/' ) . '/api.php?action=public/invoice-preview';
	$reg_url = mwib_parent_url( 'register' );
	$today   = wp_date( 'Y-m-d' );
	$due     = wp_date( 'Y-m-d', strtotime( '+14 days' ) );
	$inv_no  = 'INV/' . wp_date( 'Y/m' ) . '/0001';

	$js_ver = file_exists( MWIB_DIR . '/assets/js/invoice-generator.js' )
		? (string) filemtime( MWIB_DIR . '/assets/js/invoice-generator.js' )
		: MWIB_VERSION;

	wp_enqueue_script(
		'mwib-invoice-generator',
		MWIB_URI . '/assets/js/invoice-generator.js',
		array(),
		$js_ver,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	$sample_logo  = MWIB_URI . '/assets/svg/sample-logo.svg';
	$sample_sign  = MWIB_URI . '/assets/svg/sample-signature.svg';
	$sample_stamp = MWIB_URI . '/assets/svg/sample-stamp.svg';

	ob_start();
	?>
	<div class="mwib-gen-app" id="mwib-gen-app"
		data-api-url="<?php echo esc_url( $api_url ); ?>"
		data-register-url="<?php echo esc_url( $reg_url ); ?>"
		data-sample-logo="<?php echo esc_url( $sample_logo ); ?>"
		data-sample-sign="<?php echo esc_url( $sample_sign ); ?>"
		data-sample-stamp="<?php echo esc_url( $sample_stamp ); ?>">
		<div class="mwib-gen-status-bar">
			<span class="mwib-gen-badge" id="mwib-api-status">
				<span class="mwib-gen-dot" aria-hidden="true"></span>
				<span id="mwib-api-status-text"><?php esc_html_e( 'Terhubung ke Engine MW Invoice API', 'mw-invoice-blog' ); ?></span>
			</span>
			<div class="mwib-gen-top-actions">
				<button type="button" class="mwib-btn mwib-btn-outline" id="mwib-btn-reset"><?php esc_html_e( 'Reset Contoh', 'mw-invoice-blog' ); ?></button>
				<button type="button" class="mwib-btn mwib-btn-primary" id="mwib-btn-print"><?php esc_html_e( 'Cetak / Simpan PDF (A4)', 'mw-invoice-blog' ); ?></button>
			</div>
		</div>

		<div class="mwib-gen-grid">
			<!-- LEFT: FORM -->
			<div class="mwib-gen-form-col">
				<section class="mwib-gen-card">
					<h2 class="mwib-gen-card-title"><?php esc_html_e( '1. Identitas Bisnis & Klien', 'mw-invoice-blog' ); ?></h2>
					<div class="mwib-gen-fields">
						<div class="mwib-field-row">
							<div class="mwib-field">
								<label for="mwg-company"><?php esc_html_e( 'Nama Usaha / Perusahaan Anda', 'mw-invoice-blog' ); ?></label>
								<input id="mwg-company" type="text" value="PT Nusantara Kreatif Digital">
							</div>
							<div class="mwib-field">
								<span class="mwib-field-lbl"><?php esc_html_e( 'Logo Usaha (Opsional)', 'mw-invoice-blog' ); ?></span>
								<label class="mwib-dropzone" for="mwg-logo">
									<input id="mwg-logo" class="mwib-dz-input" type="file" accept="image/png,image/jpeg,image/webp">
									<span class="mwib-dz-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg></span>
									<span class="mwib-dz-text"><strong data-dz-label="mwg-logo"><?php esc_html_e( 'Pilih atau tarik Logo', 'mw-invoice-blog' ); ?></strong><small>PNG, JPG, WEBP · Maks 2 MB</small></span>
								</label>
								<label class="mwib-mini-check"><input id="mwg-use-sample-logo" type="checkbox" checked><span><?php esc_html_e( 'Tampilkan Sample Logo', 'mw-invoice-blog' ); ?></span></label>
							</div>
						</div>
						<div class="mwib-field-row">
							<div class="mwib-field">
								<label for="mwg-company-addr"><?php esc_html_e( 'Alamat Usaha', 'mw-invoice-blog' ); ?></label>
								<input id="mwg-company-addr" type="text" value="Jl. Sudirman No. 88, Jakarta Selatan">
							</div>
							<div class="mwib-field">
								<label for="mwg-company-phone"><?php esc_html_e( 'WhatsApp / Email', 'mw-invoice-blog' ); ?></label>
								<input id="mwg-company-phone" type="text" value="0812-3456-7890 · finance@nusantara.id">
							</div>
						</div>
						<hr class="mwib-gen-sep">
						<div class="mwib-field-row">
							<div class="mwib-field">
								<label for="mwg-client"><?php esc_html_e( 'Ditagihkan Kepada (Klien)', 'mw-invoice-blog' ); ?></label>
								<input id="mwg-client" type="text" value="PT Klien Maju Bersama">
							</div>
							<div class="mwib-field">
								<label for="mwg-client-addr"><?php esc_html_e( 'Alamat Klien', 'mw-invoice-blog' ); ?></label>
								<input id="mwg-client-addr" type="text" value="Jl. HR Rasuna Said Kav. 12, Jakarta">
							</div>
						</div>
						<div class="mwib-field-row mwib-field-row-3">
							<div class="mwib-field">
								<label for="mwg-number"><?php esc_html_e( 'Nomor Invoice', 'mw-invoice-blog' ); ?></label>
								<input id="mwg-number" class="mwib-mono-input" type="text" value="<?php echo esc_attr( $inv_no ); ?>">
							</div>
							<div class="mwib-field">
								<label for="mwg-date"><?php esc_html_e( 'Tanggal Terbit', 'mw-invoice-blog' ); ?></label>
								<input id="mwg-date" type="date" value="<?php echo esc_attr( $today ); ?>">
							</div>
							<div class="mwib-field">
								<label for="mwg-due"><?php esc_html_e( 'Jatuh Tempo', 'mw-invoice-blog' ); ?></label>
								<input id="mwg-due" type="date" value="<?php echo esc_attr( $due ); ?>">
							</div>
						</div>
					</div>
				</section>

				<section class="mwib-gen-card">
					<div class="mwib-gen-card-head">
						<h2 class="mwib-gen-card-title"><?php esc_html_e( '2. Daftar Produk & Jasa', 'mw-invoice-blog' ); ?></h2>
						<button type="button" class="mwib-btn mwib-btn-primary mwib-btn-xs" id="mwib-add-item">+ <?php esc_html_e( 'Tambah Produk / Jasa', 'mw-invoice-blog' ); ?></button>
					</div>
					<div class="mwib-items-head" aria-hidden="true">
						<span><?php esc_html_e( 'Nama Produk / Jasa', 'mw-invoice-blog' ); ?></span>
						<span><?php esc_html_e( 'Qty', 'mw-invoice-blog' ); ?></span>
						<span><?php esc_html_e( 'Satuan', 'mw-invoice-blog' ); ?></span>
						<span><?php esc_html_e( 'Harga (Rp)', 'mw-invoice-blog' ); ?></span>
						<span></span>
					</div>
					<div class="mwib-items-wrap" id="mwib-items-wrap"></div>
				</section>

				<section class="mwib-gen-card">
					<h2 class="mwib-gen-card-title"><?php esc_html_e( '3. Pajak Indonesia, Diskon & Rekening', 'mw-invoice-blog' ); ?></h2>
					<div class="mwib-gen-fields">
						<div class="mwib-field-row">
							<div class="mwib-field">
								<label for="mwg-ppn"><?php esc_html_e( 'Skema PPN', 'mw-invoice-blog' ); ?></label>
								<select id="mwg-ppn">
									<option value="ppn11" selected><?php esc_html_e( 'PPN 11% (Eksklusif)', 'mw-invoice-blog' ); ?></option>
									<option value="nilai_lain"><?php esc_html_e( 'PPN 12% DPP Nilai Lain 11/12 (PMK 131/2024)', 'mw-invoice-blog' ); ?></option>
									<option value="include11"><?php esc_html_e( 'Sudah Termasuk PPN 11% (Inklusif)', 'mw-invoice-blog' ); ?></option>
									<option value="exempt"><?php esc_html_e( 'Tanpa PPN / UMKM Non-PKP (0%)', 'mw-invoice-blog' ); ?></option>
								</select>
							</div>
							<div class="mwib-field">
								<label for="mwg-pph"><?php esc_html_e( 'Pemotongan PPh', 'mw-invoice-blog' ); ?></label>
								<select id="mwg-pph">
									<option value="none" selected><?php esc_html_e( 'Tanpa Potongan PPh', 'mw-invoice-blog' ); ?></option>
									<option value="pph_umkm"><?php esc_html_e( 'PPh Final UMKM PP 55/2022 (0,5%)', 'mw-invoice-blog' ); ?></option>
									<option value="pph23"><?php esc_html_e( 'PPh 23 Jasa (2%)', 'mw-invoice-blog' ); ?></option>
									<option value="pph42_2"><?php esc_html_e( 'PPh Final 4(2) Konstruksi (2%)', 'mw-invoice-blog' ); ?></option>
									<option value="pph42_10"><?php esc_html_e( 'PPh Final 4(2) Sewa Tanah/Bangunan (10%)', 'mw-invoice-blog' ); ?></option>
									<option value="pph21"><?php esc_html_e( 'PPh 21 Tenaga Ahli (2,5%)', 'mw-invoice-blog' ); ?></option>
								</select>
							</div>
						</div>

						<div class="mwib-field-row">
							<div class="mwib-field">
								<label for="mwg-disc-type"><?php esc_html_e( 'Diskon', 'mw-invoice-blog' ); ?></label>
								<div class="mwib-inline-pair">
									<select id="mwg-disc-type">
										<option value="none"><?php esc_html_e( 'Tanpa Diskon', 'mw-invoice-blog' ); ?></option>
										<option value="percent"><?php esc_html_e( 'Persen (%)', 'mw-invoice-blog' ); ?></option>
										<option value="fixed"><?php esc_html_e( 'Nominal (Rp)', 'mw-invoice-blog' ); ?></option>
									</select>
									<input id="mwg-disc-val" class="mwib-mono-input" type="text" inputmode="numeric" value="0" autocomplete="off">
								</div>
							</div>
							<div class="mwib-field mwib-field-check-wrap">
								<label class="mwib-check-label">
									<input id="mwg-meterai" type="checkbox">
									<span><?php esc_html_e( 'Tambah Bea Meterai Rp10.000', 'mw-invoice-blog' ); ?></span>
								</label>
							</div>
						</div>

						<div class="mwib-field-row mwib-field-row-3">
							<div class="mwib-field">
								<label for="mwg-bank"><?php esc_html_e( 'Bank Tujuan', 'mw-invoice-blog' ); ?></label>
								<input id="mwg-bank" type="text" value="BCA">
							</div>
							<div class="mwib-field">
								<label for="mwg-rek"><?php esc_html_e( 'Nomor Rekening', 'mw-invoice-blog' ); ?></label>
								<input id="mwg-rek" class="mwib-mono-input" type="text" value="1234-567-890">
							</div>
							<div class="mwib-field">
								<label for="mwg-holder"><?php esc_html_e( 'Atas Nama', 'mw-invoice-blog' ); ?></label>
								<input id="mwg-holder" type="text" value="PT Nusantara Kreatif Digital">
							</div>
						</div>

						<div class="mwib-field">
							<label for="mwg-notes"><?php esc_html_e( 'Catatan Pembayaran', 'mw-invoice-blog' ); ?></label>
							<textarea id="mwg-notes" rows="2">Mohon sertakan nomor invoice pada berita transfer. Terima kasih atas kepercayaan Anda.</textarea>
						</div>

						<hr class="mwib-gen-sep">
						<div class="mwib-field-row">
							<div class="mwib-field">
								<label for="mwg-signer-name"><?php esc_html_e( 'Nama Penandatangan', 'mw-invoice-blog' ); ?></label>
								<input id="mwg-signer-name" type="text" value="Budi Santoso">
							</div>
							<div class="mwib-field">
								<label for="mwg-signer-role"><?php esc_html_e( 'Jabatan', 'mw-invoice-blog' ); ?></label>
								<input id="mwg-signer-role" type="text" value="Direktur Utama">
							</div>
						</div>
						<div class="mwib-field-row">
							<div class="mwib-field">
								<span class="mwib-field-lbl"><?php esc_html_e( 'Tanda Tangan Digital', 'mw-invoice-blog' ); ?></span>
								<label class="mwib-dropzone" for="mwg-sign-file">
									<input id="mwg-sign-file" class="mwib-dz-input" type="file" accept="image/png,image/jpeg,image/webp">
									<span class="mwib-dz-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg></span>
									<span class="mwib-dz-text"><strong data-dz-label="mwg-sign-file"><?php esc_html_e( 'Pilih atau tarik TTD', 'mw-invoice-blog' ); ?></strong><small>PNG transparan / JPG · Maks 2 MB</small></span>
								</label>
								<label class="mwib-mini-check"><input id="mwg-use-sample-sign" type="checkbox" checked><span><?php esc_html_e( 'Tampilkan Sample Tanda Tangan', 'mw-invoice-blog' ); ?></span></label>
							</div>
							<div class="mwib-field">
								<span class="mwib-field-lbl"><?php esc_html_e( 'Stempel Perusahaan', 'mw-invoice-blog' ); ?></span>
								<label class="mwib-dropzone" for="mwg-stamp-file">
									<input id="mwg-stamp-file" class="mwib-dz-input" type="file" accept="image/png,image/jpeg,image/webp">
									<span class="mwib-dz-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg></span>
									<span class="mwib-dz-text"><strong data-dz-label="mwg-stamp-file"><?php esc_html_e( 'Pilih atau tarik Stempel', 'mw-invoice-blog' ); ?></strong><small>PNG transparan / JPG · Maks 2 MB</small></span>
								</label>
								<label class="mwib-mini-check"><input id="mwg-use-sample-stamp" type="checkbox" checked><span><?php esc_html_e( 'Tampilkan Sample Stempel', 'mw-invoice-blog' ); ?></span></label>
							</div>
						</div>
						<div class="mwib-upload-alert" id="mwib-upload-alert" role="alert" hidden></div>
						<p class="mwib-sec-note"><?php esc_html_e( 'Proteksi Keamanan: Hanya gambar raster PNG/JPG/WEBP asli yang diizinkan (SVG/script diblokir). Gambar divalidasi magic bytes dan dirender ulang secara lokal di browser tanpa disimpan ke server.', 'mw-invoice-blog' ); ?></p>
					</div>
				</section>
			</div>

			<!-- RIGHT: LIVE A4 PDF PREVIEW -->
			<div class="mwib-gen-preview-col">
				<div class="mwib-gen-preview-sticky">
					<div class="mwib-pdf-toolbar">
						<div class="mwib-pdf-toolbar-title">
							<span class="mwib-pdf-tag">PDF A4</span>
							<span><?php esc_html_e( 'Live Preview Template', 'mw-invoice-blog' ); ?></span>
						</div>
						<div class="mwib-tpl-pills" id="mwib-tpl-pills" role="group" aria-label="<?php esc_attr_e( 'Pilih Template PDF', 'mw-invoice-blog' ); ?>">
							<button type="button" class="mwib-tpl-btn is-active" data-tpl="classic"><?php esc_html_e( 'Klasik Navy', 'mw-invoice-blog' ); ?></button>
							<button type="button" class="mwib-tpl-btn" data-tpl="modern"><?php esc_html_e( 'Modern', 'mw-invoice-blog' ); ?></button>
							<button type="button" class="mwib-tpl-btn" data-tpl="corporate"><?php esc_html_e( 'Korporat', 'mw-invoice-blog' ); ?></button>
							<button type="button" class="mwib-tpl-btn" data-tpl="creative"><?php esc_html_e( 'Kreatif', 'mw-invoice-blog' ); ?></button>
						</div>
					</div>

					<div class="mwib-pdf-viewport">
						<div class="mwib-paper mwib-tpl-classic" id="mwib-invoice-paper">
							<div class="mwib-paper-top">
								<div class="mwib-paper-brand">
									<img id="p-logo" class="mwib-paper-logo" src="<?php echo esc_url( $sample_logo ); ?>" alt="Logo Usaha">
									<div>
										<b id="p-company">PT Nusantara Kreatif Digital</b>
										<div id="p-company-addr">Jl. Sudirman No. 88, Jakarta Selatan</div>
										<div id="p-company-phone">0812-3456-7890 · finance@nusantara.id</div>
									</div>
								</div>
								<div class="mwib-paper-tag">
									<span>INVOICE</span>
									<strong id="p-number"><?php echo esc_html( $inv_no ); ?></strong>
								</div>
							</div>

							<div class="mwib-paper-body">
								<div class="mwib-paper-meta">
									<div>
										<small><?php esc_html_e( 'Ditagihkan kepada', 'mw-invoice-blog' ); ?></small>
										<b id="p-client">PT Klien Maju Bersama</b>
										<div id="p-client-addr">Jl. HR Rasuna Said Kav. 12, Jakarta</div>
									</div>
									<div class="mwib-paper-dates">
										<div><span><?php esc_html_e( 'Tanggal Terbit', 'mw-invoice-blog' ); ?></span><b id="p-date"><?php echo esc_html( $today ); ?></b></div>
										<div><span><?php esc_html_e( 'Jatuh Tempo', 'mw-invoice-blog' ); ?></span><b id="p-due"><?php echo esc_html( $due ); ?></b></div>
									</div>
								</div>

								<table class="mwib-paper-table">
									<thead>
										<tr>
											<th><?php esc_html_e( 'Produk / Jasa', 'mw-invoice-blog' ); ?></th>
											<th class="num"><?php esc_html_e( 'Qty', 'mw-invoice-blog' ); ?></th>
											<th class="num"><?php esc_html_e( 'Harga', 'mw-invoice-blog' ); ?></th>
											<th class="num"><?php esc_html_e( 'Jumlah', 'mw-invoice-blog' ); ?></th>
										</tr>
									</thead>
									<tbody id="p-items"></tbody>
								</table>

								<div class="mwib-paper-summary">
									<div class="mwib-paper-notes">
										<div class="mwib-paper-bank" id="p-bank-box"></div>
										<p id="p-notes"></p>
									</div>
									<div class="mwib-paper-totals" id="p-totals"></div>
								</div>

								<div class="mwib-paper-terbilang">
									<span><?php esc_html_e( 'Terbilang:', 'mw-invoice-blog' ); ?></span>
									<em id="p-terbilang"></em>
								</div>

								<div class="mwib-paper-sign">
									<div class="mwib-paper-sign-box">
										<span><?php esc_html_e( 'Hormat kami,', 'mw-invoice-blog' ); ?></span>
										<div class="mwib-sign-media">
											<img id="p-stamp" class="mwib-sign-stamp" src="<?php echo esc_url( $sample_stamp ); ?>" alt="Stempel Perusahaan">
											<img id="p-sign" class="mwib-sign-img" src="<?php echo esc_url( $sample_sign ); ?>" alt="Tanda Tangan">
										</div>
										<b id="p-sign-name">Budi Santoso</b>
										<small id="p-sign-role">Direktur Utama · PT Nusantara Kreatif Digital</small>
									</div>
								</div>
							</div>
						</div>
					</div>

					<div class="mwib-gen-actions-bar">
						<button type="button" class="mwib-btn mwib-btn-primary mwib-btn-block" id="mwib-btn-print-2" data-mwib-track="invoice_print">
							<?php esc_html_e( 'Cetak / Unduh PDF (A4)', 'mw-invoice-blog' ); ?>
						</button>
						<div class="mwib-gen-actions-row">
							<a class="mwib-btn mwib-btn-outline" id="mwib-btn-wa" href="#" target="_blank" rel="noopener noreferrer" data-mwib-track="invoice_wa"><?php esc_html_e( 'Kirim via WhatsApp', 'mw-invoice-blog' ); ?></a>
							<a class="mwib-btn mwib-btn-outline" href="<?php echo esc_url( mwib_register_utm_url( 'generator_invoice' ) ); ?>" data-mwib-track="cta_invoice"><?php esc_html_e( 'Simpan di MW Invoice Gratis →', 'mw-invoice-blog' ); ?></a>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'mw_invoice_generator', 'mwib_render_invoice_generator' );
