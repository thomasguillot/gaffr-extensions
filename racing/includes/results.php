<?php
/**
 * The block for results: a race, a qualifying session, the classes of an endurance race,
 * a stage of a rally or its overall classification.
 *
 * @package gaffr-racing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Widths of the block, in em, from which a column can show. The stylesheet has a container
 * query for each of them.
 */
const GAFFR_RACING_STEPS = array( 16, 18, 20, 22, 24, 26, 28, 30, 32, 34, 36, 38, 40, 44, 48, 52, 56, 60, 66, 72, 80 );

/**
 * Longest text next to the name that stays on one line. A time has up to 11 characters, and
 * a reason for a retirement can have more.
 */
const GAFFR_RACING_LONG = 11;

/**
 * Read a text of a row or of the attributes.
 *
 * @param mixed      $source Row or attributes.
 * @param string|int $key    Key.
 * @return string Unescaped text. Empty for anything that is not text or a number.
 */
function gaffr_racing_text( $source, $key ) {
	$value = is_array( $source ) ? $source[ $key ] ?? '' : '';
	// What somebody without unfiltered_html saves has HTML entities.
	return is_string( $value ) || is_int( $value ) || is_float( $value ) ? trim( html_entity_decode( (string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) : '';
}

/**
 * Whether a row can show: one with a name or a number.
 *
 * @param mixed $row Row.
 * @return bool
 */
function gaffr_racing_is_shown( $row ) {
	return '' !== gaffr_racing_text( $row, 'name' ) . gaffr_racing_text( $row, 'number' );
}

/**
 * Get the rows that can show.
 *
 * @param array $attributes Block attributes.
 * @return array[]
 */
function gaffr_racing_get_rows( $attributes ) {
	$rows = is_array( $attributes['rows'] ?? null ) ? $attributes['rows'] : array();
	return array_values( array_filter( $rows, 'gaffr_racing_is_shown' ) );
}

/**
 * Whether readers do not see the points.
 *
 * They are hidden once the order has changed, until as many cars have points as before, or
 * all that run. One value alone would be read as the points of one car.
 *
 * Mirrored in assets/table.js.
 *
 * @param array $attributes Block attributes.
 * @return bool
 */
function gaffr_racing_hides_points( $attributes ) {
	$rows    = gaffr_racing_get_rows( $attributes );
	$running = array_filter( $rows, static fn( $row ) => '' === gaffr_racing_get_state( $row ) );
	$filled  = array_filter( $rows, static fn( $row ) => '' !== gaffr_racing_text( $row, 'points' ) );
	return count( $filled ) < min( (int) ( $attributes['lostPoints'] ?? 0 ), count( $running ) );
}

/**
 * Get how a row did not finish.
 *
 * @param array $row Row.
 * @return string Key of gaffr_racing_get_states(), or an empty string.
 */
function gaffr_racing_get_state( $row ) {
	$state = gaffr_racing_text( $row, 'state' );
	return isset( gaffr_racing_get_states()[ $state ] ) ? $state : '';
}

/**
 * Whether the rows are divided by class: only once one of them has a class.
 *
 * Mirrored in assets/table.js.
 *
 * @param array[] $rows           Rows.
 * @param bool    $group_by_class Whether the block is set to it.
 * @return bool
 */
function gaffr_racing_is_by_class( $rows, $group_by_class ) {
	return $group_by_class && array_filter( $rows, static fn( $row ) => gaffr_racing_is_shown( $row ) && '' !== gaffr_racing_text( $row, 'class' ) );
}

/**
 * Get the position of each row: as typed, or else counted.
 *
 * The rows are in the order of the result. One that did not finish has a position only
 * when it was typed, and does not take one from the others.
 *
 * Mirrored in assets/table.js. tests/positions.json has the cases for both.
 *
 * @param array[] $rows           Rows.
 * @param bool    $group_by_class Whether to count each class by itself, if there are any.
 * @return string[] Keyed as the rows. Empty for no position.
 */
function gaffr_racing_get_positions( $rows, $group_by_class ) {
	$by_class  = gaffr_racing_is_by_class( $rows, $group_by_class );
	$counts    = array();
	$positions = array();
	foreach ( $rows as $index => $row ) {
		$class = $by_class ? gaffr_racing_text( $row, 'class' ) : '';
		$typed = gaffr_racing_text( $row, $by_class ? 'classPosition' : 'position' );
		if ( ! gaffr_racing_is_shown( $row ) || ( '' === $typed && '' !== gaffr_racing_get_state( $row ) ) ) {
			$positions[ $index ] = '';
			continue;
		}
		$counts[ 'c' . $class ] = ( $counts[ 'c' . $class ] ?? 0 ) + 1;
		$positions[ $index ]    = '' === $typed ? (string) $counts[ 'c' . $class ] : $typed;
	}
	return $positions;
}

/**
 * Get how many places a row has gained: as typed, or else since the start.
 *
 * The grid is that of the whole race, so it says nothing about the places in a class.
 *
 * @param array  $row      Row.
 * @param string $position Position that shows.
 * @param bool   $by_class Whether that is the position in a class.
 * @return int|null Null when it is not known.
 */
function gaffr_racing_get_change( $row, $position, $by_class ) {
	$typed = str_replace( array( '−', '–' ), '-', gaffr_racing_text( $row, 'change' ) );
	if ( preg_match( '/^[+-]?\d{1,3}$/', $typed ) ) {
		return (int) $typed;
	}
	$grid = gaffr_racing_text( $row, 'grid' );
	if ( '' !== $typed || $by_class || '' !== gaffr_racing_get_state( $row ) || ! ctype_digit( $grid ) || ! preg_match( '/\d+/', $position, $place ) ) {
		return null;
	}
	return (int) $grid - (int) $place[0];
}

/**
 * Read a time such as "1:23.456" or "58.2".
 *
 * @param string $text Text.
 * @return float|null Seconds, or null for anything else.
 */
function gaffr_racing_get_seconds( $text ) {
	if ( ! preg_match( '/^(?:(?:(\d+):)?(\d{1,2})[:\'′])?(\d{1,3}(?:[.,]\d+)?)$/u', $text, $parts ) ) {
		return null;
	}
	return 3600 * (int) $parts[1] + 60 * (int) $parts[2] + (float) str_replace( ',', '.', $parts[3] );
}

/**
 * Find the rows with the fastest lap: as an entry of the live blog says, or else the best
 * time. A car that is disqualified loses its laps with its result.
 *
 * @param array[] $rows Rows.
 * @return int[] Their keys. More than one only when they have the same time, and none when
 *               a single row has a time, since there is nothing to compare it with, or when
 *               one of them cannot be read, since it could be the fastest.
 */
function gaffr_racing_get_fastest( $rows ) {
	$rows   = array_filter( $rows, static fn( $row ) => 'dsq' !== gaffr_racing_get_state( $row ) );
	$chosen = array_keys( array_filter( $rows, static fn( $row ) => ! empty( $row['fastest'] ) ) );
	if ( $chosen ) {
		return $chosen;
	}
	$laps  = array_filter( array_map( static fn( $row ) => gaffr_racing_text( $row, 'best' ), $rows ), 'strlen' );
	$times = array_map( 'gaffr_racing_get_seconds', $laps );
	if ( in_array( null, $times, true ) ) {
		return array();
	}
	return count( $times ) > 1 ? array_keys( $times, min( $times ), true ) : array();
}

/**
 * Get what a cell says.
 *
 * Without a time, that of a qualifying session is the one in the last part.
 *
 * @param array  $row Row.
 * @param string $key Column.
 * @return string Unescaped text.
 */
function gaffr_racing_get_cell( $row, $key ) {
	$text = gaffr_racing_text( $row, $key );
	for ( $part = 5; 'time' === $key && '' === $text && $part > 0; $part-- ) {
		$text = gaffr_racing_text( $row, 'part' . $part );
	}
	return $text;
}

/**
 * Count from which width each column has room.
 *
 * Goes by the longest text in a column. Columns leave a narrow table one by one, and those
 * with the same priority together, so that a phone keeps the position, the name and what
 * decides the result.
 *
 * @param array[] $rows   Rows.
 * @param array[] $shown  Columns that show. See gaffr_racing_get_columns().
 * @param string  $lead   Column that always shows, or an empty string.
 * @return int[] One of GAFFR_RACING_STEPS keyed by column. 0 for always.
 */
function gaffr_racing_get_room( $rows, $shown, $lead ) {
	$longest = static fn( $key ) => max( array_map( static fn( $row ) => mb_strlen( gaffr_racing_get_cell( $row, $key ) ), $rows ) );
	$order   = array();
	foreach ( $shown as $key => $column ) {
		$order[ $key === $lead ? 100 : $column[1] ][] = $key;
	}
	krsort( $order );

	// In em of the text in the table, with the space between two columns.
	$width = 3.1 + min( 11, max( 6, 0.5 * $longest( 'name' ) ) );
	$room  = array();
	foreach ( $order as $keys ) {
		foreach ( $keys as $key ) {
			if ( 'change' === $key ) {
				$width += 2.2;
				continue;
			}
			// The time of the leader stands in for a gap.
			$text = 'gap' === $key ? max( $longest( $key ), $longest( 'time' ) ) : $longest( $key );
			if ( in_array( $key, array( 'gap', 'time' ), true ) ) {
				$text = min( GAFFR_RACING_LONG, $text );
			}
			$width += 0.8 + ( $shown[ $key ][2] ? 0.5 : 0.54 ) * max( $text, mb_strlen( $shown[ $key ][0] ) );
		}
		foreach ( GAFFR_RACING_STEPS as $step ) {
			if ( $width * max( 0.8125, min( 1, 0.55 + 0.018 * $step ) ) <= $step ) {
				break;
			}
		}
		$room += array_fill_keys( $keys, array( $lead ) === $keys ? 0 : $step );
	}
	return $room;
}

/**
 * Render how many places a row has gained or lost.
 *
 * @param int|null $change Places, or null when that is not known.
 * @return string HTML.
 */
function gaffr_racing_render_change( $change ) {
	if ( null === $change ) {
		return '';
	}
	$places = number_format_i18n( abs( $change ) );
	if ( 0 === $change ) {
		$name  = 'same';
		$shape = 'M6 10.5h12v3H6z';
		$label = __( 'No places gained or lost', 'gaffr-racing' );
	} elseif ( $change > 0 ) {
		$name  = 'up';
		$shape = 'M12 6.5 19 17H5z';
		/* translators: %s: number of places. */
		$label = sprintf( _n( 'Gained %s place', 'Gained %s places', $change, 'gaffr-racing' ), $places );
	} else {
		$name  = 'down';
		$shape = 'M12 17.5 5 7h14z';
		/* translators: %s: number of places. */
		$label = sprintf( _n( 'Lost %s place', 'Lost %s places', -$change, 'gaffr-racing' ), $places );
	}
	return sprintf(
		'<span class="gaffr-racing-results__moved gaffr-racing-results__moved--%1$s"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="%2$s"/></svg>%3$s<span class="gaffr-racing-hidden">%4$s</span></span>',
		$name,
		$shape,
		0 === $change ? '' : '<span aria-hidden="true">' . esc_html( $places ) . '</span>',
		esc_html( $label )
	);
}

/**
 * Render an abbreviation that is heard as its full name.
 *
 * @param string $state Key of gaffr_racing_get_states().
 * @return string HTML.
 */
function gaffr_racing_render_state( $state ) {
	list( $short, $full ) = gaffr_racing_get_states()[ $state ];
	return '<span class="gaffr-racing-results__state"><span aria-hidden="true">' . esc_html( $short ) . '</span><span class="gaffr-racing-hidden">' . esc_html( $full ) . '</span></span>';
}

/**
 * Get what stands in for a gap in a narrow table: the leader has none, and a car that is
 * out has the reason in place of a time.
 *
 * @param array $row  Row.
 * @param int[] $room See gaffr_racing_get_room().
 * @return string[] Column and unescaped text. Empty for nothing.
 */
function gaffr_racing_get_instead( $row, $room ) {
	foreach ( array( 'time', 'laps' ) as $key ) {
		$is_reason = 'time' === $key && '' !== gaffr_racing_get_state( $row );
		$text      = isset( $room[ $key ] ) || $is_reason ? gaffr_racing_get_cell( $row, $key ) : '';
		if ( '' === $text ) {
			continue;
		}
		if ( 'laps' === $key && ctype_digit( $text ) ) {
			/* translators: %s: number of laps. */
			$text = sprintf( _n( '%s lap', '%s laps', (int) $text, 'gaffr-racing' ), number_format_i18n( (int) $text ) );
		}
		return array( $key, $text );
	}
	return array();
}

/**
 * Name each row, so that open pages know it when it moves.
 *
 * @param array[] $rows Rows.
 * @return string[] Keyed as the rows. Each one is there once.
 */
function gaffr_racing_get_row_keys( $rows ) {
	$keys = array();
	foreach ( $rows as $index => $row ) {
		$name = gaffr_racing_fold( gaffr_racing_text( $row, 'name' ) );
		foreach ( array( $name, trim( gaffr_racing_text( $row, 'number' ) . ' ' . $name ), $name . ' ' . $index ) as $key ) {
			if ( '' !== $key && ! in_array( $key, $keys, true ) ) {
				break;
			}
		}
		$keys[ $index ] = $key;
	}
	return $keys;
}

/**
 * Render the results block.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function gaffr_racing_render_results( $attributes ) {
	$rows = gaffr_racing_get_rows( $attributes );
	if ( ! $rows ) {
		return '';
	}

	$labels   = $attributes['labels'] ?? array();
	$by_class = gaffr_racing_is_by_class( $rows, ! empty( $attributes['groupByClass'] ) );
	$on       = array_filter( (array) ( $attributes['columns'] ?? array() ), 'is_string' );
	$shown    = array_intersect_key( gaffr_racing_get_columns(), array_flip( $on ) );
	$has_crew = isset( $shown['crew'] );
	unset( $shown['crew'] );
	if ( gaffr_racing_hides_points( $attributes ) ) {
		unset( $shown['points'] );
	}
	if ( $by_class ) {
		unset( $shown['class'] );
	}

	$positions = gaffr_racing_get_positions( $rows, $by_class );
	$changes   = array();
	foreach ( $rows as $index => $row ) {
		$changes[ $index ] = gaffr_racing_get_change( $row, $positions[ $index ], $by_class );
	}
	foreach ( $shown as $key => $column ) {
		$has_text = 'change' === $key
			? array_filter( $changes, 'is_int' )
			: array_filter( $rows, static fn( $row ) => '' !== gaffr_racing_get_cell( $row, $key ) || ( 'gap' === $key && gaffr_racing_get_instead( $row, array() ) ) );
		if ( ! $has_text ) {
			unset( $shown[ $key ] );
			continue;
		}
		$label            = gaffr_racing_text( $labels, $key );
		$shown[ $key ][0] = '' === $label ? $column[0] : $label;
	}

	$lead    = current( array_intersect( array( 'gap', 'time', 'points', 'part5', 'part4', 'part3', 'part2', 'part1' ), array_keys( $shown ) ) );
	$lead    = false === $lead ? '' : $lead;
	$room    = gaffr_racing_get_room( $rows, $shown, $lead );
	$classes = array();
	$head    = '<th scope="col" class="gaffr-racing-results__position"><span class="gaffr-racing-hidden">' . esc_html__( 'Position', 'gaffr-racing' ) . '</span></th>';
	$name    = gaffr_racing_text( $labels, 'name' );
	$heading = '<th scope="col" class="gaffr-racing-results__name">' . esc_html( '' === $name ? __( 'Driver', 'gaffr-racing' ) : $name ) . '</th>';
	$before  = array_intersect_key( $shown, array_flip( array( 'change', 'number' ) ) );
	$after   = array_diff_key( $shown, $before );
	foreach ( $shown as $key => $column ) {
		$classes[ $key ] = 'gaffr-racing-results__' . $key . ( $column[2] ? ' is-text' : '' ) . ( $room[ $key ] ? ' gaffr-racing-results__from--' . $room[ $key ] : '' );
	}
	// The last part of qualifying is the time, so that column goes once the parts show.
	$parts = array_intersect_key( $room, array_flip( array( 'part1', 'part2', 'part3', 'part4', 'part5' ) ) );
	if ( 'time' === $lead && $parts && ! array_filter( $rows, static fn( $row ) => '' !== gaffr_racing_text( $row, 'time' ) ) ) {
		$classes['time'] .= ' gaffr-racing-results__until--' . max( $parts );
	}
	$get_heading = static fn( $key ) => sprintf(
		'change' === $key ? '<th scope="col" class="%1$s"><span class="gaffr-racing-hidden">%2$s</span></th>' : '<th scope="col" class="%1$s">%2$s</th>',
		esc_attr( $classes[ $key ] ),
		esc_html( $shown[ $key ][0] )
	);
	$head       .= implode( '', array_map( $get_heading, array_keys( $before ) ) ) . $heading . implode( '', array_map( $get_heading, array_keys( $after ) ) );

	$groups = array();
	foreach ( $rows as $index => $row ) {
		$groups[ 'c' . ( $by_class ? gaffr_racing_text( $row, 'class' ) : '' ) ][ $index ] = $row;
	}

	$keys = gaffr_racing_get_row_keys( $rows );
	$body = '';
	foreach ( $groups as $group => $members ) {
		$body   .= '<tbody>';
		$class   = substr( $group, 1 );
		$fastest = isset( $shown['best'] ) || array_filter( array_column( $members, 'fastest' ) ) ? gaffr_racing_get_fastest( $members ) : array();
		if ( '' !== $class ) {
			$body .= sprintf( '<tr><th scope="rowgroup" colspan="%1$d" class="gaffr-racing-results__class-name">%2$s</th></tr>', 2 + count( $shown ), esc_html( $class ) );
		}
		foreach ( $members as $index => $row ) {
			$cells = array();
			foreach ( $shown as $key => $column ) {
				if ( 'change' === $key ) {
					$cells[ $key ] = sprintf( '<td class="%1$s">%2$s</td>', esc_attr( $classes[ $key ] ), gaffr_racing_render_change( $changes[ $index ] ) );
					continue;
				}
				$text    = gaffr_racing_get_cell( $row, $key );
				$instead = 'gap' === $key && '' === $text ? gaffr_racing_get_instead( $row, $room ) : array();
				$text    = $instead ? $instead[1] : $text;
				$is_long = in_array( $key, array( 'gap', 'time' ), true ) && mb_strlen( $text ) > GAFFR_RACING_LONG;
				// Isolated, so that "+1 lap" reads the same in a page from right to left.
				$cells[ $key ] = sprintf(
					'<td class="%1$s"><bdi%2$s>%3$s</bdi></td>',
					esc_attr( $classes[ $key ] . ( $is_long ? ' is-long' : '' ) ),
					$instead && isset( $room[ $instead[0] ] ) ? ' class="gaffr-racing-results__until--' . $room[ $instead[0] ] . '"' : '',
					esc_html( $text )
				);
			}
			$state = gaffr_racing_get_state( $row );
			$mark  = '';
			if ( in_array( $index, $fastest, true ) ) {
				$mark = '<svg class="gaffr-racing-results__fastest" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><circle cx="12" cy="13.25" r="6"/><path d="M12 13.75V10M10 4.75h4"/></svg><span class="gaffr-racing-hidden">, ' . esc_html__( 'fastest lap', 'gaffr-racing' ) . '</span>';
			}
			$name = esc_html( gaffr_racing_text( $row, 'name' ) );
			if ( '' !== $mark ) {
				// The mark stays with the last word.
				$name = preg_replace( '/\S*$/', '<span class="gaffr-racing-results__marked">$0' . $mark . '</span>', $name, 1 );
			}
			$crew  = $has_crew ? gaffr_racing_text( $row, 'crew' ) : '';
			$body .= sprintf(
				'<tr class="gaffr-racing-results__row%1$s" data-gaffr-key="%8$s"><td class="gaffr-racing-results__position">%2$s</td>%3$s<th scope="row" class="gaffr-racing-results__name"><span class="gaffr-racing-results__main">%4$s%5$s</span>%6$s</th>%7$s</tr>',
				'' === $state ? '' : ' is-' . $state,
				'' === $positions[ $index ] && '' !== $state ? gaffr_racing_render_state( $state ) : esc_html( $positions[ $index ] ),
				implode( '', array_intersect_key( $cells, $before ) ),
				$name,
				'' !== $positions[ $index ] && '' !== $state ? ' ' . gaffr_racing_render_state( $state ) : '',
				'' === $crew ? '' : '<span class="gaffr-racing-results__crew">' . esc_html( $crew ) . '</span>',
				implode( '', array_intersect_key( $cells, $after ) ),
				esc_attr( $keys[ $index ] )
			);
		}
		$body .= '</tbody>';
	}

	$caption    = gaffr_racing_text( $attributes, 'caption' );
	$note       = gaffr_racing_text( $attributes, 'note' );
	$caption_id = wp_unique_id( 'gaffr-racing-results-' );
	return sprintf(
		'<div %1$s>%7$s<div class="gaffr-racing-results__scroll" role="region" aria-labelledby="%2$s" tabindex="0"><table class="gaffr-racing-results__table"><caption><span id="%2$s" class="gaffr-racing-results__caption">%3$s</span>%4$s</caption><thead><tr>%5$s</tr></thead>%6$s</table></div></div>',
		get_block_wrapper_attributes(),
		esc_attr( $caption_id ),
		esc_html( '' === $caption ? __( 'Results', 'gaffr-racing' ) : $caption ),
		'' === $note ? '' : '<span class="gaffr-racing-results__note">' . esc_html( $note ) . '</span>',
		$head,
		$body,
		isset( $attributes['progress'] ) && is_array( $attributes['progress'] ) ? gaffr_racing_render_progress( $attributes['progress'] ) : ''
	);
}

/**
 * Register the block and its files.
 */
function gaffr_racing_register_results() {
	if ( ! gaffr_racing_has_gaffr() ) {
		return;
	}
	$plugin  = dirname( __DIR__ ) . '/gaffr-racing.php';
	$version = get_file_data( $plugin, array( 'Version' => 'Version' ) )['Version'];
	wp_register_style( 'gaffr-racing-results', plugins_url( 'assets/style.css', $plugin ), array(), $version );
	wp_style_add_data( 'gaffr-racing-results', 'path', dirname( __DIR__ ) . '/assets/style.css' );
	wp_register_style( 'gaffr-racing-results-editor', plugins_url( 'assets/editor.css', $plugin ), array(), $version );
	wp_register_script( 'gaffr-racing-table', plugins_url( 'assets/table.js', $plugin ), array(), $version, true );
	wp_register_script(
		'gaffr-racing-editor',
		plugins_url( 'assets/editor.js', $plugin ),
		// The script of the live blog has the hook for blocks that follow it.
		array( 'gaffr-racing-table', 'gaffr-liveblog-editor-script', 'wp-a11y', 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-compose', 'wp-data', 'wp-element', 'wp-html-entities', 'wp-i18n', 'wp-notices', 'wp-primitives', 'wp-server-side-render' ),
		$version,
		true
	);
	wp_set_script_translations( 'gaffr-racing-editor', 'gaffr-racing', dirname( __DIR__ ) . '/languages' );
	register_block_type( dirname( __DIR__ ) . '/block.json', array( 'render_callback' => 'gaffr_racing_render_results' ) );
}
// After Gaffr has registered its blocks.
add_action( 'init', 'gaffr_racing_register_results', 20 );

/**
 * Run a function in the language of the site.
 *
 * The admin is in the language of the user. What is saved in a post is for its readers.
 *
 * @param callable $callback Function.
 * @return mixed What it returns.
 */
function gaffr_racing_in_site_language( $callback ) {
	$is_switched = determine_locale() !== get_locale() && switch_to_locale( get_locale() );
	$result      = $callback();
	if ( $is_switched ) {
		restore_previous_locale();
	}
	return $result;
}

/**
 * Pass the columns and states to the editor script.
 */
function gaffr_racing_editor_data() {
	$block = WP_Block_Type_Registry::get_instance()->get_registered( 'gaffr-racing/results' );
	if ( ! $block ) {
		return;
	}
	$get_labels = static fn() => array( 'name' => __( 'Driver', 'gaffr-racing' ) ) + array_map( static fn( $column ) => $column[0], gaffr_racing_get_columns() );
	$data       = array(
		'attributes' => $block->attributes,
		'columns'    => $get_labels(),
		'headings'   => gaffr_racing_in_site_language( $get_labels ),
		'states'     => gaffr_racing_get_states(),
	);
	wp_add_inline_script( 'gaffr-racing-editor', 'window.gaffrRacingData = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ) . ';', 'before' );
}
add_action( 'enqueue_block_editor_assets', 'gaffr_racing_editor_data' );
