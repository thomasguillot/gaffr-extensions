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
		'follow'  => 'gaffr_racing_follow',
		'fields'  => array( 'caption', 'note', 'total', 'rows', 'columns', 'labels', 'groupByClass', 'lostPoints' ),
		'players' => 'gaffr_racing_get_drivers',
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
function gaffr_racing_get_drivers( $attributes ) {
	$rows    = gaffr_racing_get_rows( $attributes );
	$drivers = array();
	foreach ( $rows as $index => $row ) {
		$name  = gaffr_racing_text( $row, 'name' );
		$value = gaffr_racing_find_row( $rows, $name ) === $index ? $name : trim( gaffr_racing_text( $row, 'number' ) . ' ' . $name );
		$label = gaffr_racing_text( $row, 'crew' );
		if ( mb_strlen( $value ) > 80 ) {
			// An entry has no room for all of it.
			$label = $value;
			$value = gaffr_racing_text( $row, 'number' );
		}

		$drivers[] = array(
			'value' => preg_replace( '/\s+/u', ' ', $value ),
			'label' => '' === $label ? gaffr_racing_text( $row, 'team' ) : $label,
		);
	}
	return $drivers;
}

/**
 * Apply the entries of a live blog to a table of results.
 *
 * @param array   $attributes Block attributes.
 * @param array[] $entries    Entries since the table was last published, oldest first.
 * @param array   $live       Status, unit, count and all entries of the live blog.
 * @return array "attributes", and "problems" keyed by the ID of an entry.
 */
function gaffr_racing_follow( $attributes, $entries, $live = array() ) {
	$rows     = is_array( $attributes['rows'] ?? null ) ? array_values( array_filter( $attributes['rows'], 'is_array' ) ) : array();
	$by_class = ! empty( $attributes['groupByClass'] );
	$before   = $rows;
	$problems = array();
	$changed  = false;
	$changes  = array(
		'racing-overtake'         => 'gaffr_racing_overtake',
		'racing-penalty'          => 'gaffr_racing_lose_places',
		'racing-incident'         => 'gaffr_racing_lose_places',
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
		$count = static fn( $all ) => count( array_filter( $all, static fn( $row ) => '' !== gaffr_racing_text( $row, 'points' ) ) );
		if ( $count( $rows ) < $count( $before ) ) {
			// Some would be right and some not, so nobody sees any.
			$rows = array_map( static fn( $row ) => array_diff_key( $row, array( 'points' => true ) ), $rows );

			$attributes['lostPoints'] = max( (int) ( $attributes['lostPoints'] ?? 0 ), $count( $before ) );
		}
		$attributes['rows'] = $rows;
	}
	if ( $live ) {
		$attributes['progress'] = gaffr_racing_get_progress( $attributes, $live );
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
 * @param int     $start    First place. A list can start at another one than 1.
 * @return array[] New rows.
 */
function gaffr_racing_reorder( $rows, $order, $at, $by_class, $start ) {
	$slots  = $order;
	$before = gaffr_racing_get_positions( $rows, $by_class );
	$key    = $by_class ? 'classPosition' : 'position';
	sort( $slots );

	$numbers = array_filter( array_map( 'gaffr_racing_get_number', array_intersect_key( $before, array_flip( $slots ) ) ) );
	$tied    = array();
	foreach ( $slots as $index => $slot ) {
		$previous = $slots[ $index - 1 ] ?? null;
		if ( null !== $previous && isset( $numbers[ $slot ], $numbers[ $previous ] ) && $numbers[ $slot ] === $numbers[ $previous ] && ! in_array( $at, array( $slot, $previous ), true ) ) {
			$tied[ $slot ] = $previous;
		}
	}

	$next  = $rows;
	$count = $start - 1;
	$last  = null;
	foreach ( $order as $index => $from ) {
		$row           = $rows[ $from ];
		$is_classified = '' !== gaffr_racing_get_state( $row ) && gaffr_racing_get_number( gaffr_racing_text( $row, $key ) );
		unset( $row[ $key ] );
		if ( $is_classified ) {
			// It stopped, and still has a place behind the others.
			$row[ $key ] = (string) ++$count;
		} elseif ( '' === gaffr_racing_get_state( $row ) ) {
			++$count;
			if ( null !== $last && isset( $tied[ $from ] ) && $order[ $index - 1 ] === $tied[ $from ] ) {
				$tie         = $next[ $slots[ $index - 1 ] ][ $key ] ?? (string) ( $count - 1 );
				$row[ $key ] = '=' . gaffr_racing_get_number( $tie );

				$next[ $slots[ $index - 1 ] ][ $key ] = $row[ $key ];
			} elseif ( $start > 1 ) {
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
 * @param ?int    $behind Key of the next row, which has another car ahead of it now.
 * @return array[] New rows.
 */
function gaffr_racing_clear_gaps( $rows, $passed, $all, $behind ) {
	if ( null !== $behind ) {
		unset( $rows[ $behind ]['interval'] );
	}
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
 * Get the first place among the cars that run.
 *
 * @param array[] $rows     Rows.
 * @param int[]   $running  Keys of the rows of those cars.
 * @param bool    $by_class Whether each class is ranked by itself.
 * @return int
 */
function gaffr_racing_get_first( $rows, $running, $by_class ) {
	return $running ? max( 1, gaffr_racing_get_number( gaffr_racing_get_positions( $rows, $by_class )[ $running[0] ] ) ) : 1;
}

/**
 * Remove points and laps that no longer fit the order.
 *
 * @param array[] $rows    New rows.
 * @param int[]   $moved   Keys of the rows with a new place.
 * @param int[]   $running Keys of the rows of the cars that run, in order.
 * @return array[] New rows.
 */
function gaffr_racing_clear_results( $rows, $moved, $running ) {
	$laps  = array_filter( array_map( static fn( $index ) => gaffr_racing_text( $rows[ $index ], 'laps' ), $running ), 'ctype_digit' );
	$right = $laps;
	rsort( $right );
	foreach ( $moved as $index ) {
		unset( $rows[ $index ]['points'] );
		if ( array_values( $laps ) !== $right ) {
			unset( $rows[ $index ]['laps'] );
		}
	}
	return $rows;
}

/**
 * Write that a car has gained places.
 *
 * @param array[] $rows     Rows.
 * @param int     $at       Key of the row.
 * @param string  $value    New place.
 * @param bool    $by_class Whether each class is ranked by itself.
 * @return array[]|string New rows, or why nothing changes.
 */
function gaffr_racing_overtake( $rows, $at, $value, $by_class ) {
	return gaffr_racing_move( $rows, $at, $value, $by_class, __( 'Not in the results: this car would lose places. Use Penalty or Incident, or write who overtook it.', 'gaffr-racing' ) );
}

/**
 * Move a car after a penalty or an incident, if it has a new place.
 *
 * @param array[] $rows     Rows.
 * @param int     $at       Key of the row.
 * @param string  $value    New place, if any.
 * @param bool    $by_class Whether each class is ranked by itself.
 * @return array[]|string New rows, or why nothing changes.
 */
function gaffr_racing_lose_places( $rows, $at, $value, $by_class ) {
	return '' === $value ? $rows : gaffr_racing_move( $rows, $at, $value, $by_class );
}

/**
 * Move a car to a new place.
 *
 * @param array[] $rows     Rows.
 * @param int     $at       Key of the row.
 * @param string  $value    New place.
 * @param bool    $by_class Whether each class is ranked by itself.
 * @param string  $no_loss  What to say when it would lose places. Empty when it can.
 * @return array[]|string New rows, or why nothing changes.
 */
function gaffr_racing_move( $rows, $at, $value, $by_class, $no_loss = '' ) {
	if ( '' !== gaffr_racing_get_state( $rows[ $at ] ) ) {
		return __( 'Not in the results: this car is out. If it is back, delete the entry that took it out, or change its status in the table.', 'gaffr-racing' );
	}
	$rivals  = gaffr_racing_get_rivals( $rows, $at, $by_class );
	$running = array_values( array_filter( $rivals, static fn( $index ) => '' === gaffr_racing_get_state( $rows[ $index ] ) ) );
	$first   = gaffr_racing_get_first( $rows, $running, $by_class );
	// "+1" or "5 s" is something else than a place.
	$place = preg_match( '/^(?:p\.?\s*)?=?(\d{1,3})(?:\.|\p{L}{1,2}|[ºª])?$/iu', $value, $typed ) ? (int) $typed[1] - $first : -1;
	if ( $place < 0 || $place >= count( $running ) ) {
		/* translators: 1: first place, such as 1, 2: last place, such as 20. */
		return sprintf( __( 'Not in the results. Edit the entry to add the new place, from %1$s to %2$s.', 'gaffr-racing' ), number_format_i18n( $first ), number_format_i18n( $first + count( $running ) - 1 ) );
	}
	$old = array_search( $at, $running, true );
	if ( 0 === $old - $place ) {
		return $rows;
	}
	if ( '' !== $no_loss && $place > $old ) {
		return $no_loss;
	}
	$top    = min( $old, $place );
	$end    = max( $old, $place );
	$passed = array_slice( $running, $top, $end - $top + 1 );
	$rows   = gaffr_racing_clear_gaps( $rows, $passed, 0 === $top ? $running : array(), $running[ $end + 1 ] ?? null );

	array_splice( $running, $old, 1 );
	array_splice( $running, $place, 0, array( $at ) );
	$rows = gaffr_racing_clear_results( $rows, $passed, $running );
	// Those that are out keep their places at the end.
	$order = array();
	foreach ( $rivals as $rival ) {
		$order[] = '' === gaffr_racing_get_state( $rows[ $rival ] ) ? array_shift( $running ) : $rival;
	}
	return gaffr_racing_reorder( $rows, $order, $at, $by_class, $first );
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
	$first   = gaffr_racing_get_first( $rows, $running, $by_class );
	$place   = array_search( $at, $running, true );
	$behind  = false === $place ? array() : array_slice( $running, $place + 1 );
	$rows    = gaffr_racing_clear_gaps( $rows, array( $at ), 0 === $place ? $running : array(), $behind[0] ?? null );
	// The laps that it did stay true.
	$rows = gaffr_racing_clear_results( $rows, array_merge( array( $at ), $behind ), array() );

	$others = array_values( array_diff( $rivals, array( $at ) ) );
	$placed = array_filter( $others, static fn( $index ) => in_array( $index, $running, true ) || '' !== gaffr_racing_text( $rows[ $index ], $by_class ? 'classPosition' : 'position' ) );
	$end    = $placed ? max( array_keys( $placed ) ) + 1 : 0;
	array_splice( $others, 'dsq' === $state ? count( $others ) : $end, 0, array( $at ) );

	$rows[ $at ]['state'] = $state;
	unset( $rows[ $at ]['position'], $rows[ $at ]['classPosition'] );
	if ( '' !== $value ) {
		$rows[ $at ]['time'] = $value;
	}
	if ( 'dsq' === $state ) {
		unset( $rows[ $at ]['fastest'] );
	}
	return gaffr_racing_reorder( $rows, $others, $at, $by_class, $first );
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
