<?php
/**
 * Dashboard building blocks shared by the admin Dashboard and the organiser
 * dashboard, so both look and behave the same:
 * a compact greeting bar, number tiles with trends, the next event with a live
 * countdown, an events list with tabs and search, a registrations chart with
 * 7 / 14 / 30 day views, and the latest sign-ups.
 *
 * Markup uses .bdi-* classes (assets/insights.css); assets/insights.js adds the
 * count-up, countdown, chart ranges and list filtering.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Insights {

	public static function assets() {
		wp_enqueue_style( 'bde-insights', BDE_URL . 'assets/insights.css', array(), BDE_VERSION );
		wp_enqueue_script( 'bde-insights', BDE_URL . 'assets/insights.js', array(), BDE_VERSION, true );
	}

	/* ---- Data ----------------------------------------------------------- */

	/**
	 * Registrations per day (site time) for the last $days days, oldest first.
	 *
	 * @param int[]|null $event_ids Limit to these events; null for all.
	 * @return array<string, int> Y-m-d => count.
	 */
	public static function daily( $event_ids = null, $days = 60 ) {
		$out = array();
		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$out[ wp_date( 'Y-m-d', time() - $i * DAY_IN_SECONDS ) ] = 0;
		}
		if ( is_array( $event_ids ) && ! $event_ids ) {
			return $out;
		}
		global $wpdb;
		$t     = bde_entries_table();
		$since = gmdate( 'Y-m-d H:i:s', time() - ( $days + 1 ) * DAY_IN_SECONDS );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$times = $wpdb->get_col( $wpdb->prepare( "SELECT created_at FROM $t WHERE event_id > 0 AND status <> 'trash' AND created_at >= %s" . bde_event_filter_sql( $event_ids ), $since ) );
		foreach ( $times as $utc ) {
			$key = get_date_from_gmt( $utc, 'Y-m-d' );
			if ( isset( $out[ $key ] ) ) {
				++$out[ $key ];
			}
		}
		return $out;
	}

	/**
	 * Registrations per event in one query.
	 *
	 * @return array<int, int>
	 */
	public static function counts( array $event_ids ) {
		if ( ! $event_ids ) {
			return array();
		}
		global $wpdb;
		$t    = bde_entries_table();
		$rows = $wpdb->get_results( "SELECT event_id, COUNT(*) AS n FROM $t WHERE status <> 'trash'" . bde_event_filter_sql( $event_ids ) . ' GROUP BY event_id' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- integers only.
		return wp_list_pluck( $rows, 'n', 'event_id' );
	}

	/**
	 * Events as list rows, grouped into Upcoming, Needs attention and Past.
	 *
	 * @param WP_Post[] $events
	 * @param callable  $url    event ID => link for the row.
	 * @return array{upcoming: array[], attention: array[], past: array[]}
	 */
	public static function event_rows( array $events, callable $url ) {
		$counts = self::counts( array_map( 'intval', wp_list_pluck( $events, 'ID' ) ) );
		$groups = array(
			'upcoming'  => array(),
			'attention' => array(),
			'past'      => array(),
		);
		foreach ( $events as $event ) {
			$id    = (int) $event->ID;
			$e     = bde_get_event( $id );
			$past  = 'closed' === bde_event_state( $id );
			$mode  = (string) get_post_meta( $id, '_bde_reg_mode', true );
			$ready = $e['has_form'] || $e['external_url'] || 'none' === $mode;
			if ( $past ) {
				$pill = array( 'muted', __( 'Ended', 'bd-events' ) );
			} elseif ( bde_is_closed( $id ) ) {
				$pill = array( 'muted', __( 'Closed', 'bd-events' ) );
			} elseif ( $e['has_form'] ) {
				$pill = array( 'ok', __( 'Form', 'bd-events' ) );
			} elseif ( $e['external_url'] ) {
				$pill = array( 'ok', __( 'Link', 'bd-events' ) );
			} elseif ( 'none' === $mode ) {
				$pill = array( 'muted', __( 'Info only', 'bd-events' ) );
			} else {
				$pill = array( 'warn', __( 'No sign-up', 'bd-events' ) );
			}
			$row = array(
				'id'    => $id,
				'title' => html_entity_decode( get_the_title( $id ), ENT_QUOTES ),
				'start' => (int) $e['start'],
				'meta'  => implode( ' · ', array_filter( array( $e['start'] ? wp_date( 'g:i a', $e['start'] ) : '', bde_location( $id ) ) ) ),
				'count' => isset( $counts[ $id ] ) ? (int) $counts[ $id ] : 0,
				'pill'  => $pill,
				'url'   => $url( $id ),
				'draft' => 'publish' !== $event->post_status,
			);
			if ( $past ) {
				$groups['past'][] = $row;
				continue;
			}
			$groups['upcoming'][] = $row;
			// Drafts are parked on purpose, so only live and scheduled events can need attention.
			if ( ! $ready && ! bde_is_closed( $id ) && in_array( $event->post_status, array( 'publish', 'future' ), true ) ) {
				$groups['attention'][] = $row;
			}
		}
		usort(
			$groups['upcoming'],
			function ( $a, $b ) {
				return ( $a['start'] ? $a['start'] : PHP_INT_MAX ) - ( $b['start'] ? $b['start'] : PHP_INT_MAX );
			}
		);
		$groups['attention'] = array_values(
			array_filter(
				$groups['upcoming'],
				function ( $row ) use ( $groups ) {
					return in_array( $row['id'], wp_list_pluck( $groups['attention'], 'id' ), true );
				}
			)
		);
		usort(
			$groups['past'],
			function ( $a, $b ) {
				return $b['start'] - $a['start'];
			}
		);
		return $groups;
	}

	/* ---- Pieces --------------------------------------------------------- */

	public static function icon( $name, $size = 18 ) {
		$paths = array(
			'calendar' => '<rect x="3" y="4.5" width="18" height="16" rx="2.5"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/>',
			'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
			'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6 6 0 0 0-4-5.6"/>',
			'trend'    => '<path d="M3 17l6-6 4 4 8-8M15 7h6v6"/>',
			'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
			'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'search'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
			'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
			'plus'     => '<path d="M12 5v14M5 12h14"/>',
			'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
			'pin'      => '<path d="M12 21s-7-6.1-7-11.5a7 7 0 0 1 14 0C19 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
			'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M14 6l4 4"/>',
			'camera'   => '<rect x="3" y="5" width="18" height="15" rx="2.5"/><circle cx="12" cy="12.5" r="3.5"/><path d="M8 5l1.5-2h5L16 5"/>',
			'mic'      => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>',
			'form'     => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
			'home'     => '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/>',
			'shield'   => '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/>',
			'spark'    => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M5.6 5.6l2.8 2.8M15.6 15.6l2.8 2.8M5.6 18.4l2.8-2.8M15.6 8.4l2.8-2.8"/>',
		);
		return '<svg class="bdi-icon" viewBox="0 0 24 24" width="' . (int) $size . '" height="' . (int) $size . '" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( isset( $paths[ $name ] ) ? $paths[ $name ] : '' ) . '</svg>';
	}

	private static function greeting() {
		$hour = (int) wp_date( 'G' );
		if ( $hour < 12 ) {
			return __( 'Good morning', 'bd-events' );
		}
		return $hour < 17 ? __( 'Good afternoon', 'bd-events' ) : __( 'Good evening', 'bd-events' );
	}

	/**
	 * Greeting bar.
	 *
	 * @param string  $name    First name to greet.
	 * @param string  $lead    One line under the greeting.
	 * @param array[] $actions [label, url, icon, primary?, new_tab?]
	 */
	public static function hero( $name, $lead, array $actions ) {
		?>
		<header class="bdi-hero">
			<div class="bdi-hero__copy">
				<p class="bdi-hero__date"><span class="bdi-live" aria-hidden="true"></span><?php echo esc_html( wp_date( 'l, j F Y' ) ); ?></p>
				<h1 class="bdi-hero__title"><?php echo esc_html( self::greeting() ); ?>, <span><?php echo esc_html( $name ); ?></span></h1>
				<p class="bdi-hero__lead"><?php echo esc_html( $lead ); ?></p>
			</div>
			<?php if ( $actions ) : ?>
				<div class="bdi-hero__actions">
					<?php foreach ( $actions as $a ) : ?>
						<a class="bdi-btn<?php echo ! empty( $a[3] ) ? ' bdi-btn--accent' : ' bdi-btn--glass'; ?>" href="<?php echo esc_url( $a[1] ); ?>"<?php echo ! empty( $a[4] ) ? ' target="_blank"' : ''; ?>><?php echo self::icon( $a[2], 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $a[0] ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</header>
		<?php
	}

	/**
	 * Number tiles.
	 *
	 * @param array[] $tiles Each: label, value (int) or text (string), icon, url?, note?, delta? (int, vs previous period), spark? (int[]), accent? (bool).
	 */
	public static function kpis( array $tiles ) {
		?>
		<section class="bdi-kpis" aria-label="<?php esc_attr_e( 'Key numbers', 'bd-events' ); ?>">
			<?php foreach ( $tiles as $tile ) : ?>
				<?php $tag = empty( $tile['url'] ) ? 'div' : 'a'; ?>
				<<?php echo esc_attr( $tag ); ?> class="bdi-kpi<?php echo ! empty( $tile['accent'] ) ? ' bdi-kpi--accent' : ''; ?>"<?php echo 'a' === $tag ? ' href="' . esc_url( $tile['url'] ) . '"' : ''; ?>>
					<span class="bdi-kpi__top">
						<span class="bdi-kpi__icon"><?php echo self::icon( $tile['icon'], 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<span class="bdi-kpi__label"><?php echo esc_html( $tile['label'] ); ?></span>
					</span>
					<span class="bdi-kpi__row">
						<?php if ( isset( $tile['text'] ) ) : ?>
							<strong class="bdi-kpi__value bdi-kpi__value--text"><?php echo esc_html( $tile['text'] ); ?></strong>
						<?php else : ?>
							<strong class="bdi-kpi__value" data-bdi-count="<?php echo (int) $tile['value']; ?>"><?php echo esc_html( number_format_i18n( (int) $tile['value'] ) ); ?></strong>
						<?php endif; ?>
						<?php if ( ! empty( $tile['spark'] ) ) : ?>
							<?php echo self::sparkline( $tile['spark'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php endif; ?>
					</span>
					<?php if ( isset( $tile['delta'] ) ) : ?>
						<?php $delta = (int) $tile['delta']; ?>
						<span class="bdi-kpi__note"><span class="bdi-delta bdi-delta--<?php echo $delta > 0 ? 'up' : ( $delta < 0 ? 'down' : 'flat' ); ?>"><?php echo esc_html( ( $delta > 0 ? '+' : '' ) . number_format_i18n( $delta ) ); ?></span> <?php echo esc_html( isset( $tile['note'] ) ? $tile['note'] : __( 'vs previous 7 days', 'bd-events' ) ); ?></span>
					<?php elseif ( ! empty( $tile['note'] ) ) : ?>
						<span class="bdi-kpi__note"><?php echo esc_html( $tile['note'] ); ?></span>
					<?php endif; ?>
				</<?php echo esc_attr( $tag ); ?>>
			<?php endforeach; ?>
		</section>
		<?php
	}

	private static function sparkline( array $values ) {
		$values = array_values( $values );
		$n      = count( $values );
		$max    = max( 1, max( $values ) );
		$points = array();
		foreach ( $values as $i => $v ) {
			$points[] = round( $i / max( 1, $n - 1 ) * 100, 1 ) . ',' . round( 28 - $v / $max * 24, 1 );
		}
		$line = implode( ' ', $points );
		return '<svg class="bdi-spark" viewBox="0 0 100 30" preserveAspectRatio="none" aria-hidden="true"><polygon points="0,30 ' . esc_attr( $line ) . ' 100,30"/><polyline points="' . esc_attr( $line ) . '"/></svg>';
	}

	/**
	 * The next event, with a live countdown.
	 *
	 * @param array[] $links [label, url, primary?, new_tab?]
	 */
	public static function next_up( $event_id, array $links, $empty_text = '', $empty_link = array() ) {
		if ( ! $event_id ) {
			?>
			<section class="bdi-panel bdi-next bdi-next--empty">
				<span class="bdi-next__ghost"><?php echo self::icon( 'calendar', 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<div>
					<h2 class="bdi-panel__title"><?php esc_html_e( 'Nothing scheduled', 'bd-events' ); ?></h2>
					<p class="bdi-muted"><?php echo esc_html( $empty_text ); ?></p>
					<?php if ( $empty_link ) : ?>
						<a class="bdi-btn bdi-btn--accent" href="<?php echo esc_url( $empty_link[1] ); ?>"><?php echo esc_html( $empty_link[0] ); ?></a>
					<?php endif; ?>
				</div>
			</section>
			<?php
			return;
		}
		$e     = bde_get_event( $event_id );
		$count = bde_count_registrations( $event_id );
		$week  = bde_count_registrations_since( time() - 7 * DAY_IN_SECONDS, array( $event_id ) );
		$live  = $e['start'] && $e['start'] <= time();
		?>
		<section class="bdi-panel bdi-next">
			<div class="bdi-next__poster">
				<?php
				if ( has_post_thumbnail( $event_id ) ) {
					echo get_the_post_thumbnail( $event_id, 'medium', array( 'alt' => '' ) );
				}
				?>
			</div>
			<div class="bdi-next__body">
				<p class="bdi-next__label"><span class="bdi-live" aria-hidden="true"></span><?php $live ? esc_html_e( 'Happening now', 'bd-events' ) : esc_html_e( 'Next up', 'bd-events' ); ?></p>
				<h2 class="bdi-next__title"><?php echo esc_html( get_the_title( $event_id ) ); ?></h2>
				<p class="bdi-next__meta">
					<span><?php echo self::icon( 'calendar', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( bde_format_date_range( $event_id ) ); ?></span>
					<?php if ( bde_location( $event_id ) ) : ?>
						<span><?php echo self::icon( 'pin', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( bde_location( $event_id ) ); ?></span>
					<?php endif; ?>
				</p>
				<div class="bdi-next__stats">
					<?php if ( ! $live && $e['start'] ) : ?>
						<div class="bdi-countdown" data-bdi-countdown="<?php echo (int) $e['start']; ?>" aria-label="<?php esc_attr_e( 'Time until the event starts', 'bd-events' ); ?>">
							<?php
							$left = max( 0, $e['start'] - time() );
							foreach ( array(
								'd' => array( floor( $left / DAY_IN_SECONDS ), __( 'days', 'bd-events' ) ),
								'h' => array( floor( ( $left % DAY_IN_SECONDS ) / HOUR_IN_SECONDS ), __( 'hrs', 'bd-events' ) ),
								'm' => array( floor( ( $left % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS ), __( 'min', 'bd-events' ) ),
								's' => array( $left % MINUTE_IN_SECONDS, __( 'sec', 'bd-events' ) ),
							) as $unit => $part ) :
								?>
								<span><strong data-unit="<?php echo esc_attr( $unit ); ?>"><?php echo esc_html( str_pad( (string) (int) $part[0], 2, '0', STR_PAD_LEFT ) ); ?></strong><em><?php echo esc_html( $part[1] ); ?></em></span>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<div class="bdi-next__count">
						<strong data-bdi-count="<?php echo (int) $count; ?>"><?php echo esc_html( number_format_i18n( $count ) ); ?></strong>
						<span><?php esc_html_e( 'registered', 'bd-events' ); ?><?php echo $week ? ' · <b>+' . esc_html( number_format_i18n( $week ) ) . '</b> ' . esc_html__( 'this week', 'bd-events' ) : ''; ?></span>
					</div>
				</div>
				<div class="bdi-next__actions">
					<?php foreach ( $links as $link ) : ?>
						<a class="bdi-btn<?php echo ! empty( $link[2] ) ? ' bdi-btn--ink' : ' bdi-btn--line'; ?>" href="<?php echo esc_url( $link[1] ); ?>"<?php echo ! empty( $link[3] ) ? ' target="_blank"' : ''; ?>><?php echo esc_html( $link[0] ); ?></a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
		<?php
	}

	/**
	 * Events with Upcoming / Needs attention / Past tabs and a search box.
	 *
	 * @param array $groups From event_rows().
	 */
	public static function events( array $groups, $title, $all_link = array() ) {
		$tabs = array(
			'upcoming'  => __( 'Upcoming', 'bd-events' ),
			'attention' => __( 'Needs attention', 'bd-events' ),
			'past'      => __( 'Past', 'bd-events' ),
		);
		?>
		<section class="bdi-panel bdi-events" data-bdi-events>
			<header class="bdi-panel__head">
				<h2 class="bdi-panel__title"><?php echo esc_html( $title ); ?></h2>
				<?php if ( $all_link ) : ?>
					<a class="bdi-link" href="<?php echo esc_url( $all_link[1] ); ?>"><?php echo esc_html( $all_link[0] ); ?> <?php echo self::icon( 'arrow', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endif; ?>
			</header>
			<div class="bdi-events__tools">
				<div class="bdi-tabs" role="tablist">
					<?php foreach ( $tabs as $key => $label ) : ?>
						<?php
						if ( 'attention' === $key && ! $groups['attention'] ) {
							continue;
						}
						?>
						<button type="button" role="tab" class="bdi-tab<?php echo 'upcoming' === $key ? ' is-active' : ''; ?><?php echo 'attention' === $key ? ' bdi-tab--warn' : ''; ?>" aria-selected="<?php echo 'upcoming' === $key ? 'true' : 'false'; ?>" data-bdi-tab="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?> <span><?php echo count( $groups[ $key ] ); ?></span></button>
					<?php endforeach; ?>
				</div>
				<label class="bdi-search">
					<?php echo self::icon( 'search', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="search" placeholder="<?php esc_attr_e( 'Find an event…', 'bd-events' ); ?>" aria-label="<?php esc_attr_e( 'Find an event', 'bd-events' ); ?>" data-bdi-search>
				</label>
			</div>
			<?php foreach ( $tabs as $key => $label ) : ?>
				<ul class="bdi-list" data-bdi-list="<?php echo esc_attr( $key ); ?>" <?php echo 'upcoming' === $key ? '' : 'hidden'; ?>>
					<?php foreach ( $groups[ $key ] as $row ) : ?>
						<li>
							<a class="bdi-row" href="<?php echo esc_url( $row['url'] ); ?>">
								<span class="bdi-date<?php echo 'past' === $key ? ' bdi-date--past' : ''; ?>">
									<strong><?php echo esc_html( $row['start'] ? wp_date( 'j', $row['start'] ) : '–' ); ?></strong>
									<em><?php echo esc_html( $row['start'] ? wp_date( 'M', $row['start'] ) : '' ); ?></em>
								</span>
								<span class="bdi-row__main">
									<span class="bdi-row__title"><?php echo esc_html( $row['title'] ); ?><?php echo $row['draft'] ? ' <i>' . esc_html__( 'Draft', 'bd-events' ) . '</i>' : ''; ?></span>
									<span class="bdi-row__meta"><?php echo esc_html( ( $row['start'] && wp_date( 'Y', $row['start'] ) !== wp_date( 'Y' ) ? wp_date( 'Y', $row['start'] ) . ' · ' : '' ) . $row['meta'] ); ?></span>
								</span>
								<span class="bdi-row__count" title="<?php esc_attr_e( 'Registered', 'bd-events' ); ?>"><?php echo self::icon( 'users', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( number_format_i18n( $row['count'] ) ); ?></span>
								<span class="bdi-pill bdi-pill--<?php echo esc_attr( $row['pill'][0] ); ?>"><?php echo esc_html( $row['pill'][1] ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endforeach; ?>
			<p class="bdi-list__empty" data-bdi-empty <?php echo $groups['upcoming'] ? 'hidden' : ''; ?>><?php esc_html_e( 'No events here.', 'bd-events' ); ?></p>
		</section>
		<?php
	}

	/**
	 * Registrations chart: switch between 7, 14 and 30 days; hover a bar for the day.
	 *
	 * @param array<string,int> $daily From daily() (60 days, so each range can compare with the one before).
	 */
	public static function chart( array $daily ) {
		$points = array();
		foreach ( $daily as $day => $count ) {
			$ts       = strtotime( $day . ' 12:00' );
			$points[] = array(
				'd' => wp_date( 'j', $ts ),
				'l' => wp_date( 'D j M', $ts ),
				'n' => (int) $count,
			);
		}
		?>
		<section class="bdi-panel bdi-chart" data-bdi-chart='<?php echo esc_attr( wp_json_encode( $points ) ); ?>'>
			<header class="bdi-panel__head">
				<h2 class="bdi-panel__title"><?php esc_html_e( 'Registrations', 'bd-events' ); ?></h2>
				<div class="bdi-seg" role="group" aria-label="<?php esc_attr_e( 'Period', 'bd-events' ); ?>">
					<button type="button" data-range="7"><?php esc_html_e( '7D', 'bd-events' ); ?></button>
					<button type="button" data-range="14" class="is-active"><?php esc_html_e( '14D', 'bd-events' ); ?></button>
					<button type="button" data-range="30"><?php esc_html_e( '30D', 'bd-events' ); ?></button>
				</div>
			</header>
			<div class="bdi-chart__summary">
				<strong data-bdi-chart-total>0</strong>
				<span><span data-bdi-chart-delta class="bdi-delta"></span> <span data-bdi-chart-caption><?php esc_html_e( 'in the last 14 days', 'bd-events' ); ?></span></span>
			</div>
			<div class="bdi-chart__plot">
				<ol class="bdi-bars" data-bdi-bars aria-label="<?php esc_attr_e( 'Registrations per day', 'bd-events' ); ?>"></ol>
				<span class="bdi-tip" data-bdi-tip hidden></span>
			</div>
		</section>
		<?php
	}

	/**
	 * Latest sign-ups.
	 *
	 * @param array[] $recent From bde_recent_registrations().
	 */
	public static function feed( array $recent, $title, $link = array() ) {
		$colours = array( '#c8102e', '#0b0d12', '#13795b', '#a15c00', '#3b4cc0', '#7a2e8e' );
		?>
		<section class="bdi-panel bdi-feed">
			<header class="bdi-panel__head">
				<h2 class="bdi-panel__title"><?php echo esc_html( $title ); ?></h2>
				<?php if ( $link && $recent ) : ?>
					<a class="bdi-link" href="<?php echo esc_url( $link[1] ); ?>"><?php echo esc_html( $link[0] ); ?> <?php echo self::icon( 'arrow', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endif; ?>
			</header>
			<?php if ( $recent ) : ?>
				<ul class="bdi-feed__list">
					<?php foreach ( $recent as $item ) : ?>
						<?php $initial = mb_strtoupper( mb_substr( $item['name'], 0, 1 ) ); ?>
						<li>
							<span class="bdi-avatar" style="--c: <?php echo esc_attr( $colours[ abs( crc32( $item['email'] ? $item['email'] : $item['name'] ) ) % count( $colours ) ] ); ?>" aria-hidden="true"><?php echo esc_html( $initial ); ?></span>
							<span class="bdi-feed__text">
								<strong><?php echo esc_html( $item['name'] ); ?></strong>
								<span><?php echo esc_html( get_the_title( $item['event'] ) ); ?></span>
							</span>
							<time datetime="<?php echo esc_attr( gmdate( 'c', $item['time'] ) ); ?>"><?php echo esc_html( human_time_diff( $item['time'] ) ); ?></time>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<div class="bdi-empty">
					<?php echo self::icon( 'users', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<p><?php esc_html_e( 'No sign-ups yet. They’ll appear here as they come in.', 'bd-events' ); ?></p>
				</div>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * Shortcut chips.
	 *
	 * @param array[] $items [label, url, icon, note?]
	 */
	/**
	 * A link to hand out, with a copy button: e.g. the organiser dashboard for new organisers.
	 *
	 * @param array $links Extra buttons: array( label, url, icon ).
	 */
	public static function share_link( $title, $text, $url, array $links = array() ) {
		$id = 'bdi-share-' . wp_unique_id();
		?>
		<section class="bdi-share" data-bdi-share>
			<span class="bdi-share__icon" aria-hidden="true"><?php echo self::icon( 'shield', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<div class="bdi-share__copy">
				<h2 class="bdi-share__title"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $title ); ?></label></h2>
				<p class="bdi-share__text"><?php echo esc_html( $text ); ?></p>
			</div>
			<div class="bdi-share__field">
				<input type="text" id="<?php echo esc_attr( $id ); ?>" class="bdi-share__url" value="<?php echo esc_url( $url ); ?>" readonly data-bdi-share-url>
				<button type="button" class="bdi-btn bdi-btn--accent bdi-share__btn" data-bdi-share-copy data-done="<?php esc_attr_e( 'Copied!', 'bd-events' ); ?>">
					<svg class="bdi-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="12" height="12" rx="2.5"/><path d="M5 15H4.5A1.5 1.5 0 0 1 3 13.5v-9A1.5 1.5 0 0 1 4.5 3h9A1.5 1.5 0 0 1 15 4.5V5"/></svg>
					<span data-bdi-share-label><?php esc_html_e( 'Copy link', 'bd-events' ); ?></span>
				</button>
			</div>
			<?php if ( $links ) : ?>
				<div class="bdi-share__links">
					<?php foreach ( $links as $link ) : ?>
						<a class="bdi-btn bdi-btn--line" href="<?php echo esc_url( $link[1] ); ?>"<?php echo 'external' === $link[2] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo self::icon( $link[2], 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $link[0] ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>
		<?php
	}

	public static function shortcuts( array $items ) {
		?>
		<nav class="bdi-shortcuts" aria-label="<?php esc_attr_e( 'Shortcuts', 'bd-events' ); ?>">
			<?php foreach ( $items as $item ) : ?>
				<a class="bdi-shortcut" href="<?php echo esc_url( $item[1] ); ?>">
					<span class="bdi-shortcut__icon"><?php echo self::icon( $item[2], 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<span class="bdi-shortcut__text"><strong><?php echo esc_html( $item[0] ); ?></strong><?php echo ! empty( $item[3] ) ? '<small>' . esc_html( $item[3] ) . '</small>' : ''; ?></span>
				</a>
			<?php endforeach; ?>
		</nav>
		<?php
	}
}
