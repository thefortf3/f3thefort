<?php
/**
 * Fort Weekly → Guide: the editor's guide (templates/editor-guide.php), for everyone who can
 * work on events.
 *
 * @package FortWeekly
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_submenu_page(
			'edit.php?post_type=' . FORTW_POST_TYPE,
			__( 'The Fort Weekly: editor’s guide', 'fort-weekly' ),
			__( 'Guide', 'fort-weekly' ),
			'edit_fort_events',
			'fortw-guide',
			'fortw_render_guide_page'
		);
	},
	99 // Last in the menu.
);

function fortw_render_guide_page() {
	if ( ! current_user_can( 'edit_fort_events' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'fort-weekly' ), 403 );
	}
	?>
	<div class="wrap fortw-guide">
		<h1><?php esc_html_e( 'The Fort Weekly: editor’s guide', 'fort-weekly' ); ?></h1>
		<?php require FORT_WEEKLY_DIR . '/templates/editor-guide.php'; ?>
	</div>
	<?php
}
