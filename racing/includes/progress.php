<?php
/**
 * The line above results that follow a live blog: where the race is.
 *
 * @package gaffr-racing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read the total of laps, hours or stages.
 *
 * @param array $attributes Block attributes.
 * @return int 0 for none.
 */
function gaffr_racing_get_total( $attributes ) {
	$total = gaffr_racing_text( $attributes, 'total' );
	return ctype_digit( $total ) ? (int) $total : 0;
}

/**
 * Say how long a race is, or was.
 *
 * @param int    $total Number.
 * @param string $unit  "lap", "hour" or "stage".
 * @return string
 */
function gaffr_racing_describe_distance( $total, $unit ) {
	$number = number_format_i18n( $total );
	if ( 'hour' === $unit ) {
		/* translators: %s: number of hours. */
		return sprintf( _n( '%s hour', '%s hours', $total, 'gaffr-racing' ), $number );
	}
	if ( 'stage' === $unit ) {
		/* translators: %s: number of stages. */
		return sprintf( _n( '%s stage', '%s stages', $total, 'gaffr-racing' ), $number );
	}
	/* translators: %s: number of laps. */
	return sprintf( _n( '%s lap', '%s laps', $total, 'gaffr-racing' ), $number );
}

/**
 * Say which lap, hour or stage it is.
 *
 * @param int    $number Number.
 * @param int    $total  Total, or 0. A number above it is a mistake in one of the two.
 * @param string $unit   "lap", "hour" or "stage".
 * @return string
 */
function gaffr_racing_describe_number( $number, $total, $unit ) {
	$texts = array(
		'lap'   => array(
			/* translators: %s: number of the lap. */
			_x( 'Lap %s', 'number of a lap', 'gaffr-racing' ),
			/* translators: 1: number of the lap, 2: total number of laps. */
			__( 'Lap %1$s of %2$s', 'gaffr-racing' ),
		),
		'hour'  => array(
			/* translators: %s: number of the hour. */
			_x( 'Hour %s', 'number of an hour', 'gaffr-racing' ),
			/* translators: 1: number of the hour, 2: total number of hours. */
			__( 'Hour %1$s of %2$s', 'gaffr-racing' ),
		),
		'stage' => array(
			/* translators: %s: number of the stage. */
			_x( 'Stage %s', 'number of a stage', 'gaffr-racing' ),
			/* translators: 1: number of the stage, 2: total number of stages. */
			__( 'Stage %1$s of %2$s', 'gaffr-racing' ),
		),
	);
	return $total >= $number
		? sprintf( $texts[ $unit ][1], number_format_i18n( $number ), number_format_i18n( $total ) )
		: sprintf( $texts[ $unit ][0], number_format_i18n( $number ) );
}

/**
 * Get what stopped the race, if it has: a red flag or the finish.
 *
 * It is over once an entry says that the race goes on, or once there is a later lap. The
 * laps are often counted back after a red flag, and that is not a later one.
 *
 * @param array[] $entries All entries, oldest first.
 * @param array   $count   See gaffr_get_count() in Gaffr.
 * @return string Kind of the entry, or an empty string.
 */
function gaffr_racing_get_stop( $entries, $count ) {
	$stop = null;
	foreach ( $entries as $entry ) {
		if ( in_array( $entry['kind'], array( 'racing-red-flag', 'racing-finish' ), true ) ) {
			$stop = $entry;
		} elseif ( in_array( $entry['kind'], array( 'racing-green-flag', 'racing-start', 'racing-safety-car', 'racing-virtual-safety-car' ), true ) ) {
			$stop = null;
		}
	}
	if ( ! $stop ) {
		return '';
	}
	$before = array_filter( $count['steps'], static fn( $step ) => $step['time'] <= $stop['date'] );
	$at     = $before ? end( $before )['number'] : 0;
	return $count['since'] > $stop['date'] && $count['number'] > $at ? '' : $stop['kind'];
}

/**
 * Work out the line.
 *
 * @param array $attributes Block attributes.
 * @param array $live       Status, unit, count and entries of the live blog.
 * @return array "text", and "until" and "late" for one that is only true for a while. Empty
 *               for no line.
 */
function gaffr_racing_get_progress( $attributes, $live ) {
	if ( ! in_array( $live['unit'], array( 'lap', 'hour', 'stage' ), true ) ) {
		return array();
	}
	$total  = gaffr_racing_get_total( $attributes );
	$count  = $live['count'];
	$number = $count['number'];
	if ( 'not-started' === $live['status'] ) {
		return $total ? array( 'text' => gaffr_racing_describe_distance( $total, $live['unit'] ) ) : array();
	}
	if ( 'ended' === $live['status'] ) {
		// How far it went is only known when an entry has said so.
		$is_known = $count['entry'] && ( $number === $total || 'racing-finish' === $count['entry']['kind'] );
		return array(
			'text' => $is_known
				/* translators: %s: distance, such as 52 laps. */
				? sprintf( __( 'Ended after %s', 'gaffr-racing' ), gaffr_racing_describe_distance( $number, $live['unit'] ) )
				: __( 'Ended', 'gaffr-racing' ),
		);
	}
	$stop = gaffr_racing_get_stop( $live['entries'], $count );
	if ( $stop ) {
		return array( 'text' => 'racing-finish' === $stop ? __( 'Finished', 'gaffr-racing' ) : __( 'Red flag', 'gaffr-racing' ) );
	}
	if ( 'paused' === $live['status'] ) {
		return array( 'text' => __( 'Paused', 'gaffr-racing' ) );
	}
	if ( ! $number || ( $count['until'] && $count['until'] <= time() ) ) {
		return array( 'text' => __( 'Live', 'gaffr-racing' ) );
	}
	return array(
		'text'  => gaffr_racing_describe_number( $number, $total, $live['unit'] ),
		'until' => $count['until'],
		'late'  => __( 'Live', 'gaffr-racing' ),
	);
}

/**
 * Render the line. One without a text is there too, so that open pages can fill it.
 *
 * @param array $progress See gaffr_racing_get_progress().
 * @return string HTML.
 */
function gaffr_racing_render_progress( $progress ) {
	if ( empty( $progress['text'] ) ) {
		return '<p class="gaffr-racing-results__progress" hidden></p>';
	}
	$until = empty( $progress['until'] ) ? '' : sprintf( ' data-gaffr-until="%1$d" data-gaffr-late="%2$s"', $progress['until'], esc_attr( $progress['late'] ) );
	return '<p class="gaffr-racing-results__progress"' . $until . '>' . esc_html( $progress['text'] ) . '</p>';
}
