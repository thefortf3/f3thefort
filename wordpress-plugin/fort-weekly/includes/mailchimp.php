<?php
/**
 * Mailchimp: publishes the week's issue. "Publish to Mailchimp" creates or updates the coming
 * Sunday's campaign and schedules it for that Sunday at 8pm Eastern, as the old newsletter app
 * did; pressing it again before then replaces the scheduled issue. Nothing here sends right away
 * or test-sends: the request helper allows only the schedule and unschedule actions, so no code
 * path can reach send, test, replicate or the rest.
 *
 *   define( 'FORT_MAILCHIMP_API_KEY', '…-us10' );
 *   define( 'FORT_MAILCHIMP_LIST_ID', '…' );                    // the audience
 *   define( 'FORT_MAILCHIMP_FROM_NAME', 'The Fort Weekly' );    // optional
 *   define( 'FORT_MAILCHIMP_FROM_EMAIL', 'newsletter@f3thefort.com' ); // optional
 *   define( 'FORT_MAILCHIMP_SEND_TIME', '20:00' );              // optional, Sunday, in FORT_WEEKLY_TZ
 *   define( 'FORT_MAILCHIMP_DRAFT_ONLY', true );                // optional: save drafts, never schedule
 *                                                               // (for test copies of the site)
 *
 * Campaigns are named like the newsletter app named them ("October 25, 2026" for the coming
 * Sunday), so an existing campaign from either is found and updated rather than duplicated.
 *
 * @package FortWeekly
 */

defined( 'ABSPATH' ) || exit;

function fortw_mailchimp_configured() {
	return defined( 'FORT_MAILCHIMP_API_KEY' ) && FORT_MAILCHIMP_API_KEY && defined( 'FORT_MAILCHIMP_LIST_ID' ) && FORT_MAILCHIMP_LIST_ID;
}

/** True when this site only saves drafts (FORT_MAILCHIMP_DRAFT_ONLY): a test copy of the site. */
function fortw_mc_draft_only() {
	return defined( 'FORT_MAILCHIMP_DRAFT_ONLY' ) && FORT_MAILCHIMP_DRAFT_ONLY;
}

/** Sunday's send time as "20:00" (FORT_MAILCHIMP_SEND_TIME, else the old app's 8pm). */
function fortw_mc_send_hhmm() {
	$t = defined( 'FORT_MAILCHIMP_SEND_TIME' ) ? (string) FORT_MAILCHIMP_SEND_TIME : '';
	return preg_match( '/^([01]\d|2[0-3]):(00|15|30|45)$/', $t ) ? $t : '20:00'; // Mailchimp schedules on the quarter hour.
}

/** The campaign's page in Mailchimp (log-in needed), where it can be previewed and test-sent. */
function fortw_mc_campaign_url( $web_id ) {
	$dc = substr( (string) strrchr( FORT_MAILCHIMP_API_KEY, '-' ), 1 );
	return 'https://' . ( $dc ? $dc : 'us10' ) . '.admin.mailchimp.com/campaigns/show?id=' . rawurlencode( (string) $web_id );
}

function fortw_mc_from() {
	return array(
		'name'  => defined( 'FORT_MAILCHIMP_FROM_NAME' ) ? FORT_MAILCHIMP_FROM_NAME : 'The Fort Weekly',
		'email' => defined( 'FORT_MAILCHIMP_FROM_EMAIL' ) ? FORT_MAILCHIMP_FROM_EMAIL : 'newsletter@f3thefort.com',
	);
}

/** One Mailchimp API call. Returns the decoded body, or WP_Error. */
function fortw_mc_request( $method, $path, $body = null ) {
	if ( ! fortw_mailchimp_configured() ) {
		return new WP_Error( 'fortw_mc', __( 'Mailchimp is not set up.', 'fort-weekly' ) );
	}
	// Of Mailchimp's campaign actions only schedule and unschedule are allowed: never send, test,
	// replicate, resend…, and no scheduling at all on a draft-only site.
	if ( preg_match( '#/actions/([a-z-]+)#', $path, $m ) && ( fortw_mc_draft_only() || ! in_array( $m[1], array( 'schedule', 'unschedule' ), true ) || 'POST' !== $method ) ) {
		return new WP_Error( 'fortw_mc_refused', 'Refused: Fort Weekly only creates, updates and schedules campaigns.' );
	}
	if ( ! in_array( $method, array( 'GET', 'POST', 'PATCH', 'PUT', 'DELETE' ), true ) ) {
		return new WP_Error( 'fortw_mc_refused', 'Refused: unknown method.' );
	}
	$dc       = substr( strrchr( FORT_MAILCHIMP_API_KEY, '-' ), 1 );
	$response = wp_remote_request(
		'https://' . ( $dc ? $dc : 'us10' ) . '.api.mailchimp.com/3.0' . $path,
		array(
			'method'  => $method,
			'timeout' => 20,
			'headers' => array(
				'Authorization' => 'Basic ' . base64_encode( 'fortweekly:' . FORT_MAILCHIMP_API_KEY ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				'Content-Type'  => 'application/json',
			),
			'body'    => null === $body ? null : wp_json_encode( $body ),
		)
	);
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( $code >= 300 ) {
		$detail = is_array( $data ) ? ( $data['detail'] ?? '' ) . ( ! empty( $data['errors'] ) ? ' ' . implode( '; ', array_column( $data['errors'], 'message' ) ) : '' ) : '';
		return new WP_Error( 'fortw_mc', sprintf( 'Mailchimp said %d: %s', $code, trim( $detail ) ) );
	}
	return is_array( $data ) ? $data : array();
}

/**
 * Publishes the coming Sunday's issue with $html: creates its campaign, or updates the one with
 * that name, then schedules it for Sunday at the send time. A campaign that is already scheduled
 * is unscheduled, updated and scheduled again. One that is sending or sent is left alone, and
 * nothing is touched once the send time is less than 15 minutes away.
 *
 * With $schedule false (a draft-only site) it only saves: a scheduled campaign is left alone and
 * a paused one stays paused.
 *
 * Returns array( id, web_id, url (the campaign in Mailchimp), preview (its web version, once
 * scheduled; '' otherwise), action: created|updated, scheduled (bool), send_at (UTC, or ''),
 * paused (bool), title, subject ) or WP_Error.
 */
function fortw_mc_publish( $html, $today, $schedule = true, $now = null ) {
	$sunday   = fortw_next_sunday( $today );
	$title    = fortw_campaign_title( $sunday );
	$send_at  = $schedule ? fortw_send_time_utc( $sunday, fortw_mc_send_hhmm(), FORT_WEEKLY_TZ ) : '';
	$from     = fortw_mc_from();
	$settings = array(
		'subject_line' => fortw_campaign_subject( $sunday ),
		'preview_text' => 'Read your newsletter!',
		'title'        => $title,
		'from_name'    => $from['name'],
		'reply_to'     => $from['email'],
	);

	if ( $schedule && strtotime( $send_at ) - ( null === $now ? time() : (int) $now ) < 15 * MINUTE_IN_SECONDS ) {
		/* translators: %s: campaign name */
		return new WP_Error( 'fortw_mc_late', sprintf( __( 'It’s too close to the send time for “%s”, so nothing was changed. Make any last changes in Mailchimp.', 'fort-weekly' ), $title ) );
	}

	$list = fortw_mc_request(
		'GET',
		'/campaigns?' . http_build_query(
			array(
				'count'             => 200,
				'since_create_time' => gmdate( 'c', time() - 60 * DAY_IN_SECONDS ),
				'sort_field'        => 'create_time',
				'sort_dir'          => 'DESC',
				'fields'            => 'campaigns.id,campaigns.web_id,campaigns.status,campaigns.settings.title',
			)
		)
	);
	if ( is_wp_error( $list ) ) {
		return $list;
	}
	$existing = null;
	foreach ( (array) ( $list['campaigns'] ?? array() ) as $c ) {
		if ( ( $c['settings']['title'] ?? '' ) === $title ) {
			$existing = $c;
			break;
		}
	}

	$unscheduled = false;
	if ( $existing ) {
		if ( 'schedule' === $existing['status'] && ! $schedule ) {
			/* translators: %s: campaign name */
			return new WP_Error( 'fortw_mc_locked', sprintf( __( 'The “%s” campaign is scheduled in Mailchimp, so it was left alone.', 'fort-weekly' ), $title ) );
		}
		if ( ! in_array( $existing['status'], array( 'save', 'paused', 'schedule' ), true ) ) {
			/* translators: 1: campaign name, 2: its Mailchimp status */
			return new WP_Error( 'fortw_mc_locked', sprintf( __( 'The “%1$s” campaign is already %2$s in Mailchimp, so it was left alone.', 'fort-weekly' ), $title, $existing['status'] ) );
		}
		$id = $existing['id'];
		if ( 'schedule' === $existing['status'] ) {
			$done = fortw_mc_request( 'POST', '/campaigns/' . rawurlencode( $id ) . '/actions/unschedule' );
			if ( is_wp_error( $done ) ) {
				return $done; // Still scheduled as it was.
			}
			$unscheduled = true;
		}
		$saved = fortw_mc_request( 'PATCH', '/campaigns/' . rawurlencode( $id ), array( 'settings' => $settings ) );
		if ( ! is_wp_error( $saved ) ) {
			$saved = fortw_mc_request( 'PUT', '/campaigns/' . rawurlencode( $id ) . '/content', array( 'html' => $html ) );
		}
		if ( is_wp_error( $saved ) ) {
			return $unscheduled ? fortw_mc_unscheduled_error( $title, $saved ) : $saved;
		}
		$web_id = $existing['web_id'] ?? 0;
		$action = 'updated';
	} else {
		$made = fortw_mc_request(
			'POST',
			'/campaigns',
			array(
				'type'       => 'regular',
				'recipients' => array( 'list_id' => FORT_MAILCHIMP_LIST_ID ),
				'settings'   => $settings,
			)
		);
		if ( is_wp_error( $made ) ) {
			return $made;
		}
		$content = fortw_mc_request( 'PUT', '/campaigns/' . rawurlencode( $made['id'] ) . '/content', array( 'html' => $html ) );
		if ( is_wp_error( $content ) ) {
			fortw_mc_request( 'DELETE', '/campaigns/' . rawurlencode( $made['id'] ) ); // Remove the empty draft we just made.
			return $content;
		}
		$id     = $made['id'];
		$web_id = $made['web_id'] ?? 0;
		$action = 'created';
	}

	$preview = '';
	if ( $schedule ) {
		$done = fortw_mc_request( 'POST', '/campaigns/' . rawurlencode( $id ) . '/actions/schedule', array( 'schedule_time' => $send_at ) );
		if ( is_wp_error( $done ) ) {
			return fortw_mc_unscheduled_error( $title, $done );
		}
		// Once it's scheduled, Mailchimp's web version works: a link anyone can open, no log-in.
		// It's scheduled either way, so a failure here only leaves the link out.
		$info = fortw_mc_request( 'GET', '/campaigns/' . rawurlencode( $id ) . '?fields=archive_url,long_archive_url' );
		if ( ! is_wp_error( $info ) ) {
			$preview = (string) ( $info['long_archive_url'] ?? '' ) ?: (string) ( $info['archive_url'] ?? '' );
		}
	}
	return array(
		'id'        => $id,
		'web_id'    => $web_id,
		'url'       => fortw_mc_campaign_url( $web_id ),
		'preview'   => $preview,
		'action'    => $action,
		'scheduled' => (bool) $schedule,
		'send_at'   => $send_at,
		'paused'    => ! $schedule && $existing && 'paused' === $existing['status'],
		'title'     => $title,
		'subject'   => $settings['subject_line'],
	);
}

/** The campaign was saved (or unscheduled) but couldn't be scheduled: say plainly it won't go out. */
function fortw_mc_unscheduled_error( $title, $error ) {
	return new WP_Error(
		'fortw_mc_unscheduled',
		/* translators: 1: campaign name, 2: the reason, e.g. "Mailchimp said 400: …" */
		sprintf( __( '“%1$s” is saved in Mailchimp but NOT scheduled, so it won’t go out as it stands (%2$s). Press Publish to Mailchimp again, or schedule it in Mailchimp.', 'fort-weekly' ), $title, rtrim( $error->get_error_message(), '.' ) )
	);
}
