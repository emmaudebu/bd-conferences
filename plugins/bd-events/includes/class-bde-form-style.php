<?php
/**
 * Forms → Form style: spacing, margins and borders for every website form
 * (event registration, contact, newsletter), with a live preview.
 *
 * The values become CSS variables on .bdf (assets/forms.css); empty settings keep the built-in look.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Form_Style {

	const OPTION = 'bde_form_style';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_bde_form_style', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
	}

	/**
	 * Every setting: label, CSS variable, min, max, step, default, hint.
	 *
	 * @return array[]
	 */
	public static function controls() {
		return array(
			'spacing' => array(
				'title' => __( 'Spacing', 'bd-events' ),
				'items' => array(
					'row_gap'     => array( __( 'Space between fields', 'bd-events' ), '--bdf-row-gap', 0, 48, 1, 18, __( 'Up and down, between one field and the next.', 'bd-events' ) ),
					'col_gap'     => array( __( 'Space between side-by-side fields', 'bd-events' ), '--bdf-col-gap', 0, 40, 1, 16, __( 'Between two half-width fields on one line.', 'bd-events' ) ),
					'label_gap'   => array( __( 'Space under each label', 'bd-events' ), '--bdf-label-gap', 0, 24, 1, 8, '' ),
					'actions_gap' => array( __( 'Space above the button', 'bd-events' ), '--bdf-actions-gap', 0, 64, 1, 24, '' ),
				),
			),
			'boxes'   => array(
				'title' => __( 'Boxes', 'bd-events' ),
				'items' => array(
					'height' => array( __( 'Box height', 'bd-events' ), '--bdf-height', 36, 72, 1, 52, '' ),
					'pad_y'  => array( __( 'Inner space, top and bottom', 'bd-events' ), '--bdf-pad-y', 4, 24, 1, 13, '' ),
					'pad_x'  => array( __( 'Inner space, left and right', 'bd-events' ), '--bdf-pad-x', 6, 32, 1, 16, '' ),
				),
			),
			'borders' => array(
				'title' => __( 'Borders', 'bd-events' ),
				'items' => array(
					'border' => array( __( 'Border thickness', 'bd-events' ), '--bdf-border', 0, 4, 0.5, 1.5, __( '0 for no border.', 'bd-events' ) ),
					'radius' => array( __( 'Corner rounding', 'bd-events' ), '--bdf-radius', 0, 30, 1, 14, __( '0 for square corners.', 'bd-events' ) ),
				),
			),
		);
	}

	/** Colour settings: label, CSS variable, default. */
	public static function colours() {
		return array(
			'border_color' => array( __( 'Border colour', 'bd-events' ), '--f-line', '#e4ddd0' ),
			'bg'           => array( __( 'Box background', 'bd-events' ), '--bdf-bg', '#ffffff' ),
		);
	}

	/** Ready-made sets: values for the sliders (colours stay as they are). */
	public static function presets() {
		return array(
			'default' => array( __( 'Default', 'bd-events' ), array() ),
			'compact' => array( __( 'Compact', 'bd-events' ), array( 'row_gap' => 12, 'col_gap' => 12, 'label_gap' => 6, 'actions_gap' => 18, 'height' => 44, 'pad_y' => 9, 'pad_x' => 12, 'border' => 1, 'radius' => 10 ) ),
			'roomy'   => array( __( 'Roomy', 'bd-events' ), array( 'row_gap' => 28, 'col_gap' => 20, 'label_gap' => 10, 'actions_gap' => 32, 'height' => 58, 'pad_y' => 16, 'pad_x' => 20, 'border' => 1.5, 'radius' => 16 ) ),
			'square'  => array( __( 'Sharp', 'bd-events' ), array( 'radius' => 2, 'border' => 1 ) ),
			'bold'    => array( __( 'Bold borders', 'bd-events' ), array( 'border' => 2.5, 'radius' => 12 ) ),
		);
	}

	/** Saved values, only the ones that differ from the defaults. */
	public static function saved() {
		$saved = get_option( self::OPTION, array() );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * The CSS that applies the saved settings to every form, or '' for the built-in look.
	 */
	public static function css() {
		$saved = self::saved();
		$vars  = array();
		foreach ( self::controls() as $group ) {
			foreach ( $group['items'] as $key => $c ) {
				if ( isset( $saved[ $key ] ) && (float) $saved[ $key ] !== (float) $c[5] ) {
					$vars[] = $c[1] . ':' . (float) $saved[ $key ] . 'px';
				}
			}
		}
		foreach ( self::colours() as $key => $c ) {
			if ( ! empty( $saved[ $key ] ) && strtolower( $saved[ $key ] ) !== $c[2] ) {
				$vars[] = $c[1] . ':' . $saved[ $key ];
			}
		}
		return $vars ? '.bdf{' . implode( ';', $vars ) . '}' : '';
	}

	public static function menu() {
		add_submenu_page( 'edit.php?post_type=' . BDE_Forms::POST_TYPE, __( 'Form style', 'bd-events' ), __( 'Form style', 'bd-events' ), 'manage_options', 'bde-form-style', array( __CLASS__, 'page' ) );
	}

	public static function admin_assets() {
		if ( ! isset( $_GET['page'] ) || 'bde-form-style' !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		// Registered so the preview can be rendered; the preview itself loads the styles in its own frame.
		BDE_Forms::register_assets();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$saved = self::saved();
		$value = function ( $key, $default ) use ( $saved ) {
			return isset( $saved[ $key ] ) && '' !== $saved[ $key ] ? $saved[ $key ] : $default;
		};
		$sample = array(
			array( 'id' => 'name', 'type' => 'name', 'label' => __( 'Full name', 'bd-events' ), 'required' => true, 'width' => 'full' ),
			array( 'id' => 'email', 'type' => 'email', 'label' => __( 'Email', 'bd-events' ), 'required' => true, 'width' => 'half', 'placeholder' => 'you@company.com' ),
			array( 'id' => 'phone', 'type' => 'phone', 'label' => __( 'Phone', 'bd-events' ), 'required' => false, 'width' => 'half' ),
			array( 'id' => 'ticket', 'type' => 'select', 'label' => __( 'Ticket category', 'bd-events' ), 'required' => false, 'width' => 'full', 'options' => array( 'Standard', 'VIP', 'Table of ten' ) ),
			array( 'id' => 'sessions', 'type' => 'checkboxes', 'label' => __( 'Sessions', 'bd-events' ), 'required' => false, 'width' => 'full', 'options' => array( 'Keynote', 'Panel', 'Dinner' ) ),
			array( 'id' => 'notes', 'type' => 'textarea', 'label' => __( 'Anything we should know?', 'bd-events' ), 'required' => false, 'width' => 'full' ),
		);
		?>
		<div class="wrap bde-fs">
			<h1><?php esc_html_e( 'Form style', 'bd-events' ); ?></h1>
			<p class="bde-fs__lead"><?php esc_html_e( 'Set the spacing, margins and borders of every form on the website: event registration, contact and newsletter. The preview updates as you go; nothing changes on the site until you save.', 'bd-events' ); ?></p>
			<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Form style saved. Every form on the website now uses it.', 'bd-events' ); ?></p></div>
			<?php endif; ?>

			<div class="bde-fs__layout">
				<form class="bde-fs__panel" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-bde-fs>
					<input type="hidden" name="action" value="bde_form_style">
					<?php wp_nonce_field( 'bde_form_style' ); ?>

					<div class="bde-fs__presets">
						<span><?php esc_html_e( 'Start from', 'bd-events' ); ?></span>
						<?php foreach ( self::presets() as $key => $preset ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( wp_json_encode( $preset[1] ) ); ?>"><?php echo esc_html( $preset[0] ); ?></button>
						<?php endforeach; ?>
					</div>

					<?php foreach ( self::controls() as $group_key => $group ) : ?>
						<fieldset class="bde-fs__group">
							<legend><?php echo esc_html( $group['title'] ); ?></legend>
							<?php foreach ( $group['items'] as $key => $c ) : ?>
								<?php $current = (float) $value( $key, $c[5] ); ?>
								<div class="bde-fs__row">
									<label for="bde-fs-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $c[0] ); ?><?php echo $c[6] ? '<small>' . esc_html( $c[6] ) . '</small>' : ''; ?></label>
									<input type="range" id="bde-fs-<?php echo esc_attr( $key ); ?>" min="<?php echo esc_attr( $c[2] ); ?>" max="<?php echo esc_attr( $c[3] ); ?>" step="<?php echo esc_attr( $c[4] ); ?>" value="<?php echo esc_attr( $current ); ?>" data-var="<?php echo esc_attr( $c[1] ); ?>" data-key="<?php echo esc_attr( $key ); ?>" data-default="<?php echo esc_attr( $c[5] ); ?>">
									<span class="bde-fs__num"><input type="number" name="style[<?php echo esc_attr( $key ); ?>]" min="<?php echo esc_attr( $c[2] ); ?>" max="<?php echo esc_attr( $c[3] ); ?>" step="<?php echo esc_attr( $c[4] ); ?>" value="<?php echo esc_attr( $current ); ?>" data-pair="<?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr( $c[0] ); ?>"><i>px</i></span>
								</div>
							<?php endforeach; ?>
							<?php if ( 'borders' === $group_key ) : ?>
								<?php foreach ( self::colours() as $key => $c ) : ?>
									<div class="bde-fs__row bde-fs__row--colour">
										<label for="bde-fs-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $c[0] ); ?></label>
										<input type="text" id="bde-fs-<?php echo esc_attr( $key ); ?>" name="style[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value( $key, $c[2] ) ); ?>" data-colour data-var="<?php echo esc_attr( $c[1] ); ?>" data-default-color="<?php echo esc_attr( $c[2] ); ?>">
									</div>
								<?php endforeach; ?>
							<?php endif; ?>
						</fieldset>
					<?php endforeach; ?>

					<p class="bde-fs__actions">
						<button class="button button-primary button-large"><?php esc_html_e( 'Save form style', 'bd-events' ); ?></button>
						<button class="button-link" name="reset" value="1" onclick="return confirm('<?php echo esc_js( __( 'Go back to the built-in spacing and borders?', 'bd-events' ) ); ?>')"><?php esc_html_e( 'Reset to default', 'bd-events' ); ?></button>
					</p>
				</form>

				<div class="bde-fs__preview">
					<p class="bde-fs__preview-label"><?php esc_html_e( 'Preview', 'bd-events' ); ?></p>
					<?php
					// The preview sits in its own frame with only the website's form styles, so the admin's
					// own input styles can't change how it looks.
					$form_html = BDE_Forms::render(
						BDE_Forms::sanitize_fields( $sample ),
						array(
							'context' => 'preview',
							'target'  => 0,
							'submit'  => __( 'Register now', 'bd-events' ),
						)
					);
					$frame     = '<!doctype html><html><head><meta charset="utf-8">'
						. '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@400..800&display=swap">'
						. '<link rel="stylesheet" href="' . esc_url( BDE_URL . 'assets/forms.css?ver=' . BDE_VERSION ) . '">'
						. '<style>html{background:#f5f1ea}body{margin:0;padding:clamp(20px,3vw,36px);font-family:Archivo,-apple-system,"Segoe UI",sans-serif;color:#0b0d12}.bdf-turnstile{display:none}</style>'
						. '</head><body>' . $form_html . '</body></html>';
					?>
					<iframe class="bde-fs__frame" title="<?php esc_attr_e( 'Form preview', 'bd-events' ); ?>" srcdoc="<?php echo esc_attr( $frame ); ?>" data-bde-fs-frame></iframe>
				</div>
			</div>
		</div>
		<style>
			.bde-fs__lead{max-width:62em;font-size:14px;color:#50575e}
			.bde-fs__layout{display:grid;grid-template-columns:minmax(320px,440px) minmax(0,1fr);gap:20px;align-items:start;margin-top:18px}
			.bde-fs__panel,.bde-fs__sheet{padding:20px;border-radius:16px;background:#fff;box-shadow:0 0 0 1px #e4ddd0}
			.bde-fs__presets{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-bottom:6px}
			.bde-fs__presets span{margin-right:4px;font-weight:600}
			.bde-fs__group{margin:18px 0 0;padding:0;border:0}
			.bde-fs__group legend{margin-bottom:8px;color:#c8102e;font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase}
			.bde-fs__row{display:grid;grid-template-columns:minmax(0,1fr) 120px 74px;align-items:center;gap:10px;padding:8px 0;border-top:1px solid #f0ebe2}
			.bde-fs__row label{font-weight:600}
			.bde-fs__row label small{display:block;color:#787c82;font-weight:400}
			.bde-fs__row input[type=range]{width:100%;accent-color:#c8102e}
			.bde-fs__num{display:flex;align-items:center;gap:4px}
			.bde-fs__num input{width:56px}
			.bde-fs__num i{color:#787c82;font-style:normal}
			.bde-fs__row--colour{grid-template-columns:minmax(0,1fr) auto}
			.bde-fs__actions{display:flex;align-items:center;gap:16px;margin:20px 0 0}
			.bde-fs__preview{position:sticky;top:46px}
			.bde-fs__preview-label{margin:0 0 8px;color:#787c82;font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase}
			.bde-fs__frame{display:block;width:100%;height:640px;border:0;border-radius:16px;background:#f5f1ea;box-shadow:0 0 0 1px #e4ddd0}
			@media (max-width:960px){.bde-fs__layout{grid-template-columns:1fr}.bde-fs__preview{position:static}}
		</style>
		<script>
		( function () {
			var panel = document.querySelector( '[data-bde-fs]' );
			var frame = document.querySelector( '[data-bde-fs-frame]' );
			if ( ! panel || ! frame ) {
				return;
			}
			var form = null;
			var values = {};
			var set = function ( name, value ) {
				values[ name ] = value;
				if ( form ) {
					form.style.setProperty( name, value );
					fit();
				}
			};
			// Grow the frame to fit the form.
			var fit = function () {
				var doc = frame.contentDocument;
				if ( doc && doc.body ) {
					frame.style.height = Math.max( 300, doc.documentElement.scrollHeight ) + 'px';
				}
			};
			var connect = function () {
				var doc = frame.contentDocument;
				form = doc && doc.querySelector( '.bdf' );
				if ( ! form ) {
					return;
				}
				form.addEventListener( 'submit', function ( e ) {
					e.preventDefault();
				} );
				Object.keys( values ).forEach( function ( name ) {
					form.style.setProperty( name, values[ name ] );
				} );
				fit();
				setTimeout( fit, 400 );
			};
			frame.addEventListener( 'load', connect );
			if ( frame.contentDocument && frame.contentDocument.readyState === 'complete' ) {
				connect();
			}
			var apply = function ( range ) {
				set( range.getAttribute( 'data-var' ), range.value + 'px' );
			};
			panel.querySelectorAll( 'input[type=range]' ).forEach( function ( range ) {
				var num = panel.querySelector( '[data-pair="' + range.getAttribute( 'data-key' ) + '"]' );
				range.addEventListener( 'input', function () {
					num.value = range.value;
					apply( range );
				} );
				num.addEventListener( 'input', function () {
					range.value = num.value;
					apply( range );
				} );
				apply( range );
			} );
			panel.querySelectorAll( '[data-preset]' ).forEach( function ( button ) {
				button.addEventListener( 'click', function () {
					var values = JSON.parse( button.getAttribute( 'data-preset' ) );
					panel.querySelectorAll( 'input[type=range]' ).forEach( function ( range ) {
						var key = range.getAttribute( 'data-key' );
						range.value = key in values ? values[ key ] : range.getAttribute( 'data-default' );
						range.dispatchEvent( new Event( 'input' ) );
					} );
				} );
			} );
			var colour = function ( input, value ) {
				set( input.getAttribute( 'data-var' ), value || input.getAttribute( 'data-default-color' ) );
			};
			panel.querySelectorAll( '[data-colour]' ).forEach( function ( input ) {
				colour( input, input.value );
				if ( window.jQuery && jQuery.fn.wpColorPicker ) {
					jQuery( input ).wpColorPicker( {
						change: function ( e, ui ) {
							colour( input, ui.color.toString() );
						},
						clear: function () {
							colour( input, '' );
						}
					} );
				} else {
					input.addEventListener( 'input', function () {
						colour( input, input.value );
					} );
				}
			} );
		}() );
		</script>
		<?php
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'bd-events' ) );
		}
		check_admin_referer( 'bde_form_style' );
		$back = admin_url( 'edit.php?post_type=' . BDE_Forms::POST_TYPE . '&page=bde-form-style&saved=1' );
		if ( ! empty( $_POST['reset'] ) ) {
			delete_option( self::OPTION );
			wp_safe_redirect( $back );
			exit;
		}
		$in  = isset( $_POST['style'] ) && is_array( $_POST['style'] ) ? wp_unslash( $_POST['style'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value below.
		$out = array();
		foreach ( self::controls() as $group ) {
			foreach ( $group['items'] as $key => $c ) {
				if ( isset( $in[ $key ] ) && is_numeric( $in[ $key ] ) ) {
					// Clamp to the slider range and round to its step.
					$v = min( $c[3], max( $c[2], (float) $in[ $key ] ) );
					$v = round( $v / $c[4] ) * $c[4];
					if ( (float) $v !== (float) $c[5] ) {
						$out[ $key ] = $v;
					}
				}
			}
		}
		foreach ( self::colours() as $key => $c ) {
			$colour = isset( $in[ $key ] ) ? sanitize_hex_color( $in[ $key ] ) : '';
			if ( $colour && strtolower( $colour ) !== $c[2] ) {
				$out[ $key ] = strtolower( $colour );
			}
		}
		update_option( self::OPTION, $out );
		wp_safe_redirect( $back );
		exit;
	}
}
