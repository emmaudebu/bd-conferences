<?php
/**
 * The email body editor used wherever the site sends email: a visual editor or HTML code,
 * with placeholder buttons. Used by the auto-reply settings, each event's auto-reply and
 * the organiser dashboard's "Email registrants" tab.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Email_Editor {

	public static function assets() {
		wp_enqueue_style( 'bde-email-editor', BDE_URL . 'assets/email-editor.css', array(), BDE_VERSION );
		wp_enqueue_script( 'bde-email-editor', BDE_URL . 'assets/email-editor.js', array(), BDE_VERSION, true );
	}

	/**
	 * Visual editor or HTML code, with placeholder chips and (for the auto-reply) a preview button.
	 *
	 * @param array $args {
	 *     @type string $id           Editor ID (lowercase letters and underscores).
	 *     @type string $format_name  Field names.
	 *     @type string $message_name
	 *     @type string $html_name
	 *     @type string $format       'visual' or 'html'.
	 *     @type string $message      Visual editor content.
	 *     @type string $html         HTML code.
	 *     @type int    $event_id     Event used for the preview (0 = next event).
	 *     @type string $default      Default message offered as a starting point (event screen).
	 *     @type bool   $preview      Show "Preview email" (the auto-reply in its branded template).
	 *     @type string $html_hint    What happens to pasted HTML.
	 * }
	 */
	public static function render( array $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'format'    => 'visual',
				'message'   => '',
				'html'      => '',
				'event_id'  => 0,
				'default'   => '',
				'preview'   => true,
				'html_hint' => __( 'Paste a complete email design. It’s sent exactly as written, without the BusinessDay frame. Scripts and forms are removed.', 'bd-events' ),
			)
		);
		$html_mode = 'html' === $args['format'];
		?>
		<div class="bde-mail" data-bde-email-editor data-preview-url="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'bde_preview_autoreply' ) ); ?>" data-event="<?php echo (int) $args['event_id']; ?>" data-editor="<?php echo esc_attr( $args['id'] ); ?>">
			<div class="bde-mail__head">
				<span class="bde-mail__label"><?php esc_html_e( 'Message', 'bd-events' ); ?></span>
				<div class="bde-mail__seg" role="radiogroup" aria-label="<?php esc_attr_e( 'Email format', 'bd-events' ); ?>">
					<label class="<?php echo $html_mode ? '' : 'is-active'; ?>"><input type="radio" name="<?php echo esc_attr( $args['format_name'] ); ?>" value="visual" <?php checked( ! $html_mode ); ?>>
						<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7V5h16v2M9 19h6M12 5v14"/></svg><?php esc_html_e( 'Visual editor', 'bd-events' ); ?></label>
					<label class="<?php echo $html_mode ? 'is-active' : ''; ?>"><input type="radio" name="<?php echo esc_attr( $args['format_name'] ); ?>" value="html" <?php checked( $html_mode ); ?>>
						<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M8 7l-5 5 5 5M16 7l5 5-5 5M14 4l-4 16"/></svg><?php esc_html_e( 'HTML code', 'bd-events' ); ?></label>
				</div>
			</div>

			<div class="bde-mail__pane" data-bde-mail-pane="visual" <?php echo $html_mode ? 'hidden' : ''; ?>>
				<?php if ( $args['default'] && '' === trim( wp_strip_all_tags( $args['message'] ) ) ) : ?>
					<p class="bde-mail__default" data-bde-mail-default-note>
						<span><?php esc_html_e( 'Empty, so the default message is sent.', 'bd-events' ); ?></span>
						<button type="button" class="bde-mail__textbtn" data-bde-mail-default="<?php echo esc_attr( $args['default'] ); ?>"><?php esc_html_e( 'Start from the default', 'bd-events' ); ?></button>
					</p>
				<?php endif; ?>
				<?php
				// No Text tab here (HTML has its own mode), so always open the editor in visual mode.
				$visual = function () {
					return 'tinymce';
				};
				add_filter( 'wp_default_editor', $visual );
				wp_editor(
					$args['message'],
					$args['id'],
					array(
						'textarea_name' => $args['message_name'],
						'textarea_rows' => 12,
						'media_buttons' => current_user_can( 'upload_files' ),
						'quicktags'     => false,
						'teeny'         => false,
						'tinymce'       => array(
							'toolbar1'      => 'formatselect,bold,italic,underline,forecolor,|,bullist,numlist,blockquote,|,alignleft,aligncenter,alignright,|,link,unlink,hr,|,removeformat,undo,redo',
							'toolbar2'      => '',
							'block_formats' => 'Paragraph=p;Heading=h2;Subheading=h3',
							'content_style' => 'body.mce-content-body{font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.6;color:#0b0d12;max-width:560px;margin:20px auto;padding:0 8px}h2{font-size:24px;line-height:1.2;margin:.6em 0 .4em}h3{font-size:19px;margin:.6em 0 .3em}a{color:#c8102e}blockquote{margin:1em 0;padding:4px 16px;border-left:4px solid #c8102e;color:#3a3f4a}',
							'height'        => 340,
							'statusbar'     => false,
						),
					)
				);
				remove_filter( 'wp_default_editor', $visual );
				?>
			</div>

			<div class="bde-mail__pane bde-mail__code" data-bde-mail-pane="html" <?php echo $html_mode ? '' : 'hidden'; ?>>
				<textarea name="<?php echo esc_attr( $args['html_name'] ); ?>" rows="18" spellcheck="false" data-bde-mail-html aria-label="<?php esc_attr_e( 'Email HTML', 'bd-events' ); ?>" placeholder="<?php echo esc_attr( "<table width=\"100%\" style=\"background:#f4f0e8\">\n  <tr><td align=\"center\">\n    <h1>Hi {first_name}</h1>\n    <p>You’re registered for {event}.</p>\n  </td></tr>\n</table>" ); ?>"><?php echo esc_textarea( $args['html'] ); ?></textarea>
				<div class="bde-mail__live">
					<span><?php esc_html_e( 'Live preview', 'bd-events' ); ?></span>
					<iframe sandbox title="<?php esc_attr_e( 'Email preview', 'bd-events' ); ?>" data-bde-mail-frame></iframe>
				</div>
				<p class="bde-mail__hint"><?php echo esc_html( $args['html_hint'] ); ?></p>
			</div>

			<div class="bde-mail__foot">
				<div class="bde-mail__chips">
					<span><?php esc_html_e( 'Insert', 'bd-events' ); ?></span>
					<?php foreach ( BDE_Confirmations::placeholders() as $code => $label ) : ?>
						<button type="button" data-bde-mail-insert="<?php echo esc_attr( $code ); ?>" title="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php endforeach; ?>
				</div>
				<?php if ( $args['preview'] ) : ?>
					<button type="button" class="bde-mail__preview" data-bde-mail-preview>
						<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
						<?php esc_html_e( 'Preview email', 'bd-events' ); ?>
					</button>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
