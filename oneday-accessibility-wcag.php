<?php
/**
 * Plugin Name:       OneDay Accessibility (WCAG 2.1 AA)
 * Plugin URI:        https://oneday.vn/giai-phap-accessibility/
 * Description:       Công cụ Trợ năng chuẩn WCAG 2.1 AA miễn phí cho mọi website WordPress: tăng/giảm cỡ chữ (90%–138%), Tương phản cao, Giãn dòng dễ đọc, Nổi bật liên kết, Giảm chuyển động. Phát triển bởi OneDay Software.
 * Version:           1.0.4
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            OneDay Software
 * Author URI:        https://oneday.vn/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       oneday-accessibility
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OD_Accessibility_Plugin' ) ) {

	class OD_Accessibility_Plugin {

		const OPTION_KEY = 'od_a11y_plugin_options';
		const VERSION    = '1.0.4';

		public static function init() {
			add_action( 'admin_menu', array( __CLASS__, 'register_settings_page' ) );
			add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
			add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( __CLASS__, 'add_action_links' ) );

			$opts = self::get_options();
			if ( ! empty( $opts['enabled'] ) ) {
				add_action( 'wp_head', array( __CLASS__, 'render_head_script' ), 5 );
				add_action( 'wp_footer', array( __CLASS__, 'render_toolbar' ), 30 );
			}
		}

		public static function is_pro() {
			return (bool) apply_filters( 'od_a11y_is_pro', false );
		}

		public static function default_options() {
			return apply_filters(
				'od_a11y_default_options',
				array(
					'enabled'       => 1,
					'statement_url' => '',
				)
			);
		}

		public static function get_options() {
			$saved = get_option( self::OPTION_KEY, array() );
			if ( ! is_array( $saved ) ) {
				$saved = array();
			}
			return apply_filters( 'od_a11y_options', wp_parse_args( $saved, self::default_options() ) );
		}

		public static function add_action_links( $links ) {
			$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=oneday-accessibility' ) ) . '">Cài đặt</a>';
			if ( self::is_pro() ) {
				$pro_link = '<span style="font-weight:700;color:#059669;">Pro Active</span>';
			} else {
				$pro_link = '<a href="https://oneday.vn/giai-phap-accessibility/" target="_blank" rel="noopener" style="font-weight:700;color:#b45309;">Bản Pro</a>';
			}
			array_unshift( $links, $settings_link, $pro_link );
			return $links;
		}

		public static function register_settings_page() {
			add_options_page(
				'OneDay Accessibility (WCAG)',
				'OneDay Accessibility',
				'manage_options',
				'oneday-accessibility',
				array( __CLASS__, 'render_settings_page' )
			);
		}

		public static function register_settings() {
			register_setting(
				'od_a11y_settings_group',
				self::OPTION_KEY,
				array( __CLASS__, 'sanitize_options' )
			);
		}

		public static function sanitize_options( $input ) {
			$out                  = array();
			$out['enabled']       = ! empty( $input['enabled'] ) ? 1 : 0;
			$out['statement_url'] = isset( $input['statement_url'] ) ? esc_url_raw( trim( wp_unslash( $input['statement_url'] ) ) ) : '';
			return apply_filters( 'od_a11y_sanitize_options', $out, $input );
		}

		public static function render_settings_page() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			$opts = self::get_options();
			?>
			<div class="wrap">
				<h1>OneDay Accessibility (WCAG 2.1 AA) — v<?php echo esc_html( self::VERSION ); ?></h1>
				<p>Plugin Trợ năng miễn phí giúp người dùng tăng/giảm cỡ chữ và bật chế độ đọc phù hợp chuẩn <strong>WCAG 2.1 AA</strong>. Phát triển bởi <a href="https://oneday.vn/giai-phap-accessibility/" target="_blank" rel="noopener">OneDay Software (oneday.vn)</a>.</p>

				<div style="display:grid;grid-template-columns:minmax(320px,1.2fr) minmax(300px,1fr);gap:24px;align-items:start;margin-top:20px;">
					<form method="post" action="options.php" style="background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:20px;">
						<?php settings_fields( 'od_a11y_settings_group' ); ?>
						<?php if ( self::is_pro() ) : ?>
							<h2 style="margin-top:0;">Cấu hình OneDay Accessibility <span style="display:inline-block;padding:2px 8px;border-radius:999px;background:#059669;color:#fff;font-size:12px;vertical-align:middle;">PRO ACTIVE</span></h2>
						<?php else : ?>
							<h2 style="margin-top:0;">Cấu hình Bản Cơ bản (Miễn phí)</h2>
							<p class="description">Bản Miễn phí sử dụng mặc định <strong>1 kiểu nút Viên thuốc (Navy/Gold)</strong> cố định tại <strong>Góc dưới bên trái</strong> để đảm bảo tương thích tối đa và chuẩn tương phản WCAG 2.1 AA.</p>
						<?php endif; ?>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row">Kích hoạt ngoài Frontend</th>
								<td>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[enabled]" value="1" <?php checked( 1, (int) $opts['enabled'] ); ?>>
										Hiển thị nút Trợ năng trên toàn bộ website
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="od_a11y_statement">Link Tuyên bố Truy cập (tùy chọn)</label></th>
								<td>
									<input type="url" id="od_a11y_statement" class="regular-text" placeholder="https://example.com/tuyen-bo-truy-cap/" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[statement_url]" value="<?php echo esc_attr( $opts['statement_url'] ); ?>">
									<p class="description">Để trống nếu muốn dùng liên kết hướng dẫn chuẩn WCAG tại OneDay.vn.</p>
								</td>
							</tr>
							<?php if ( self::is_pro() ) : ?>
								<?php do_action( 'od_a11y_admin_pro_fields', $opts, self::OPTION_KEY ); ?>
							<?php else : ?>
								<tr>
									<th scope="row">Kiểu dáng nút <span style="display:inline-block;padding:2px 6px;border-radius:4px;background:#ffc300;color:#0b1b3a;font-size:11px;font-weight:700;">PRO</span></th>
									<td>
										<select disabled>
											<option selected>Mặc định (Free): Viên thuốc kèm chữ "Trợ năng"</option>
											<option>Nút tròn chỉ Icon (Pro)</option>
											<option>Thanh tab dọc gắn cạnh màn hình (Pro)</option>
											<option>Nút vuông bo góc gọn (Pro)</option>
										</select>
										<p class="description">Nâng cấp bản Pro để chọn 4 kiểu dáng nút và tùy chỉnh kích thước/nhãn.</p>
									</td>
								</tr>
								<tr>
									<th scope="row">Vị trí đặt nút <span style="display:inline-block;padding:2px 6px;border-radius:4px;background:#ffc300;color:#0b1b3a;font-size:11px;font-weight:700;">PRO</span></th>
									<td>
										<select disabled>
											<option selected>Mặc định (Free): Góc dưới bên trái</option>
											<option>Góc dưới bên phải (Pro)</option>
											<option>Giữa cạnh trái / phải (Pro)</option>
											<option>Góc trên bên phải + Tùy chỉnh lề px (Pro)</option>
										</select>
										<p class="description">Nâng cấp bản Pro để đổi vị trí linh hoạt theo bố cục theme.</p>
									</td>
								</tr>
								<tr>
									<th scope="row">Màu sắc &amp; White-label <span style="display:inline-block;padding:2px 6px;border-radius:4px;background:#ffc300;color:#0b1b3a;font-size:11px;font-weight:700;">PRO</span></th>
									<td>
										<input type="color" value="#0b2545" disabled>
										<input type="color" value="#ffc300" disabled>
										<p class="description">Tùy biến bộ màu thương hiệu riêng và ẩn/thay liên kết bản quyền ở bản Pro.</p>
									</td>
								</tr>
							<?php endif; ?>
						</table>
						<?php submit_button( 'Lưu cấu hình' ); ?>
					</form>

					<div style="background:#fff;border:2px solid #0b2545;border-radius:10px;padding:20px;">
						<span style="display:inline-block;padding:4px 10px;border-radius:999px;background:#ffc300;color:#0b1b3a;font-weight:700;font-size:12px;">2 PHIÊN BẢN</span>
						<h2 style="margin:10px 0 8px;color:#0b2545;">So sánh Cơ bản (Free) &amp; Nâng cao (Pro)</h2>
						<table class="widefat striped" style="margin-bottom:16px;">
							<thead>
								<tr>
									<th>Tính năng</th>
									<th>Basic (Miễn phí)</th>
									<th>Pro (Có phí)</th>
								</tr>
							</thead>
							<tbody>
								<tr><td>Kiểu dáng &amp; Vị trí nút nổi</td><td>1 kiểu mặc định (Góc dưới trái)</td><td>4 kiểu dáng &amp; 5+ vị trí tùy biến</td></tr>
								<tr><td>Tăng / giảm cỡ chữ (90%–138%)</td><td>Có</td><td>Có (tùy biến 80%–200%)</td></tr>
								<tr><td>Tương phản cao &amp; Giãn dòng dễ đọc</td><td>Có</td><td>Có + Bảng màu Mù màu</td></tr>
								<tr><td>Nổi bật liên kết &amp; Giảm chuyển động</td><td>Có</td><td>Có + Thước đọc dòng</td></tr>
								<tr><td>Đọc văn bản thành tiếng (TTS Tiếng Việt)</td><td>—</td><td>Có</td></tr>
								<tr><td>Quét &amp; Báo cáo lỗi WCAG từng trang</td><td>—</td><td>Có (Xuất báo cáo HTML)</td></tr>
								<tr><td>White-label (Tùy biến / ẩn thương hiệu)</td><td>Gắn link OneDay.vn</td><td>Tùy biến thương hiệu riêng</td></tr>
								<tr><td>Hỗ trợ kỹ thuật &amp; Tối ưu Theme 1-1</td><td>Cộng đồng</td><td>Kỹ sư OneDay hỗ trợ</td></tr>
							</tbody>
						</table>
						<div style="display:flex;flex-wrap:wrap;gap:10px;">
							<a class="button button-primary" style="background:#0b2545;border-color:#0b2545;" href="https://oneday.vn/lien-he/?du_an=OneDay+Accessibility+Pro" target="_blank" rel="noopener">Đăng ký bản Pro / Tư vấn →</a>
							<a class="button" href="https://oneday.vn/giai-phap-accessibility/" target="_blank" rel="noopener">Xem Giải pháp Accessibility</a>
						</div>
					</div>
				</div>
			</div>
			<?php
		}

		public static function render_head_script() {
			?>
			<script>
			(function(){
				try {
					var raw = localStorage.getItem('od_a11y_prefs');
					if (!raw) return;
					var p = JSON.parse(raw);
					var root = document.documentElement;
					if (p.font && Number(p.font) !== 100) {
						root.style.fontSize = Number(p.font) + '%';
					}
					if (p.contrast) root.classList.add('od-a11y-contrast');
					if (p.readable) root.classList.add('od-a11y-readable');
					if (p.links) root.classList.add('od-a11y-links');
					if (p.motion) root.classList.add('od-a11y-motion');
				} catch (e) {}
			})();
			</script>
			<?php
		}

		public static function render_toolbar() {
			$opts       = self::get_options();
			$is_pro     = self::is_pro();
			$is_right   = ( $is_pro && isset( $opts['position'] ) && false !== strpos( $opts['position'], 'right' ) );
			$primary    = ( $is_pro && ! empty( $opts['primary_color'] ) ) ? $opts['primary_color'] : '#0b2545';
			$accent     = ( $is_pro && ! empty( $opts['accent_color'] ) ) ? $opts['accent_color'] : '#ffc300';
			$label      = ( $is_pro && isset( $opts['label'] ) && '' !== $opts['label'] ) ? $opts['label'] : 'Trợ năng';
			$btn_style  = ( $is_pro && ! empty( $opts['button_style'] ) ) ? $opts['button_style'] : 'pill';
			$pos        = ( $is_pro && ! empty( $opts['position'] ) ) ? $opts['position'] : 'bottom-left';
			$stmt_url   = ! empty( $opts['statement_url'] ) ? $opts['statement_url'] : 'https://oneday.vn/giai-phap-accessibility/';
			$hide_brand = ( $is_pro && ! empty( $opts['white_label'] ) );
			?>
			<style>
				/* Universal High Contrast Mode */
				html.od-a11y-contrast body,
				html.od-a11y-contrast main,
				html.od-a11y-contrast .od-page,
				html.od-a11y-contrast .od-section,
				html.od-a11y-contrast .od-section--alt,
				html.od-a11y-contrast .od-tldr-wrap {
					background: #ffffff !important;
					color: #000000 !important;
				}
				html.od-a11y-contrast .od-card,
				html.od-a11y-contrast .od-hub-card,
				html.od-a11y-contrast .od-blog-card,
				html.od-a11y-contrast .od-showcase-card,
				html.od-a11y-contrast .od-showcase-item,
				html.od-a11y-contrast details,
				html.od-a11y-contrast article {
					background: #ffffff !important;
					color: #000000 !important;
					border: 2px solid #0b1b3a !important;
					box-shadow: none !important;
				}
				html.od-a11y-contrast main p,
				html.od-a11y-contrast main li,
				html.od-a11y-contrast main td {
					color: #000000 !important;
				}
				html.od-a11y-contrast .od-hero,
				html.od-a11y-contrast .od-cta-banner,
				html.od-a11y-contrast .od-section--dark,
				html.od-a11y-contrast .footer-wrapper {
					background: #000000 !important;
					color: #ffffff !important;
				}
				html.od-a11y-contrast .od-hero p,
				html.od-a11y-contrast .od-cta-banner p,
				html.od-a11y-contrast .od-section--dark p,
				html.od-a11y-contrast .od-section--dark li {
					color: #ffffff !important;
				}
				html.od-a11y-contrast .od-hero .od-showcase-card p,
				html.od-a11y-contrast .od-hero .od-showcase-item p {
					color: #000000 !important;
				}
				html.od-a11y-contrast h1,
				html.od-a11y-contrast h2,
				html.od-a11y-contrast h3 {
					color: inherit !important;
				}

				/* Readable Spacing Mode */
				html.od-a11y-readable body,
				html.od-a11y-readable p,
				html.od-a11y-readable li,
				html.od-a11y-readable td {
					line-height: 1.85 !important;
					letter-spacing: 0.02em !important;
					word-spacing: 0.06em !important;
				}

				/* Highlight Links Mode */
				html.od-a11y-links a {
					text-decoration: underline !important;
					text-decoration-thickness: 2px !important;
					text-underline-offset: 3px !important;
				}
				html.od-a11y-links a:focus-visible,
				html.od-a11y-links button:focus-visible {
					outline: 3px solid <?php echo esc_attr( $accent ); ?> !important;
					outline-offset: 2px !important;
				}

				/* Reduce Motion Mode */
				html.od-a11y-motion *,
				html.od-a11y-motion *::before,
				html.od-a11y-motion *::after {
					animation-duration: 0.001ms !important;
					animation-iteration-count: 1 !important;
					transition-duration: 0.001ms !important;
					scroll-behavior: auto !important;
				}

				/* Floating Accessibility Widget */
				.od-a11y-widget {
					position: fixed;
					<?php echo $is_right ? 'right: 18px;' : 'left: 18px;'; ?>
					bottom: 18px;
					z-index: 9990;
					font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
					font-size: 14px;
					line-height: 1.4;
				}
				.od-a11y-trigger {
					display: inline-flex;
					align-items: center;
					gap: 8px;
					padding: 10px 15px;
					border-radius: 999px;
					border: 2px solid <?php echo esc_attr( $accent ); ?>;
					background: <?php echo esc_attr( $primary ); ?>;
					color: #ffffff;
					font-size: 14px;
					font-weight: 700;
					cursor: pointer;
					margin: 0;
					box-shadow: 0 8px 24px rgba(11, 37, 69, 0.28);
					transition: background-color 0.2s ease, color 0.2s ease, transform 0.2s ease;
				}
				.od-a11y-trigger:hover,
				.od-a11y-trigger:focus-visible {
					background: <?php echo esc_attr( $accent ); ?>;
					color: #0b1b3a;
					outline: 3px solid <?php echo esc_attr( $primary ); ?>;
					outline-offset: 2px;
					transform: translateY(-1px);
				}
				.od-a11y-panel {
					position: absolute;
					<?php echo $is_right ? 'right: 0;' : 'left: 0;'; ?>
					bottom: 58px;
					width: 400px;
					max-width: calc(100vw - 28px);
					max-height: calc(100vh - 96px);
					overflow-y: auto;
					background: #ffffff;
					color: #0b2545;
					border: 2px solid <?php echo esc_attr( $primary ); ?>;
					border-radius: 16px;
					padding: 18px;
					box-shadow: 0 18px 42px rgba(11, 37, 69, 0.25);
				}
				.od-a11y-panel[hidden] { display: none; }
				.od-a11y-panel__head {
					display: flex;
					align-items: center;
					justify-content: space-between;
					gap: 8px;
					padding-bottom: 10px;
					margin-bottom: 12px;
					border-bottom: 1px solid #e2e8f0;
				}
				.od-a11y-panel__title { margin: 0; font-size: 15px; font-weight: 800; color: #0b2545; }
				.od-a11y-close {
					display: inline-flex;
					align-items: center;
					justify-content: center;
					width: 32px;
					height: 32px;
					min-width: 32px;
					min-height: 32px;
					border-radius: 8px;
					border: 1.5px solid #cbd5e1;
					background: #f8fafc;
					color: #0b2545;
					font-size: 18px;
					font-weight: 700;
					line-height: 1;
					cursor: pointer;
					margin: 0;
					padding: 0;
					flex-shrink: 0;
					transition: background-color 0.15s ease, color 0.15s ease;
				}
				.od-a11y-close:hover,
				.od-a11y-close:focus-visible {
					background: <?php echo esc_attr( $primary ); ?>;
					color: #ffffff;
					border-color: <?php echo esc_attr( $primary ); ?>;
					outline: none;
				}
				.od-a11y-group { margin-bottom: 12px; }
				.od-a11y-group__label {
					display: inline-flex;
					align-items: center;
					gap: 6px;
					font-size: 12px;
					font-weight: 700;
					text-transform: uppercase;
					letter-spacing: 0.04em;
					color: #475569;
					margin-bottom: 8px;
				}
				.od-a11y-font-row { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; }
				.od-a11y-fbtn {
					display: inline-flex;
					align-items: center;
					justify-content: center;
					gap: 5px;
					padding: 9px 8px;
					border-radius: 10px;
					border: 1.5px solid #cbd5e1;
					background: #f8fafc;
					color: #0b2545;
					font-size: 14px;
					font-weight: 700;
					cursor: pointer;
					margin: 0;
					text-align: center;
					transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
				}
				.od-a11y-fbtn:hover,
				.od-a11y-fbtn:focus-visible {
					background: <?php echo esc_attr( $accent ); ?>;
					color: #0b1b3a;
					border-color: <?php echo esc_attr( $accent ); ?>;
					outline: none;
				}
				.od-a11y-modes { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
				.od-a11y-mode-btn {
					display: flex;
					align-items: center;
					gap: 8px;
					padding: 10px 11px;
					border-radius: 10px;
					border: 1.5px solid #cbd5e1;
					background: #ffffff;
					color: #0b2545;
					font-size: 13px;
					font-weight: 700;
					cursor: pointer;
					margin: 0;
					text-align: left;
					transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
				}
				.od-a11y-mode-btn svg { flex-shrink: 0; }
				.od-a11y-mode-btn:hover:not([aria-pressed="true"]),
				.od-a11y-mode-btn:focus-visible:not([aria-pressed="true"]) {
					background: #fffbeb;
					border-color: <?php echo esc_attr( $primary ); ?>;
					outline: none;
				}
				.od-a11y-mode-btn[aria-pressed="true"] {
					background: <?php echo esc_attr( $primary ); ?>;
					color: #ffffff;
					border-color: <?php echo esc_attr( $primary ); ?>;
				}
				.od-a11y-mode-btn[aria-pressed="true"]:hover,
				.od-a11y-mode-btn[aria-pressed="true"]:focus-visible {
					opacity: 0.92;
					outline: 2px solid <?php echo esc_attr( $accent ); ?>;
				}
				.od-a11y-panel__foot {
					display: flex;
					align-items: center;
					justify-content: space-between;
					gap: 8px;
					padding-top: 10px;
					border-top: 1px solid #e2e8f0;
				}
				.od-a11y-reset {
					display: inline-flex;
					align-items: center;
					gap: 6px;
					padding: 7px 12px;
					border-radius: 8px;
					border: 1.5px solid #cbd5e1;
					background: #f8fafc;
					color: #0b2545;
					font-size: 13px;
					font-weight: 700;
					cursor: pointer;
					margin: 0;
					transition: background-color 0.15s ease, color 0.15s ease;
				}
				.od-a11y-reset:hover,
				.od-a11y-reset:focus-visible {
					background: <?php echo esc_attr( $primary ); ?>;
					color: #ffffff;
					border-color: <?php echo esc_attr( $primary ); ?>;
					outline: none;
				}
				.od-a11y-powered {
					margin: 10px 0 0;
					padding-top: 8px;
					border-top: 1px dashed #e2e8f0;
					font-size: 12px;
					color: #475569;
					display: flex;
					align-items: center;
					justify-content: space-between;
					gap: 6px;
				}
				.od-a11y-powered a {
					color: #0b2545;
					font-weight: 700;
					text-decoration: underline;
				}
				.od-a11y-powered a:hover,
				.od-a11y-powered a:focus-visible {
					color: #92400e;
				}
				.od-a11y-sr-live {
					position: absolute;
					width: 1px;
					height: 1px;
					overflow: hidden;
					clip: rect(0 0 0 0);
					white-space: nowrap;
				}
				@media (max-width: 600px) {
					.od-a11y-widget { <?php echo $is_right ? 'right: 12px;' : 'left: 12px;'; ?> bottom: 12px; }
					.od-a11y-trigger { padding: 9px 13px; font-size: 13px; }
				}
			</style>

			<div class="od-a11y-widget od-a11y-pos--<?php echo esc_attr( $pos ); ?> od-a11y-style--<?php echo esc_attr( $btn_style ); ?>" id="od-a11y-widget">
				<button type="button"
					id="od-a11y-toggle"
					class="od-a11y-trigger"
					aria-expanded="false"
					aria-controls="od-a11y-panel"
					aria-label="Tùy chỉnh Trợ năng và cỡ chữ">
					<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<circle cx="12" cy="12" r="10"></circle>
						<circle cx="12" cy="7.5" r="1.4" fill="currentColor" stroke="none"></circle>
						<path d="M7.5 10.5h9"></path>
						<path d="M12 10.5v3.5"></path>
						<path d="M9.5 18l2.5-4 2.5 4"></path>
					</svg>
					<span class="od-a11y-trigger__label"><?php echo esc_html( $label ); ?></span>
				</button>

				<div id="od-a11y-panel"
					class="od-a11y-panel"
					role="dialog"
					aria-modal="false"
					aria-labelledby="od-a11y-panel-title"
					hidden>
					<div class="od-a11y-panel__head">
						<h2 id="od-a11y-panel-title" class="od-a11y-panel__title">Tùy chỉnh Trợ năng (WCAG)</h2>
						<button type="button" id="od-a11y-close" class="od-a11y-close" aria-label="Đóng bảng Trợ năng">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
						</button>
					</div>

					<div class="od-a11y-group">
						<span class="od-a11y-group__label">
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M4 20L10 4l6 16M6.5 14h7M18 10v10M15 13h6"/></svg>
							Cỡ chữ hiển thị
						</span>
						<div class="od-a11y-font-row" role="group" aria-label="Điều chỉnh cỡ chữ">
							<button type="button" class="od-a11y-fbtn" data-od-font="down" aria-label="Giảm cỡ chữ">A-</button>
							<button type="button" class="od-a11y-fbtn" data-od-font="reset" id="od-a11y-font-val" aria-label="Đặt lại cỡ chữ 100%">100%</button>
							<button type="button" class="od-a11y-fbtn" data-od-font="up" aria-label="Tăng cỡ chữ">A+</button>
						</div>
					</div>

					<div class="od-a11y-group">
						<span class="od-a11y-group__label">
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1L7 17M17 7l2.1-2.1"/></svg>
							Chế độ đọc &amp; hiển thị
						</span>
						<div class="od-a11y-modes">
							<button type="button" class="od-a11y-mode-btn" data-od-mode="contrast" aria-pressed="false">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 0 0 0 18z" fill="currentColor"/></svg>
								<span>Tương phản cao</span>
							</button>
							<button type="button" class="od-a11y-mode-btn" data-od-mode="readable" aria-pressed="false">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
								<span>Giãn dòng dễ đọc</span>
							</button>
							<button type="button" class="od-a11y-mode-btn" data-od-mode="links" aria-pressed="false">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
								<span>Nổi bật liên kết</span>
							</button>
							<button type="button" class="od-a11y-mode-btn" data-od-mode="motion" aria-pressed="false">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
								<span>Giảm chuyển động</span>
							</button>
						</div>
					</div>

					<?php do_action( 'od_a11y_frontend_extra_modes', $opts ); ?>

					<div class="od-a11y-panel__foot">
						<button type="button" id="od-a11y-reset" class="od-a11y-reset">
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
							<span>Đặt lại mặc định</span>
						</button>
						<a href="<?php echo esc_url( $stmt_url ); ?>" class="od-a11y-powered" style="border:0;margin:0;padding:0;" target="_blank" rel="noopener">Chuẩn WCAG 2.1 →</a>
					</div>

					<?php if ( ! $hide_brand ) : ?>
					<p class="od-a11y-powered">
						<span>Phát triển bởi <a href="https://oneday.vn/giai-phap-accessibility/" target="_blank" rel="noopener">OneDay Software</a></span>
						<?php if ( ! $is_pro ) : ?>
							<a href="https://oneday.vn/lien-he/?du_an=OneDay+Accessibility+Pro" target="_blank" rel="noopener">Bản Pro ↗</a>
						<?php endif; ?>
					</p>
					<?php endif; ?>
					<div id="od-a11y-live" class="od-a11y-sr-live" aria-live="polite"></div>
				</div>
			</div>

			<script>
			(function(){
				var STEPS = [90, 100, 112, 125, 138];
				var KEY = 'od_a11y_prefs';
				var prefs = { font: 100, contrast: false, readable: false, links: false, motion: false };
				try {
					var saved = JSON.parse(localStorage.getItem(KEY) || '{}');
					if (saved && typeof saved === 'object') {
						if (STEPS.indexOf(Number(saved.font)) !== -1) prefs.font = Number(saved.font);
						prefs.contrast = !!saved.contrast;
						prefs.readable = !!saved.readable;
						prefs.links = !!saved.links;
						prefs.motion = !!saved.motion;
					}
				} catch (e) {}

				var root = document.documentElement;
				var toggle = document.getElementById('od-a11y-toggle');
				var panel = document.getElementById('od-a11y-panel');
				var closeBtn = document.getElementById('od-a11y-close');
				var fontVal = document.getElementById('od-a11y-font-val');
				var live = document.getElementById('od-a11y-live');
				var modeBtns = document.querySelectorAll('.od-a11y-mode-btn');

				function save() {
					try { localStorage.setItem(KEY, JSON.stringify(prefs)); } catch (e) {}
				}

				function apply(msg) {
					root.style.fontSize = prefs.font === 100 ? '' : (prefs.font + '%');
					root.classList.toggle('od-a11y-contrast', prefs.contrast);
					root.classList.toggle('od-a11y-readable', prefs.readable);
					root.classList.toggle('od-a11y-links', prefs.links);
					root.classList.toggle('od-a11y-motion', prefs.motion);
					if (fontVal) fontVal.textContent = prefs.font + '%';
					modeBtns.forEach(function(b){
						var m = b.getAttribute('data-od-mode');
						b.setAttribute('aria-pressed', prefs[m] ? 'true' : 'false');
					});
					if (live && msg) live.textContent = msg;
					save();
				}

				function setOpen(open) {
					if (!panel || !toggle) return;
					panel.hidden = !open;
					toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
					if (open && closeBtn) closeBtn.focus();
				}

				if (toggle) {
					toggle.addEventListener('click', function(){
						setOpen(panel.hidden);
					});
				}
				if (closeBtn) {
					closeBtn.addEventListener('click', function(){
						setOpen(false);
						toggle.focus();
					});
				}
				document.addEventListener('keydown', function(e){
					if (e.key === 'Escape' && panel && !panel.hidden) {
						setOpen(false);
						toggle.focus();
					}
				});
				document.addEventListener('click', function(e){
					var widget = document.getElementById('od-a11y-widget');
					if (widget && panel && !panel.hidden && !widget.contains(e.target)) {
						setOpen(false);
					}
				});

				document.querySelectorAll('[data-od-font]').forEach(function(btn){
					btn.addEventListener('click', function(){
						var act = btn.getAttribute('data-od-font');
						var idx = STEPS.indexOf(prefs.font);
						if (idx === -1) idx = 1;
						if (act === 'up' && idx < STEPS.length - 1) idx++;
						else if (act === 'down' && idx > 0) idx--;
						else if (act === 'reset') idx = 1;
						prefs.font = STEPS[idx];
						apply('Cỡ chữ hiện tại: ' + prefs.font + '%');
					});
				});

				modeBtns.forEach(function(btn){
					btn.addEventListener('click', function(){
						var m = btn.getAttribute('data-od-mode');
						prefs[m] = !prefs[m];
						apply(btn.textContent + (prefs[m] ? ': Đã bật' : ': Đã tắt'));
					});
				});

				var resetBtn = document.getElementById('od-a11y-reset');
				if (resetBtn) {
					resetBtn.addEventListener('click', function(){
						prefs = { font: 100, contrast: false, readable: false, links: false, motion: false };
						apply('Đã đặt lại cài đặt trợ năng mặc định.');
					});
				}

				apply();
			})();
			</script>
			<?php
			do_action( 'od_a11y_frontend_extra_styles_scripts', $opts );
		}
	}

	OD_Accessibility_Plugin::init();
}
