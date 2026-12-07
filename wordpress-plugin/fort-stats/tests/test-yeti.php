<?php
// The Yeti Challenge board: the cases of the stats repo's tests/test_yeti.py, plus the season.

function fstats_yeti_test_board( $today = '2027-01-15', ?FStats_Test_Source $db = null ) {
	$db            = $db ?: new FStats_Test_Source();
	$p             = fn( $id, $name, $bd, $qs, $aos ) => array( 'pax_id' => $id, 'handle' => $name, 'beatdowns' => $bd, 'qs' => $qs, 'unique_aos' => $aos );
	$db->standings = array(
		$p( 1, 'Plain', 30, 2, 9 ),    // Enough beatdowns, too few Qs: nothing.
		$p( 2, 'Warrior', 25, 3, 1 ),  // Exactly Winter Warrior.
		$p( 3, 'Beast', 50, 6, 10 ),   // Exactly Beast Mode (and Winter Warrior).
		$p( 4, 'Nearly', 60, 9, 9 ),   // One AO short of Beast: Winter Warrior.
		$p( 5, 'alpha', 25, 3, 1 ),    // Ties Warrior on every count: name order, ignoring case.
	);
	return fstats_yeti_payload( $db, '2026-12-21', '2027-03-20', $today, '2027-01-15T12:00:00' );
}

fortw_test(
	'Yeti: award thresholds',
	function () {
		$got = array_column( fstats_yeti_test_board()['board'], 'awards', 'name' );
		assert_same( array(), $got['Plain'] );
		assert_same( array( 'winter' ), $got['Warrior'] );
		assert_same( array( 'beast', 'winter' ), $got['Beast'] );
		assert_same( array( 'winter' ), $got['Nearly'] );
	}
);

fortw_test(
	'Yeti: order is award, then beatdowns, Qs, AOs, name',
	function () {
		$d = fstats_yeti_test_board();
		assert_same( array( 'Beast', 'Nearly', 'alpha', 'Warrior', 'Plain' ), array_column( $d['board'], 'name' ) );
		assert_same( array( 1, 2, 3, 4, 5 ), array_column( $d['board'], 'rank' ) );
		assert_same( array( 'pax' => 5, 'beast' => 1, 'winter' => 4 ), $d['totals'] );
		assert_same( 'beast', $d['board'][0]['award'] );
		assert_same( null, $d['board'][4]['award'] );
	}
);

fortw_test(
	'Yeti: live counts the days left including today',
	function () {
		$d = fstats_yeti_test_board( '2027-03-20' );
		assert_same( array( 'live', 1 ), array( $d['status'], $d['days_left'] ) );
		assert_same( 90, fstats_yeti_test_board( '2026-12-21' )['days_left'] );
	}
);

fortw_test(
	'Yeti: before the start there is no board and no query',
	function () {
		$db = new FStats_Test_Source();
		$d  = fstats_yeti_test_board( '2026-12-07', $db );
		assert_same( array( 'upcoming', 14, array() ), array( $d['status'], $d['days_until_start'], $d['board'] ) );
		assert_same( array(), array_filter( $db->calls, fn( $c ) => 'challenge_standings' === $c[0] ) );
	}
);

fortw_test(
	'Yeti: final after the last day',
	function () {
		assert_same( 'final', fstats_yeti_test_board( '2027-03-21' )['status'] );
	}
);

fortw_test(
	'Yeti: the season shown through the year',
	function () {
		assert_same( array( '2026-12-21', '2027-03-20' ), fstats_yeti_season( '2026-12-01' ) ); // Coming up.
		assert_same( array( '2026-12-21', '2027-03-20' ), fstats_yeti_season( '2026-12-31' ) );
		assert_same( array( '2026-12-21', '2027-03-20' ), fstats_yeti_season( '2027-03-20' ) ); // Last day.
		assert_same( array( '2026-12-21', '2027-03-20' ), fstats_yeti_season( '2027-11-30' ) ); // Final standings stay up.
		assert_same( array( '2025-12-21', '2026-03-20' ), fstats_yeti_season( '2026-11-30' ) );
		assert_same( array( '2027-12-21', '2028-03-20' ), fstats_yeti_season( '2027-12-01' ) );
	}
);
