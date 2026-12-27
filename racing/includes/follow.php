<?php
/**
 * Results that follow a live blog: how each entry changes the table.
 *
 * @package gaffr-racing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tell Gaffr that the block follows a live blog.
 *
 * @param array[] $followers Blocks, keyed by name.
 * @return array[]
 */
function gaffr_racing_follower( $followers ) {
	$followers['gaffr-racing/results'] = array(
		'follow'   => 'gaffr_racing_follow',
		'fields'   => array( 'caption', 'note', 'rows', 'columns', 'labels', 'groupByClass' ),
		'subjects' => 'gaffr_racing_get_subjects',
	);
	return $followers;
}
add_filter( 'gaffr_followers', 'gaffr_racing_follower' );

/**
 * Write a text so that it can be compared.
 *
 * @param string $text Text.
 * @return string
 */
function gaffr_racing_fold( $text ) {
	return mb_strtolower( preg_replace( '/\s+/u', ' ', trim( $text ) ) );
}

/**
 * Find the row that an entry is about.
 *
 * By name, by number, by both, or by one of the crew. Nothing is guessed: a name that
 * several rows have is not enough.
 *
 * @param array[] $rows Rows.
 * @param string  $text What the entry has.
 * @return int|string Key of the row, or "nobody" or "several".
 */
function gaffr_racing_find_row( $rows, $text ) {
	$wanted = preg_replace( '/^(?:#|no\.?\s*)(?=\d)/', '', gaffr_racing_fold( $text ) );
	$found  = array( array(), array() );
	foreach ( $rows as $index => $row ) {
		$name   = gaffr_racing_fold( gaffr_racing_text( $row, 'name' ) );
		$number = gaffr_racing_fold( gaffr_racing_text( $row, 'number' ) );
		$crew   = array_map( 'gaffr_racing_fold', explode( '/', gaffr_racing_text( $row, 'crew' ) ) );
		if ( ! gaffr_racing_is_shown( $row ) || '' === $wanted ) {
			continue;
		}
		if ( trim( $number . ' ' . $name ) === $wanted ) {
			$found[0][] = $index;
		} elseif ( in_array( $wanted, array_merge( array( $name, $number ), $crew ), true ) ) {
			$found[1][] = $index;
		}
	}
	$rows_found = $found[0] ? $found[0] : $found[1];
	if ( 1 === count( $rows_found ) ) {
		return $rows_found[0];
	}
	return $rows_found ? 'several' : 'nobody';
}

/**
 * List the cars that an entry can be about.
 *
 * @param array $attributes Block attributes.
 * @return array[] What to fill in, and the crew or team to tell them apart.
 */
function gaffr_racing_get_subjects( $attributes ) {
	$rows     = gaffr_racing_get_rows( $attributes );
	$subjects = array();
	foreach ( $rows as $index => $row ) {
		$name  = gaffr_racing_text( $row, 'name' );
		$value = gaffr_racing_find_row( $rows, $name ) === $index ? $name : trim( gaffr_racing_text( $row, 'number' ) . ' ' . $name );
		$label = gaffr_racing_text( $row, 'crew' );

		$subjects[] = array(
			'value' => $value,
			'label' => '' === $label ? gaffr_racing_text( $row, 'team' ) : $label,
		);
	}
	return $subjects;
}

/**
 * Apply the entries of a live blog to a table of results.
 *
 * @param array   $attributes Block attributes.
 * @param array[] $entries    Entries since the table was last published, oldest first.
 * @return array "attributes", and "problems" keyed by the ID of an entry.
 */
function gaffr_racing_follow( $attributes, $entries ) {
	$rows     = is_array( $attributes['rows'] ?? null ) ? array_values( array_filter( $attributes['rows'], 'is_array' ) ) : array();
	$by_class = ! empty( $attributes['groupByClass'] );
	$problems = array();
	$changed  = false;
	$changes  = array(
		'racing-overtake'         => 'gaffr_racing_move',
		'racing-retirement'       => static fn( $rows, $at, $value, $by_class ) => gaffr_racing_take_out( $rows, $at, $value, $by_class, 'dnf' ),
		'racing-disqualification' => static fn( $rows, $at, $value, $by_class ) => gaffr_racing_take_out( $rows, $at, $value, $by_class, 'dsq' ),
		'racing-fastest-lap'      => 'gaffr_racing_set_fastest',
		'racing-pit-stop'         => 'gaffr_racing_add_pit_stop',
	);
	foreach ( $entries as $entry ) {
		$driver = gaffr_racing_text( $entry, 'player' );
		if ( '' === $driver || ! isset( $changes[ $entry['kind'] ] ) ) {
			continue;
		}
		$at     = gaffr_racing_find_row( $rows, $driver );
		$result = 'nobody' === $at ? __( 'Not in the results, which have nobody with this name or number.', 'gaffr-racing' ) : __( 'Not in the results: more than one car has this name. Edit the entry to add the number.', 'gaffr-racing' );
		if ( is_int( $at ) ) {
			$result = $changes[ $entry['kind'] ]( $rows, $at, gaffr_racing_text( $entry, 'value' ), gaffr_racing_is_by_class( $rows, $by_class ) );
		}
		if ( is_string( $result ) ) {
			$problems[ $entry['id'] ] = $result;
			continue;
		}
		$rows    = $result;
		$changed = true;
	}
	if ( $changed ) {
		$attributes['rows'] = $rows;
	}
	return array(
		'attributes' => $attributes,
		'problems'   => $problems,
	);
}

/**
 * Get the keys of the rows that are ranked with a row: all, or those of its class.
 *
 * @param array[] $rows     Rows.
 * @param int     $at       Key of the row.
 * @param bool    $by_class Whether each class is ranked by itself.
 * @return int[]
 */
function gaffr_racing_get_rivals( $rows, $at, $by_class ) {
	$class = gaffr_racing_text( $rows[ $at ], 'class' );
	return array_keys( array_filter( $rows, static fn( $row ) => gaffr_racing_is_shown( $row ) && ( ! $by_class || gaffr_racing_text( $row, 'class' ) === $class ) ) );
}

/**
 * Read the number in a position.
 *
 * @param string $position Position, such as "=4".
 * @return int 0 for none.
 */
function gaffr_racing_get_number( $position ) {
	return preg_match( '/\d+/', $position, $number ) ? (int) $number[0] : 0;
}

/**
 * Put rows in a new order, and make right what depends on it.
 *
 * The rows of a class keep the places in the table that the class has. Positions are
 * counted again. A tie stays for rows that are still next to each other.
 *
 * @param array[] $rows     Rows.
 * @param int[]   $order    Keys of the rows that are ranked together, in their new order.
 * @param int     $at       Key of the row that moved.
 * @param bool    $by_class Whether each class is ranked by itself.
 * @return array[] New rows.
 */
function gaffr_racing_reorder( $rows, $order, $at, $by_class ) {
	$slots  = $order;
	$before = gaffr_racing_get_positions( $rows, $by_class );
	$key    = $by_class ? 'classPosition' : 'position';
	sort( $slots );

	$numbers = array_filter( array_map( 'gaffr_racing_get_number', array_intersect_key( $before, array_flip( $slots ) ) ) );
	// A list can start at another place than 1.
	$first = $numbers ? min( $numbers ) - 1 : 0;
	$tied  = array();
	foreach ( $slots as $index => $slot ) {
		$previous = $slots[ $index - 1 ] ?? null;
		if ( null !== $previous && isset( $numbers[ $slot ], $numbers[ $previous ] ) && $numbers[ $slot ] === $numbers[ $previous ] && ! in_array( $at, array( $slot, $previous ), true ) ) {
			$tied[ $slot ] = $previous;
		}
	}

	$next  = $rows;
	$count = $first;
	$last  = null;
	foreach ( $order as $index => $from ) {
		$row = $rows[ $from ];
		unset( $row[ $key ] );
		if ( '' === gaffr_racing_get_state( $row ) ) {
			++$count;
			if ( null !== $last && isset( $tied[ $from ] ) && $order[ $index - 1 ] === $tied[ $from ] ) {
				$tie         = $next[ $slots[ $index - 1 ] ][ $key ] ?? (string) ( $count - 1 );
				$row[ $key ] = '=' . gaffr_racing_get_number( $tie );

				$next[ $slots[ $index - 1 ] ][ $key ] = $row[ $key ];
			} elseif ( $first ) {
				$row[ $key ] = (string) $count;
			}
			$last  = $from;
			$typed = str_replace( array( '−', '–' ), '-', gaffr_racing_text( $row, 'change' ) );
			if ( preg_match( '/^[+-]?\d{1,3}$/', $typed ) && isset( $numbers[ $from ] ) ) {
				$change        = (int) $typed + $numbers[ $from ] - gaffr_racing_get_number( $row[ $key ] ?? (string) $count );
				$row['change'] = ( $change > 0 ? '+' : '' ) . $change;
			}
		}
		$next[ $slots[ $index ] ] = $row;
	}
	return $next;
}

/**
 * Remove what the distance to others says, once it is no longer true.
 *
 * @param array[] $rows   Rows.
 * @param int[]   $passed Keys of the rows that changed places.
 * @param int[]   $all    Keys of all rows to look at when the leader is another one.
 * @return array[] New rows.
 */
function gaffr_racing_clear_gaps( $rows, $passed, $all ) {
	foreach ( $all as $index ) {
		$is_gap = 1 === preg_match( '/^[+-]/', gaffr_racing_text( $rows[ $index ], 'time' ) );
		if ( $is_gap || in_array( $index, $passed, true ) ) {
			unset( $rows[ $index ]['time'] );
		}
		unset( $rows[ $index ]['gap'], $rows[ $index ]['interval'] );
	}
	foreach ( $passed as $index ) {
		unset( $rows[ $index ]['time'], $rows[ $index ]['gap'], $rows[ $index ]['interval'] );
	}
	return $rows;
}

/**
 * Move a car to a new place.
 *
 * @param array[] $rows     Rows.
 * @param int     $at       Key of the row.
 * @param string  $value    New place.
 * @param bool    $by_class Whether each class is ranked by itself.
 * @return array[]|string New rows, or why nothing changes.
 */
function gaffr_racing_move( $rows, $at, $value, $by_class ) {
	if ( '' !== gaffr_racing_get_state( $rows[ $at ] ) ) {
		return __( 'Not in the results: this car is out.', 'gaffr-racing' );
	}
	$rivals    = gaffr_racing_get_rivals( $rows, $at, $by_class );
	$running   = array_values( array_filter( $rivals, static fn( $index ) => '' === gaffr_racing_get_state( $rows[ $index ] ) ) );
	$positions = gaffr_racing_get_positions( $rows, $by_class );
	$first     = max( 1, gaffr_racing_get_number( $positions[ $running[0] ] ) );
	$place     = gaffr_racing_get_number( $value ) - $first;
	if ( $place < 0 || $place >= count( $running ) ) {
		/* translators: 1: first place, such as 1, 2: last place, such as 20. */
		return sprintf( __( 'Not in the results. Edit the entry to add the new place, from %1$s to %2$s.', 'gaffr-racing' ), number_format_i18n( $first ), number_format_i18n( $first + count( $running ) - 1 ) );
	}
	$old = array_search( $at, $running, true );
	if ( 0 === $old - $place ) {
		return $rows;
	}
	$top    = min( $old, $place );
	$passed = array_slice( $running, $top, abs( $old - $place ) + 1 );
	$rows   = gaffr_racing_clear_gaps( $rows, $passed, 0 === $top ? $running : array() );

	array_splice( $running, $old, 1 );
	array_splice( $running, $place, 0, array( $at ) );
	// Those that are out keep their places at the end.
	$order = array();
	foreach ( $rivals as $rival ) {
		$order[] = '' === gaffr_racing_get_state( $rows[ $rival ] ) ? array_shift( $running ) : $rival;
	}
	return gaffr_racing_reorder( $rows, $order, $at, $by_class );
}

/**
 * Take a car out of the race, behind those that run.
 *
 * @param array[] $rows     Rows.
 * @param int     $at       Key of the row.
 * @param string  $value    Reason, if any.
 * @param bool    $by_class Whether each class is ranked by itself.
 * @param string  $state    Key of gaffr_racing_get_states().
 * @return array[] New rows.
 */
function gaffr_racing_take_out( $rows, $at, $value, $by_class, $state ) {
	$rivals  = gaffr_racing_get_rivals( $rows, $at, $by_class );
	$running = array_values( array_filter( $rivals, static fn( $index ) => '' === gaffr_racing_get_state( $rows[ $index ] ) ) );
	$rows    = gaffr_racing_clear_gaps( $rows, array( $at ), $running && $running[0] === $at ? $running : array() );

	$others = array_values( array_diff( $rivals, array( $at ) ) );
	$behind = count( array_intersect( $others, $running ) );
	array_splice( $others, $behind, 0, array( $at ) );

	$rows[ $at ]['state'] = $state;
	unset( $rows[ $at ]['position'], $rows[ $at ]['classPosition'] );
	if ( '' !== $value ) {
		$rows[ $at ]['time'] = $value;
	}
	return gaffr_racing_reorder( $rows, $others, $at, $by_class );
}

/**
 * Give a car the fastest lap.
 *
 * @param array[] $rows     Rows.
 * @param int     $at       Key of the row.
 * @param string  $value    Time, if any.
 * @param bool    $by_class Whether each class is ranked by itself.
 * @return array[] New rows.
 */
function gaffr_racing_set_fastest( $rows, $at, $value, $by_class ) {
	foreach ( gaffr_racing_get_rivals( $rows, $at, $by_class ) as $index ) {
		unset( $rows[ $index ]['fastest'] );
	}
	$rows[ $at ]['fastest'] = true;
	if ( '' !== $value ) {
		$rows[ $at ]['best'] = $value;
	}
	return $rows;
}

/**
 * Count a pit stop.
 *
 * @param array[] $rows Rows.
 * @param int     $at   Key of the row.
 * @return array[]|string New rows, or why nothing changes.
 */
function gaffr_racing_add_pit_stop( $rows, $at ) {
	$stops = gaffr_racing_text( $rows[ $at ], 'pits' );
	if ( '' !== $stops && ! ctype_digit( $stops ) ) {
		return __( 'Not counted: the pit stops of this car are not a number.', 'gaffr-racing' );
	}
	$rows[ $at ]['pits'] = (string) ( (int) $stops + 1 );
	return $rows;
}
