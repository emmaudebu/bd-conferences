<?php
/**
 * Built-in forms: event registration forms (fields saved on the event) and site forms
 * such as Contact and Newsletter (the bd_form post type, shown with [bd_form id="…"]).
 *
 * Submissions go to the entries table. Spam is stopped with a hidden field, a signed
 * time check and a per-visitor rate limit, so pages stay cache-friendly (no nonces).
 */

defined( 'ABSPATH' ) || exit;

class BDE_Forms {

	const POST_TYPE = 'bd_form';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_shortcode( 'bd_form', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_ajax_bde_submit', array( __CLASS__, 'ajax' ) );
		add_action( 'wp_ajax_nopriv_bde_submit', array( __CLASS__, 'ajax' ) );
		add_action( 'admin_post_bde_submit', array( __CLASS__, 'post' ) );
		add_action( 'admin_post_nopriv_bde_submit', array( __CLASS__, 'post' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'admin_post_bde_file', array( __CLASS__, 'download' ) );
		add_action( 'admin_post_nopriv_bde_file', 'auth_redirect' );
	}

	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'Forms', 'bd-events' ),
					'singular_name' => __( 'Form', 'bd-events' ),
					'add_new'       => __( 'New form', 'bd-events' ),
					'add_new_item'  => __( 'New form', 'bd-events' ),
					'edit_item'     => __( 'Edit form', 'bd-events' ),
					'all_items'     => __( 'All forms', 'bd-events' ),
					'not_found'     => __( 'No forms yet.', 'bd-events' ),
					'menu_name'     => __( 'Forms', 'bd-events' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_position'   => 27,
				'menu_icon'       => 'dashicons-feedback',
				'supports'        => array( 'title' ),
				'capability_type' => 'page',
				'map_meta_cap'    => true,
			)
		);
	}

	public static function register_assets() {
		wp_register_style( 'bde-forms', BDE_URL . 'assets/forms.css', array(), BDE_VERSION );
		// Spacing and borders chosen under Forms → Form style.
		if ( ! is_admin() && BDE_Form_Style::css() ) {
			wp_add_inline_style( 'bde-forms', BDE_Form_Style::css() );
		}
		wp_register_script( 'bde-forms', BDE_URL . 'assets/forms.js', array(), BDE_VERSION, true );
	}

	/* ---- Field types ------------------------------------------------------ */

	/**
	 * @return array<string, array{label:string, has_options?:bool, icon:string}>
	 */
	public static function types() {
		return array(
			'name'       => array( 'label' => __( 'Full name', 'bd-events' ), 'icon' => 'user' ),
			'email'      => array( 'label' => __( 'Email', 'bd-events' ), 'icon' => 'mail' ),
			'phone'      => array( 'label' => __( 'Phone', 'bd-events' ), 'icon' => 'phone' ),
			'text'       => array( 'label' => __( 'Short text', 'bd-events' ), 'icon' => 'text' ),
			'textarea'   => array( 'label' => __( 'Paragraph', 'bd-events' ), 'icon' => 'paragraph' ),
			'select'     => array( 'label' => __( 'Dropdown', 'bd-events' ), 'icon' => 'select', 'has_options' => true ),
			'radio'      => array( 'label' => __( 'Single choice', 'bd-events' ), 'icon' => 'radio', 'has_options' => true ),
			'checkboxes' => array( 'label' => __( 'Multiple choice', 'bd-events' ), 'icon' => 'checks', 'has_options' => true ),
			'number'     => array( 'label' => __( 'Number', 'bd-events' ), 'icon' => 'hash' ),
			'date'       => array( 'label' => __( 'Date', 'bd-events' ), 'icon' => 'calendar' ),
			'url'        => array( 'label' => __( 'Website', 'bd-events' ), 'icon' => 'link' ),
			'consent'    => array( 'label' => __( 'Consent tick box', 'bd-events' ), 'icon' => 'shield' ),
			'file'       => array( 'label' => __( 'File upload', 'bd-events' ), 'icon' => 'upload' ),
			'heading'    => array( 'label' => __( 'Heading & text', 'bd-events' ), 'icon' => 'heading' ),
		);
	}

	/**
	 * What a File upload field may accept.
	 *
	 * @return array<string, array{label:string, hint:string, ext:string[]}>
	 */
	public static function file_kinds() {
		$docs   = array( 'pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt' );
		$images = array( 'jpg', 'jpeg', 'png', 'webp', 'gif' );
		return array(
			'documents' => array( 'label' => __( 'Documents', 'bd-events' ), 'hint' => __( 'PDF, Word, PowerPoint or Excel', 'bd-events' ), 'ext' => $docs ),
			'images'    => array( 'label' => __( 'Images', 'bd-events' ), 'hint' => __( 'JPG, PNG, WebP or GIF', 'bd-events' ), 'ext' => $images ),
			'any'       => array( 'label' => __( 'Documents or images', 'bd-events' ), 'hint' => __( 'A document or an image', 'bd-events' ), 'ext' => array_merge( $docs, $images ) ),
		);
	}

	/**
	 * Largest file a field accepts, in bytes, never above the server's own limit.
	 */
	public static function file_max_bytes( array $field ) {
		$mb = isset( $field['max_mb'] ) ? (int) $field['max_mb'] : 5;
		return (int) min( max( 1, $mb ) * MB_IN_BYTES, wp_max_upload_size() );
	}

	/**
	 * Ready-made field sets offered in the builder.
	 *
	 * @return array<string, array{label:string, fields:array[]}>
	 */
	public static function presets() {
		$f = function ( $id, $type, $label, $required = false, $width = 'full', $options = array(), $placeholder = '' ) {
			return array(
				'id'          => $id,
				'type'        => $type,
				'label'       => $label,
				'placeholder' => $placeholder,
				'help'        => '',
				'required'    => $required,
				'width'       => $width,
				'options'     => $options,
			);
		};
		return array(
			'basic'      => array(
				'label'  => __( 'Basic: name, email, phone', 'bd-events' ),
				'fields' => array(
					$f( 'name', 'name', __( 'Full name', 'bd-events' ), true ),
					$f( 'email', 'email', __( 'Email', 'bd-events' ), true, 'half' ),
					$f( 'phone', 'phone', __( 'Phone', 'bd-events' ), true, 'half' ),
				),
			),
			'business'   => array(
				'label'  => __( 'Business: adds company and job title', 'bd-events' ),
				'fields' => array(
					$f( 'name', 'name', __( 'Full name', 'bd-events' ), true ),
					$f( 'email', 'email', __( 'Work email', 'bd-events' ), true, 'half' ),
					$f( 'phone', 'phone', __( 'Phone', 'bd-events' ), true, 'half' ),
					$f( 'company', 'text', __( 'Company', 'bd-events' ), true, 'half' ),
					$f( 'job_title', 'text', __( 'Job title', 'bd-events' ), false, 'half' ),
					$f( 'sector', 'select', __( 'Sector', 'bd-events' ), false, 'full', array( 'Banking & finance', 'Energy', 'Health', 'Technology', 'Manufacturing', 'Public sector', 'Other' ) ),
				),
			),
			'contact'    => array(
				'label'  => __( 'Contact: name, email, subject, message', 'bd-events' ),
				'fields' => array(
					$f( 'name', 'name', __( 'Your name', 'bd-events' ), true ),
					$f( 'email', 'email', __( 'Email', 'bd-events' ), true, 'half' ),
					$f( 'phone', 'phone', __( 'Phone', 'bd-events' ), false, 'half' ),
					$f( 'subject', 'text', __( 'Subject', 'bd-events' ) ),
					$f( 'message', 'textarea', __( 'Message', 'bd-events' ), true ),
				),
			),
			'newsletter' => array(
				'label'  => __( 'Newsletter: email only', 'bd-events' ),
				'fields' => array(
					$f( 'email', 'email', __( 'Email address', 'bd-events' ), true, 'full', array(), __( 'you@company.com', 'bd-events' ) ),
				),
			),
		);
	}

	/**
	 * Clean fields sent by the builder (JSON string or array).
	 *
	 * @return array[]
	 */
	public static function sanitize_fields( $raw ) {
		$list  = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
		$types = self::types();
		$out   = array();
		$seen  = array();
		foreach ( is_array( $list ) ? array_slice( $list, 0, 60 ) : array() as $field ) {
			if ( ! is_array( $field ) || empty( $field['type'] ) || ! isset( $types[ $field['type'] ] ) ) {
				continue;
			}
			$type  = $field['type'];
			$label = isset( $field['label'] ) ? sanitize_text_field( $field['label'] ) : '';
			$id    = isset( $field['id'] ) ? sanitize_key( $field['id'] ) : '';
			if ( '' === $id ) {
				$id = sanitize_key( str_replace( '-', '_', sanitize_title( $label ) ) );
			}
			$id = '' === $id ? $type : substr( $id, 0, 40 );
			// Field IDs are the keys answers are stored under, so they must be unique.
			$base = $id;
			for ( $n = 2; isset( $seen[ $id ] ); $n++ ) {
				$id = $base . '_' . $n;
			}
			$seen[ $id ] = true;

			$options = array();
			if ( ! empty( $types[ $type ]['has_options'] ) && ! empty( $field['options'] ) ) {
				$raw_options = is_array( $field['options'] ) ? $field['options'] : preg_split( '/\r\n|\r|\n/', (string) $field['options'] );
				foreach ( $raw_options as $option ) {
					$option = sanitize_text_field( $option );
					if ( '' !== $option && ! in_array( $option, $options, true ) ) {
						$options[] = $option;
					}
				}
				$options = array_slice( $options, 0, 100 );
			}

			$out[] = array(
				'id'          => $id,
				'type'        => $type,
				'label'       => substr( $label, 0, 300 ),
				'placeholder' => isset( $field['placeholder'] ) ? substr( sanitize_text_field( $field['placeholder'] ), 0, 200 ) : '',
				'help'        => isset( $field['help'] ) ? substr( sanitize_textarea_field( $field['help'] ), 0, 1000 ) : '',
				'required'    => 'heading' !== $type && ! empty( $field['required'] ),
				'width'       => isset( $field['width'] ) && 'half' === $field['width'] && ! in_array( $type, array( 'heading', 'textarea', 'consent', 'name' ), true ) ? 'half' : 'full',
				'options'     => $options,
			);
			if ( 'file' === $type ) {
				$accept                          = isset( $field['accept'] ) ? (string) $field['accept'] : 'documents';
				$out[ count( $out ) - 1 ]['accept'] = isset( self::file_kinds()[ $accept ] ) ? $accept : 'documents';
				$out[ count( $out ) - 1 ]['max_mb'] = max( 1, min( 20, isset( $field['max_mb'] ) ? (int) $field['max_mb'] : 5 ) );
			}
		}
		return $out;
	}

	/* ---- Rendering ----------------------------------------------------- */

	public static function render_event( $event_id ) {
		return self::render(
			bde_event_fields( $event_id ),
			array(
				'context' => 'event',
				'target'  => $event_id,
				'submit'  => get_post_meta( $event_id, '_bde_submit_label', true ) ? get_post_meta( $event_id, '_bde_submit_label', true ) : __( 'Register now', 'bd-events' ),
			)
		);
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'bd_form' );
		$form = get_post( absint( $atts['id'] ) );
		if ( ! $form || self::POST_TYPE !== $form->post_type || 'publish' !== $form->post_status ) {
			return current_user_can( 'edit_pages' ) ? '<p class="bdf-missing">' . esc_html__( 'This form is not published.', 'bd-events' ) . '</p>' : '';
		}
		$settings = self::form_settings( $form->ID );
		return self::render(
			self::form_fields( $form->ID ),
			array(
				'context' => 'form',
				'target'  => $form->ID,
				'submit'  => $settings['submit'],
				'layout'  => $settings['type'],
			)
		);
	}

	/**
	 * @return array[]
	 */
	public static function form_fields( $form_id ) {
		$fields = json_decode( (string) get_post_meta( $form_id, '_bdf_fields', true ), true );
		return is_array( $fields ) ? $fields : array();
	}

	/**
	 * @return array{type:string, submit:string, success:string, notify:string, newsletter:bool}
	 */
	public static function form_settings( $form_id ) {
		$saved = get_post_meta( $form_id, '_bdf_settings', true );
		return wp_parse_args(
			is_array( $saved ) ? $saved : array(),
			array(
				'type'       => 'general',
				'submit'     => __( 'Send', 'bd-events' ),
				'success'    => __( 'Thank you. Your message has been sent and we’ll get back to you soon.', 'bd-events' ),
				'notify'     => '',
				'newsletter' => false,
			)
		);
	}

	/**
	 * The form's HTML. Works without JavaScript (posts to admin-post.php); with it,
	 * assets/forms.js sends it in the background and shows errors inline.
	 */
	public static function render( array $fields, array $args ) {
		if ( ! $fields ) {
			return '';
		}
		wp_enqueue_style( 'bde-forms' );
		wp_enqueue_script( 'bde-forms' );

		$args  = wp_parse_args(
			$args,
			array(
				'context' => 'form',
				'target'  => 0,
				'submit'  => __( 'Send', 'bd-events' ),
				'layout'  => 'general',
			)
		);
		$uid   = 'bdf-' . $args['context'] . '-' . (int) $args['target'];
		$time  = time();
		$sent  = isset( $_GET['bdf'], $_GET['bdf_id'] ) && 'sent' === $_GET['bdf'] && $uid === $_GET['bdf_id']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		ob_start();
		?>
		<form class="bdf bdf--<?php echo esc_attr( $args['layout'] ); ?>" id="<?php echo esc_attr( $uid ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" novalidate data-bdf data-endpoint="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-context="<?php echo esc_attr( $args['context'] ); ?>" data-target="<?php echo (int) $args['target']; ?>">
			<input type="hidden" name="action" value="bde_submit">
			<input type="hidden" name="bdf_context" value="<?php echo esc_attr( $args['context'] ); ?>">
			<input type="hidden" name="bdf_target" value="<?php echo (int) $args['target']; ?>">
			<input type="hidden" name="bdf_t" value="<?php echo esc_attr( $time . '.' . self::sign( $time ) ); ?>">
			<input type="hidden" name="bdf_page" value="<?php echo esc_url( home_url( add_query_arg( array() ) ) ); ?>">
			<div class="bdf-hp" aria-hidden="true"><label>Leave this empty <input type="text" name="bdf_website" tabindex="-1" autocomplete="off"></label></div>

			<?php if ( $sent ) : ?>
				<p class="bdf-notice bdf-notice--ok" role="status"><?php esc_html_e( 'Thank you, your form was sent.', 'bd-events' ); ?></p>
			<?php endif; ?>

			<div class="bdf-grid">
				<?php
				foreach ( $fields as $field ) {
					self::render_field( $field, $uid );
				}
				?>
			</div>

			<p class="bdf-notice bdf-notice--error" data-bdf-error role="alert" hidden></p>

			<?php echo BDE_Turnstile::on_forms() ? BDE_Turnstile::widget( $args['context'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in widget(). ?>

			<div class="bdf-actions">
				<button type="submit" class="bdf-submit" data-bdf-submit>
					<span class="bdf-submit__label"><?php echo esc_html( $args['submit'] ); ?></span>
					<span class="bdf-submit__spinner" aria-hidden="true"></span>
					<svg class="bdf-submit__arrow" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
				</button>
			</div>

			<div class="bdf-success" data-bdf-success hidden tabindex="-1">
				<svg class="bdf-success__tick" viewBox="0 0 52 52" width="56" height="56" aria-hidden="true"><circle cx="26" cy="26" r="24" fill="none" stroke-width="3"/><path d="M15 27l7 7 15-16" fill="none" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>
				<p data-bdf-success-text></p>
			</div>
		</form>
		<?php
		return ob_get_clean();
	}

	private static function render_field( array $field, $uid ) {
		$id       = $uid . '-' . $field['id'];
		$name     = 'f[' . $field['id'] . ']';
		$required = ! empty( $field['required'] );
		$req_attr = $required ? ' required aria-required="true"' : '';
		$desc     = $field['help'] ? ' aria-describedby="' . esc_attr( $id ) . '-help"' : '';
		$classes  = 'bdf-field bdf-field--' . $field['type'] . ' bdf-field--' . $field['width'];

		if ( 'heading' === $field['type'] ) {
			echo '<div class="' . esc_attr( $classes ) . '">';
			if ( $field['label'] ) {
				echo '<h3 class="bdf-heading">' . esc_html( $field['label'] ) . '</h3>';
			}
			if ( $field['help'] ) {
				echo '<p class="bdf-text">' . esc_html( $field['help'] ) . '</p>';
			}
			echo '</div>';
			return;
		}

		$label = esc_html( $field['label'] ) . ( $required ? ' <span class="bdf-req" aria-hidden="true">*</span>' : '' );
		$group = in_array( $field['type'], array( 'radio', 'checkboxes', 'name' ), true );
		echo '<div class="' . esc_attr( $classes ) . '" data-bdf-field="' . esc_attr( $field['id'] ) . '">';

		if ( $group ) {
			echo '<fieldset class="bdf-fieldset"' . $desc . '><legend class="bdf-label">' . $label . '</legend>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
		} elseif ( 'consent' !== $field['type'] ) {
			echo '<label class="bdf-label" for="' . esc_attr( $id ) . '">' . $label . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
		}

		$placeholder = $field['placeholder'] ? ' placeholder="' . esc_attr( $field['placeholder'] ) . '"' : '';
		switch ( $field['type'] ) {
			case 'name':
				printf(
					'<div class="bdf-pair"><input class="bdf-input" type="text" id="%1$s" name="%2$s[first]" autocomplete="given-name" placeholder="%3$s" aria-label="%3$s"%5$s><input class="bdf-input" type="text" name="%2$s[last]" autocomplete="family-name" placeholder="%4$s" aria-label="%4$s"%5$s></div>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr__( 'First name', 'bd-events' ),
					esc_attr__( 'Last name', 'bd-events' ),
					$req_attr // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed string.
				);
				break;
			case 'textarea':
				echo '<textarea class="bdf-input" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="5"' . $placeholder . $req_attr . $desc . '></textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped parts.
				break;
			case 'select':
				echo '<div class="bdf-select"><select class="bdf-input" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $req_attr . $desc . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped parts.
				echo '<option value="">' . esc_html( $field['placeholder'] ? $field['placeholder'] : __( 'Choose…', 'bd-events' ) ) . '</option>';
				foreach ( $field['options'] as $option ) {
					echo '<option value="' . esc_attr( $option ) . '">' . esc_html( $option ) . '</option>';
				}
				echo '</select></div>';
				break;
			case 'radio':
			case 'checkboxes':
				$type = 'radio' === $field['type'] ? 'radio' : 'checkbox';
				$suffix = 'checkbox' === $type ? '[]' : '';
				echo '<div class="bdf-choices">';
				foreach ( $field['options'] as $i => $option ) {
					printf(
						'<label class="bdf-choice"><input type="%1$s" name="%2$s" value="%3$s"%5$s><span>%4$s</span></label>',
						esc_attr( $type ),
						esc_attr( $name . $suffix ),
						esc_attr( $option ),
						esc_html( $option ),
						0 === $i && 'radio' === $type && $required ? ' required' : ''
					);
				}
				echo '</div>';
				break;
			case 'file':
				$kind  = isset( self::file_kinds()[ $field['accept'] ?? '' ] ) ? $field['accept'] : 'documents';
				$exts  = self::file_kinds()[ $kind ]['ext'];
				$max   = self::file_max_bytes( $field );
				$hint  = self::file_kinds()[ $kind ]['hint'] . ' · ' . sprintf( /* translators: %s: size */ __( 'up to %s', 'bd-events' ), size_format( $max ) );
				printf(
					'<label class="bdf-file" data-bdf-file data-max="%5$d"><input type="file" id="%1$s" name="%2$s" accept="%3$s"%4$s%6$s><span class="bdf-file__icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4M7 9l5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg></span><span class="bdf-file__text"><strong data-bdf-file-name>%7$s</strong><small>%8$s</small></span><span class="bdf-file__btn" aria-hidden="true">%9$s</span></label>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( '.' . implode( ',.', $exts ) ),
					$req_attr, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed string.
					(int) $max,
					$desc, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
					esc_html__( 'Choose a file or drag it here', 'bd-events' ),
					esc_html( $hint ),
					esc_html__( 'Browse', 'bd-events' )
				);
				break;
			case 'consent':
				printf(
					'<label class="bdf-consent" for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s%4$s><span>%5$s</span></label>',
					esc_attr( $id ),
					esc_attr( $name ),
					$req_attr, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed string.
					$desc, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
					$label // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				);
				break;
			default:
				$types = array(
					'email'  => array( 'email', 'email' ),
					'phone'  => array( 'tel', 'tel' ),
					'number' => array( 'number', 'off' ),
					'date'   => array( 'date', 'off' ),
					'url'    => array( 'url', 'url' ),
					'text'   => array( 'text', 'off' ),
				);
				$t = isset( $types[ $field['type'] ] ) ? $types[ $field['type'] ] : $types['text'];
				echo '<input class="bdf-input" type="' . esc_attr( $t[0] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" autocomplete="' . esc_attr( $t[1] ) . '"' . $placeholder . $req_attr . $desc . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped parts.
		}

		if ( $group ) {
			echo '</fieldset>';
		}
		if ( $field['help'] && 'consent' !== $field['type'] ) {
			echo '<p class="bdf-help" id="' . esc_attr( $id ) . '-help">' . esc_html( $field['help'] ) . '</p>';
		}
		echo '<p class="bdf-error" data-bdf-error-for="' . esc_attr( $field['id'] ) . '" hidden></p>';
		echo '</div>';
	}

	/* ---- Validation ------------------------------------------------------ */

	/**
	 * @param array[] $fields Form fields.
	 * @param array   $input  Raw submitted values keyed by field ID.
	 * @return array{0: array, 1: array<string,string>} Clean values and errors.
	 */
	public static function validate( array $fields, array $input, array $files = array() ) {
		$values = array();
		$errors = array();
		foreach ( $fields as $field ) {
			if ( 'heading' === $field['type'] ) {
				continue;
			}
			$id    = $field['id'];
			$raw   = isset( $input[ $id ] ) ? $input[ $id ] : '';
			$value = '';
			$error = '';
			switch ( $field['type'] ) {
				case 'name':
					$raw   = is_array( $raw ) ? $raw : array();
					$value = array(
						'first' => substr( sanitize_text_field( isset( $raw['first'] ) ? $raw['first'] : '' ), 0, 100 ),
						'last'  => substr( sanitize_text_field( isset( $raw['last'] ) ? $raw['last'] : '' ), 0, 100 ),
					);
					if ( $field['required'] && ( '' === $value['first'] || '' === $value['last'] ) ) {
						$error = __( 'Please enter your first and last name.', 'bd-events' );
					}
					if ( '' === $value['first'] && '' === $value['last'] ) {
						$value = '';
					}
					break;
				case 'checkboxes':
					$value = array_values( array_intersect( array_map( 'sanitize_text_field', is_array( $raw ) ? $raw : array() ), $field['options'] ) );
					if ( $field['required'] && ! $value ) {
						$error = __( 'Please choose at least one option.', 'bd-events' );
					}
					break;
				case 'file':
					$file = isset( $files[ $id ] ) ? $files[ $id ] : null;
					if ( ! $file || UPLOAD_ERR_NO_FILE === (int) $file['error'] ) {
						if ( $field['required'] ) {
							$error = __( 'Please attach a file.', 'bd-events' );
						}
						break;
					}
					if ( UPLOAD_ERR_OK !== (int) $file['error'] ) {
						$error = in_array( (int) $file['error'], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ? __( 'This file is too large.', 'bd-events' ) : __( 'The file could not be uploaded. Please try again.', 'bd-events' );
						break;
					}
					$kind  = isset( self::file_kinds()[ $field['accept'] ?? '' ] ) ? $field['accept'] : 'documents';
					$exts  = self::file_kinds()[ $kind ]['ext'];
					$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
					$ext   = strtolower( (string) ( $check['ext'] ? $check['ext'] : pathinfo( $file['name'], PATHINFO_EXTENSION ) ) );
					if ( (int) $file['size'] > self::file_max_bytes( $field ) ) {
						/* translators: %s: size */
						$error = sprintf( __( 'This file is too large. The limit is %s.', 'bd-events' ), size_format( self::file_max_bytes( $field ) ) );
					} elseif ( ! in_array( $ext, $exts, true ) || ! $check['type'] ) {
						/* translators: %s: kinds of file, e.g. "PDF, Word, PowerPoint or Excel" */
						$error = sprintf( __( 'Please choose a file of this type: %s.', 'bd-events' ), self::file_kinds()[ $kind ]['hint'] );
					} else {
						// Stored once every other check has passed; see store_files().
						$value = array(
							'pending' => true,
							'tmp'     => $file['tmp_name'],
							'name'    => sanitize_file_name( $file['name'] ),
							'size'    => (int) $file['size'],
							'type'    => $check['type'],
						);
					}
					break;
				case 'consent':
					$value = is_string( $raw ) && '1' === $raw ? __( 'Yes', 'bd-events' ) : '';
					if ( $field['required'] && '' === $value ) {
						$error = __( 'Please tick this box to continue.', 'bd-events' );
					}
					break;
				default:
					$raw   = is_string( $raw ) ? trim( $raw ) : '';
					$value = 'textarea' === $field['type'] ? substr( sanitize_textarea_field( $raw ), 0, 5000 ) : substr( sanitize_text_field( $raw ), 0, 500 );
					if ( '' === $value ) {
						if ( $field['required'] ) {
							$error = __( 'This field is required.', 'bd-events' );
						}
						break;
					}
					if ( 'email' === $field['type'] && ! is_email( $value ) ) {
						$error = __( 'Please enter a valid email address.', 'bd-events' );
					} elseif ( 'phone' === $field['type'] && ! preg_match( '/^\+?[0-9 ()\-.]{6,24}$/', $value ) ) {
						$error = __( 'Please enter a valid phone number.', 'bd-events' );
					} elseif ( 'number' === $field['type'] && ! is_numeric( $value ) ) {
						$error = __( 'Please enter a number.', 'bd-events' );
					} elseif ( 'date' === $field['type'] && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
						$error = __( 'Please choose a date.', 'bd-events' );
					} elseif ( 'url' === $field['type'] ) {
						$value = esc_url_raw( preg_match( '#^https?://#i', $value ) ? $value : 'https://' . $value );
						if ( ! $value || ! wp_http_validate_url( $value ) ) {
							$error = __( 'Please enter a valid website address.', 'bd-events' );
						}
					} elseif ( in_array( $field['type'], array( 'select', 'radio' ), true ) && ! in_array( $value, $field['options'], true ) ) {
						$error = __( 'Please choose one of the options.', 'bd-events' );
					}
					if ( 'email' === $field['type'] && ! $error ) {
						$value = strtolower( $value );
					}
			}
			if ( $error ) {
				$errors[ $id ] = $error;
			} elseif ( '' !== $value && array() !== $value ) {
				$values[ $id ] = $value;
			}
		}
		return array( $values, $errors );
	}

	/* ---- Spam protection ------------------------------------------------- */

	private static function sign( $time ) {
		return substr( hash_hmac( 'sha256', 'bdf|' . $time, wp_salt( 'nonce' ) ), 0, 20 );
	}

	/**
	 * @return string Empty when the submission looks human, otherwise the reason.
	 */
	private static function spam_check( array $post ) {
		if ( ! empty( $post['bdf_website'] ) ) {
			return 'honeypot';
		}
		$parts = explode( '.', isset( $post['bdf_t'] ) ? (string) $post['bdf_t'] : '' );
		$time  = (int) $parts[0];
		if ( 2 !== count( $parts ) || ! hash_equals( self::sign( $time ), $parts[1] ) ) {
			return 'token';
		}
		// Bots submit instantly; real people take at least a couple of seconds.
		if ( time() - $time < 2 ) {
			return 'too-fast';
		}
		return '';
	}

	private static function ip_hash() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return substr( hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ), 0, 32 );
	}

	/**
	 * At most 8 submissions per visitor every 10 minutes.
	 */
	private static function rate_limited() {
		$key   = 'bdf_rl_' . self::ip_hash();
		$count = (int) get_transient( $key );
		if ( $count >= 8 ) {
			return true;
		}
		set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );
		return false;
	}

	/* ---- Submitting -------------------------------------------------------- */

	public static function ajax() {
		$result = self::handle( wp_unslash( $_POST ), self::uploaded_files() ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- public form, see spam_check().
		wp_send_json( $result, $result['success'] ? 200 : 422 );
	}

	/**
	 * Without JavaScript: process, then return to the page.
	 */
	public static function post() {
		$post   = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- public form, see spam_check().
		$result = self::handle( $post, self::uploaded_files() );
		$page   = isset( $post['bdf_page'] ) ? esc_url_raw( $post['bdf_page'] ) : home_url( '/' );
		$uid    = 'bdf-' . sanitize_key( isset( $post['bdf_context'] ) ? $post['bdf_context'] : '' ) . '-' . absint( isset( $post['bdf_target'] ) ? $post['bdf_target'] : 0 );
		if ( ! $result['success'] ) {
			wp_die( esc_html( $result['message'] ? $result['message'] : implode( ' ', $result['errors'] ) ), esc_html__( 'Please check the form', 'bd-events' ), array( 'back_link' => true ) );
		}
		wp_safe_redirect( add_query_arg( array( 'bdf' => 'sent', 'bdf_id' => $uid ), $page ) . '#' . $uid );
		exit;
	}

	/**
	 * @return array{success:bool, message:string, errors:array, contact?:array}
	 */
	public static function handle( array $post, array $files = array() ) {
		$fail = function ( $message, $errors = array() ) {
			return array(
				'success' => false,
				'message' => $message,
				'errors'  => $errors,
			);
		};

		$spam = self::spam_check( $post );
		if ( 'honeypot' === $spam ) {
			// Look successful so bots don't retry.
			return array( 'success' => true, 'message' => '', 'errors' => array() );
		}
		if ( $spam ) {
			return $fail( __( 'Please wait a moment and try again. If this keeps happening, reload the page.', 'bd-events' ) );
		}
		if ( self::rate_limited() ) {
			return $fail( __( 'Too many submissions from your connection. Please try again in a few minutes.', 'bd-events' ) );
		}
		$human = BDE_Turnstile::check_form( $post );
		if ( '' !== $human ) {
			return $fail( $human );
		}

		$context = isset( $post['bdf_context'] ) && 'event' === $post['bdf_context'] ? 'event' : 'form';
		$target  = isset( $post['bdf_target'] ) ? absint( $post['bdf_target'] ) : 0;
		$input   = isset( $post['f'] ) && is_array( $post['f'] ) ? $post['f'] : array();

		if ( 'event' === $context ) {
			if ( BDE_POST_TYPE !== get_post_type( $target ) || 'publish' !== get_post_status( $target ) || ! bde_event_has_form( $target ) ) {
				return $fail( __( 'This registration form is no longer available.', 'bd-events' ) );
			}
			if ( bde_is_closed( $target ) ) {
				return $fail( __( 'Registration for this event has closed.', 'bd-events' ) );
			}
			$fields = bde_event_fields( $target );
		} else {
			if ( self::POST_TYPE !== get_post_type( $target ) || 'publish' !== get_post_status( $target ) ) {
				return $fail( __( 'This form is no longer available.', 'bd-events' ) );
			}
			$fields = self::form_fields( $target );
		}

		list( $values, $errors ) = self::validate( $fields, $input, $files );
		if ( $errors ) {
			return $fail( __( 'Please check the highlighted fields.', 'bd-events' ), $errors );
		}
		$contact = bde_extract_contact( $fields, $values );

		if ( 'event' === $context && ! empty( $contact['email'] ) && self::already_registered( $target, $contact['email'] ) ) {
			$email_field = '';
			foreach ( $fields as $field ) {
				if ( 'email' === $field['type'] ) {
					$email_field = $field['id'];
					break;
				}
			}
			return $fail( __( 'This email address is already registered for this event.', 'bd-events' ), $email_field ? array( $email_field => __( 'Already registered for this event.', 'bd-events' ) ) : array() );
		}

		$values = self::store_files( $values );
		if ( is_wp_error( $values ) ) {
			return $fail( $values->get_error_message() );
		}

		$entry_id = self::save_entry(
			array(
				'event_id'   => 'event' === $context ? $target : 0,
				'form_id'    => 'form' === $context ? $target : 0,
				'contact'    => $contact,
				'values'     => $values,
				'source_url' => isset( $post['bdf_page'] ) ? esc_url_raw( $post['bdf_page'] ) : '',
			)
		);
		if ( ! $entry_id ) {
			return $fail( __( 'Sorry, something went wrong saving your form. Please try again.', 'bd-events' ) );
		}

		if ( 'event' === $context ) {
			BDE_Contacts::upsert( $contact, 'registration' );
			do_action( 'bde_registration_recorded', $target, $entry_id, $contact );
			$message = '';
		} else {
			$settings = self::form_settings( $target );
			BDE_Contacts::upsert( $contact, 'newsletter' === $settings['type'] ? 'newsletter' : 'form', ! empty( $settings['newsletter'] ) || 'newsletter' === $settings['type'] );
			self::notify( $target, $fields, $values, $contact, $entry_id, isset( $post['bdf_page'] ) ? esc_url_raw( $post['bdf_page'] ) : '' );
			do_action( 'bde_form_submitted', $target, $entry_id, $values, $contact );
			$message = $settings['success'];
		}

		return array(
			'success' => true,
			'message' => $message,
			'errors'  => array(),
			'contact' => array(
				'first_name' => isset( $contact['first_name'] ) ? $contact['first_name'] : '',
				'last_name'  => isset( $contact['last_name'] ) ? $contact['last_name'] : '',
				'email'      => isset( $contact['email'] ) ? $contact['email'] : '',
			),
		);
	}

	private static function already_registered( $event_id, $email ) {
		global $wpdb;
		$t = bde_entries_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE event_id = %d AND email = %s AND status <> 'trash' LIMIT 1", $event_id, $email ) );
	}

	/**
	 * @param array $args event_id, form_id, contact, values, source_url, created_at, legacy_id.
	 * @return int Entry ID, or 0.
	 */
	public static function save_entry( array $args ) {
		global $wpdb;
		$contact = isset( $args['contact'] ) ? $args['contact'] : array();
		$ok      = $wpdb->insert(
			bde_entries_table(),
			array(
				'event_id'   => isset( $args['event_id'] ) ? (int) $args['event_id'] : 0,
				'form_id'    => isset( $args['form_id'] ) ? (int) $args['form_id'] : 0,
				'email'      => isset( $contact['email'] ) ? substr( $contact['email'], 0, 190 ) : '',
				'first_name' => isset( $contact['first_name'] ) ? substr( $contact['first_name'], 0, 100 ) : '',
				'last_name'  => isset( $contact['last_name'] ) ? substr( $contact['last_name'], 0, 100 ) : '',
				'data'       => wp_json_encode( isset( $args['values'] ) ? $args['values'] : array() ),
				'status'     => isset( $args['status'] ) ? $args['status'] : 'new',
				'source_url' => isset( $args['source_url'] ) ? substr( $args['source_url'], 0, 255 ) : '',
				'ip_hash'    => isset( $args['legacy_id'] ) ? '' : self::ip_hash(),
				'legacy_id'  => isset( $args['legacy_id'] ) ? (int) $args['legacy_id'] : 0,
				'created_at' => isset( $args['created_at'] ) ? $args['created_at'] : current_time( 'mysql', true ),
			)
		);
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Uploaded files keyed by field ID ($_FILES['f'] arrives split by property).
	 *
	 * @return array<string, array{name:string, type:string, tmp_name:string, error:int, size:int}>
	 */
	private static function uploaded_files() {
		$out = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- validated per field in validate().
		$f = isset( $_FILES['f'] ) && is_array( $_FILES['f']['name'] ) ? $_FILES['f'] : array();
		foreach ( isset( $f['name'] ) ? $f['name'] : array() as $id => $name ) {
			if ( is_string( $name ) ) {
				$out[ sanitize_key( $id ) ] = array(
					'name'     => $name,
					'type'     => (string) $f['type'][ $id ],
					'tmp_name' => (string) $f['tmp_name'][ $id ],
					'error'    => (int) $f['error'][ $id ],
					'size'     => (int) $f['size'][ $id ],
				);
			}
		}
		return $out;
	}

	/**
	 * Folder for form uploads: not listed, and each file sits in its own random folder.
	 */
	private static function files_dir() {
		$base = trailingslashit( wp_upload_dir()['basedir'] ) . 'bd-form-files';
		if ( ! is_dir( $base ) ) {
			wp_mkdir_p( $base );
			file_put_contents( $base . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			file_put_contents( $base . '/.htaccess', "Options -Indexes\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		return $base;
	}

	/**
	 * Move validated uploads into place and keep only what the entry needs.
	 *
	 * @return array|WP_Error Values with files stored.
	 */
	private static function store_files( array $values ) {
		foreach ( $values as $id => $value ) {
			if ( ! is_array( $value ) || empty( $value['pending'] ) ) {
				continue;
			}
			$rel  = gmdate( 'Y/m' ) . '/' . wp_generate_password( 24, false, false );
			$dir  = self::files_dir() . '/' . $rel;
			$name = wp_unique_filename( wp_mkdir_p( $dir ) ? $dir : self::files_dir(), $value['name'] );
			if ( ! is_uploaded_file( $value['tmp'] ) || ! @move_uploaded_file( $value['tmp'], $dir . '/' . $name ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				return new WP_Error( 'bde_upload', __( 'The file could not be saved. Please try again.', 'bd-events' ) );
			}
			@chmod( $dir . '/' . $name, 0644 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			$values[ $id ] = array(
				'file' => $rel . '/' . $name,
				'name' => $value['name'],
				'size' => $value['size'],
				'type' => $value['type'],
			);
		}
		return $values;
	}

	/**
	 * Download a form upload: admins for site forms, assigned organisers for event registrations.
	 */
	public static function download() {
		global $wpdb;
		$entry_id = isset( $_GET['entry'] ) ? absint( $_GET['entry'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, permission checked below.
		$field    = isset( $_GET['field'] ) ? sanitize_key( wp_unslash( $_GET['field'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$t        = bde_entries_table();
		$entry    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $entry_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$allowed  = $entry && ( $entry->event_id ? bde_user_can_access_event( (int) $entry->event_id ) : current_user_can( 'edit_pages' ) );
		$data     = $entry ? json_decode( (string) $entry->data, true ) : array();
		$file     = isset( $data[ $field ]['file'] ) ? $data[ $field ] : null;
		$path     = $file ? realpath( self::files_dir() . '/' . $file['file'] ) : false;
		if ( ! $allowed || ! $path || 0 !== strpos( $path, realpath( self::files_dir() ) ) || ! is_readable( $path ) ) {
			wp_die( esc_html__( 'This file isn’t available to you.', 'bd-events' ), '', array( 'response' => 403 ) );
		}
		nocache_headers();
		header( 'Content-Type: ' . ( $file['type'] ? $file['type'] : 'application/octet-stream' ) );
		header( 'Content-Disposition: attachment; filename="' . str_replace( '"', '', $file['name'] ) . '"' );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/**
	 * Email the people listed in the form's settings, with Reply-To set to the person who wrote.
	 */
	private static function notify( $form_id, array $fields, array $values, array $contact, $entry_id = 0, $source = '' ) {
		$settings = self::form_settings( $form_id );
		$to       = array_filter( array_map( 'trim', explode( ',', (string) $settings['notify'] ) ), 'is_email' );
		if ( ! $to ) {
			return;
		}
		$rows = '';
		foreach ( bde_field_labels( $fields ) as $id => $label ) {
			if ( isset( $values[ $id ] ) ) {
				$cell = is_array( $values[ $id ] ) && isset( $values[ $id ]['file'] )
					? '<a href="' . esc_url( bde_file_url( $entry_id, $id ) ) . '" style="color:#c8102e;font-weight:bold">' . esc_html( $values[ $id ]['name'] ) . '</a> <span style="color:#646a77">(' . esc_html( size_format( $values[ $id ]['size'] ) ) . ')</span>'
					: nl2br( esc_html( bde_format_value( $values[ $id ] ) ) );
				$rows .= '<tr><td style="padding:10px 14px;border-bottom:1px solid #eee;color:#646a77;font-size:13px;width:34%;vertical-align:top">' . esc_html( $label ) . '</td><td style="padding:10px 14px;border-bottom:1px solid #eee;font-size:15px;color:#0b0d12">' . $cell . '</td></tr>';
			}
		}
		if ( $source ) {
			// The same form can sit on several pages; say which one this came from.
			$rows .= '<tr><td style="padding:10px 14px;border-bottom:1px solid #eee;color:#646a77;font-size:13px;width:34%;vertical-align:top">' . esc_html__( 'Sent from', 'bd-events' ) . '</td><td style="padding:10px 14px;border-bottom:1px solid #eee;font-size:15px;color:#0b0d12"><a href="' . esc_url( $source ) . '" style="color:#c8102e">' . esc_html( bde_source_label( $source ) ) . '</a></td></tr>';
		}
		$title   = get_the_title( $form_id );
		/* translators: %s: form name */
		$subject = sprintf( __( 'New submission: %s', 'bd-events' ), $title );
		$body    = BDE_Mail_Queue::wrap(
			'<h2 style="margin:0 0 6px;font-size:22px">' . esc_html( $subject ) . '</h2><p style="margin:0 0 18px;color:#646a77">' . esc_html( wp_date( 'j M Y, g:i a' ) ) . '</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #eee;border-radius:10px;font-family:Arial,sans-serif">' . $rows . '</table>'
			. '<p style="margin:20px 0 0"><a href="' . esc_url( admin_url( 'edit.php?post_type=' . self::POST_TYPE . '&page=bde-entries&form=' . (int) $form_id ) ) . '" style="color:#c8102e;font-weight:bold">' . esc_html__( 'See all entries', 'bd-events' ) . '</a></p>',
			''
		);
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		if ( ! empty( $contact['email'] ) ) {
			$name      = trim( ( isset( $contact['first_name'] ) ? $contact['first_name'] : '' ) . ' ' . ( isset( $contact['last_name'] ) ? $contact['last_name'] : '' ) );
			$headers[] = 'Reply-To: ' . ( $name ? str_replace( array( "\r", "\n", '<', '>', ',' ), '', $name ) . ' ' : '' ) . '<' . $contact['email'] . '>';
		}
		wp_mail( $to, $subject, $body, $headers );
	}
}
