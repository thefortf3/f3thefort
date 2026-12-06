<?php
/**
 * The editor's guide, shown at Fort Weekly → Guide (includes/admin-guide.php). Plain HTML in
 * English; keep it in step with the screens' labels when they change.
 *
 * @package FortWeekly
 */

defined( 'ABSPATH' ) || exit;

$fortw_screen = function ( $page, $label ) {
	return '<a href="' . esc_url( admin_url( 'edit.php?post_type=' . FORTW_POST_TYPE . ( $page ? '&page=' . $page : '' ) ) ) . '"><strong>' . esc_html( $label ) . '</strong></a>';
};
?>
<nav class="fortw-guide__toc" aria-label="Contents">
	<a href="#getting-in">Getting in</a>
	<a href="#the-week">The week at a glance</a>
	<a href="#reviewing">Reviewing submissions</a>
	<a href="#editing">Editing an event</a>
	<a href="#region">Region info</a>
	<a href="#the-issue">Building the issue</a>
	<a href="#publishing">Publishing to Mailchimp</a>
	<a href="#troubleshooting">When something looks wrong</a>
	<a href="#admins">For site admins</a>
</nav>

<h2 id="getting-in">Getting in</h2>
<p>You run The Fort Weekly from the f3thefort.com WordPress dashboard. PAX submit events on the site, you approve them, and the approved events fill the website and each Sunday's newsletter.</p>
<ul>
	<li><strong>Log in</strong> at <strong>f3thefort.com/wp-admin</strong> with your own account. Ask a site admin to make you one with the <strong>Fort editor</strong> (or <strong>Editor</strong>) role. Don't share logins: each approver gets their own.</li>
	<li><strong>You land on the approval queue.</strong> Everything you need is under <strong>Fort Weekly</strong> in the left-hand menu, including this guide.</li>
	<li><strong>What a Fort editor can't do:</strong> change plugins, themes, settings or users, or delete anything for good. You archive instead, and archived events can be restored.</li>
</ul>
<table class="widefat striped">
	<thead><tr><th>Screen (under Fort Weekly)</th><th>What you do there</th></tr></thead>
	<tbody>
		<tr><td><?php echo $fortw_screen( '', 'Events' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td><td>Approve, reject, feature, hold or archive events. The menu shows how many are waiting.</td></tr>
		<tr><td><strong>Tags</strong></td><td>The sections events are grouped in (What's Hot, I2, Weekly…), with their colour and order.</td></tr>
		<tr><td><strong>Desk of the Nan'tan</strong></td><td>The note at the top of the newsletter.</td></tr>
		<tr><td><strong>Shovel flags &amp; VQs</strong></td><td>This week's shovel flags and VQs for the newsletter's region table.</td></tr>
		<tr><td><strong>Region</strong></td><td>Standing content: Every week (the Three F's), SLT, helpful links, the FNG goal.</td></tr>
		<tr><td><?php echo $fortw_screen( 'fortw-newsletter', 'Newsletter' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td><td>Preview this week's issue and publish it to Mailchimp.</td></tr>
	</tbody>
</table>

<h2 id="the-week">The week at a glance</h2>
<p>Each issue goes out on Sunday evening and covers the Monday-to-Sunday week after it. For example, the December 6 issue covers December 7 to 13. A typical week for the editors:</p>
<ol>
	<li><strong>All week: approve events as they come in.</strong> Slack posts "new event needs approval" in the editors' channel, and the <strong>Events</strong> menu shows a count. Approved events go on the site straight away.</li>
	<li><strong>By Saturday: update the region info.</strong>
		<ul>
			<li><strong>Desk of the Nan'tan:</strong> this week's note, or clear it if there isn't one.</li>
			<li><strong>Shovel flags &amp; VQs:</strong> replace last week's rows.</li>
			<li><strong>Region:</strong> only when something changed (SLT, a link, a regular event).</li>
		</ul>
	</li>
	<li><strong>Saturday or Sunday: check the issue.</strong> Open <strong>Newsletter</strong>, read the preview at <strong>Phone</strong> and <strong>Email width</strong>, and fix anything on the event or region screens. The preview updates when you reload.</li>
	<li><strong>Publish to Mailchimp.</strong> It schedules the issue to go out on Sunday at 8pm. Publish again any time before then to replace it with the latest.</li>
	<li><strong>Check it.</strong> Open <strong>Preview</strong> to read it as subscribers will see it. Anyone can open that link, so you can post it for the other editors. To send yourself a test, use <strong>Open in Mailchimp</strong>.</li>
</ol>
<p>Nothing needs clearing out afterwards. Events leave the newsletter on their own once their last date has passed.</p>

<h2 id="reviewing">Reviewing submissions</h2>
<p>New events wait in <strong>Fort Weekly → Events → Needs approval</strong> until an editor approves them. Slack's <strong>Review</strong> button opens the same event.</p>
<p><strong>Each row shows</strong> the title and the start of the description; when, where and who's Q; whether it has a flyer and a sign-up link; and the submitter's F3 name, email and phone. Hover a row for its actions.</p>
<table class="widefat striped">
	<thead><tr><th>To</th><th>Do this</th><th>What happens</th></tr></thead>
	<tbody>
		<tr><td><strong>Approve</strong></td><td><strong>Approve</strong> on the row, or <strong>Publish</strong> on the edit screen</td><td>On the site right away, and in each newsletter until its last date passes. If submitter emails are turned on, the submitter gets one.</td></tr>
		<tr><td><strong>Reject</strong></td><td><strong>Reject…</strong>, then add a reason</td><td>Off the site and out of the newsletter. The reason is only for other editors; the submitter isn't told. You can approve it later from <strong>Rejected</strong>.</td></tr>
		<tr><td><strong>Fix it first</strong></td><td>Open the event, correct it, then <strong>Publish</strong></td><td>Fix typos, times or the summary yourself. To ask the submitter something, use the contact details on the row.</td></tr>
		<tr><td><strong>Approve several</strong></td><td>Tick the rows, then <strong>Bulk actions → Approve</strong></td><td>Each one is approved as if you'd done it singly.</td></tr>
	</tbody>
</table>
<p><strong>Changes to live events.</strong> Submitters get a private link to edit their own event. An edit to an approved event shows up in Needs approval as <strong>Change to live event</strong>. The live version stays as it is until you act.</p>
<ul>
	<li><strong>Compare before / after</strong> shows what's live now next to what's proposed.</li>
	<li><strong>Approve change</strong> copies the proposal onto the live event. <strong>Reject</strong> leaves the live event as it was.</li>
	<li>If the link gets into the wrong hands, open the event and use <strong>Reset link</strong> in the <em>Submitted by</em> box. The old link stops working.</li>
</ul>

<h2 id="editing">Editing an event</h2>
<p>Click an event's title to open it. Change what you need, then click <strong>Update</strong> (or <strong>Publish</strong> if it isn't approved yet). Everything shows on the site immediately and in the newsletter preview when you reload it.</p>
<table class="widefat striped">
	<thead><tr><th>Box</th><th>What goes in it</th></tr></thead>
	<tbody>
		<tr><td><strong>Title and description</strong></td><td>The event page's text. Bold, links, lists and images all work.</td></tr>
		<tr><td><strong>Featured image</strong></td><td>The flyer. It shows on the event page and next to the event in the newsletter.</td></tr>
		<tr><td><strong>Tags</strong></td><td>The section it belongs to (What's Hot, I2, Weekly…). An event with several tags shows the first by tag order.</td></tr>
		<tr><td><strong>Dates</strong></td><td>One row per date, with optional start and end times. <strong>Add a date</strong> for multi-day or repeating events. No dates at all makes it an <strong>Ongoing</strong> item.</td></tr>
		<tr><td><strong>Details</strong></td><td>Q (who's leading), Where, Sign-up or details link, Video link.</td></tr>
		<tr><td rowspan="3"><strong>Newsletter</strong></td><td><strong>Summary</strong>: a sentence or two for the newsletter and homepage. Left empty, it uses the start of the description. <strong>Write one for me</strong> drafts one for you to edit.</td></tr>
		<tr><td><strong>Featured</strong>: the big card at the top of the site and the newsletter. Only one event at a time, so ticking it un-features the last one.</td></tr>
		<tr><td><strong>Hold from the newsletter</strong>: stays on the site but leaves the issue.</td></tr>
		<tr><td><strong>Pre-blast</strong></td><td>Tick to post a pre-blast in the Pre-Blast category when you approve it.</td></tr>
		<tr><td><strong>Submitted by</strong></td><td>The submitter's name, email and phone, and their edit link. Only editors see this.</td></tr>
	</tbody>
</table>
<p><strong>Times use F3's 24-hour form.</strong> Type them however you like ("6:30am", "6-7pm") and they're saved as 0630 or 1800–1900. Something that isn't a time, like "TBD", is kept as typed. Check those before approving.</p>
<p><strong>Things that run over several days</strong> (a theme for the month, a week-long drive) get a <strong>Last day</strong> next to their date. Until it starts, it shows on its first day, marked "Through Sat Nov 22". It stays in This week through the week it starts, and from the Monday after it moves to <strong>Happening now</strong> on the homepage and in the issue, until its last day passes. Submitters can fill in Last day on the form too; check it when you approve.</p>
<p><strong>Don't miss</strong> is for things that need more than a week's notice, like a race sign-up or a party that needs volunteers. Click <strong>Don't miss</strong> under the event in the list, or tick it in the Newsletter box. It then shows in full above This week, on the site and in the issue, until its date reaches This week. Several can be on at once; the featured event never needs it.</p>
<p><strong>Archive instead of delete.</strong> <strong>Archive</strong> takes an event off the site and out of the newsletter, and <strong>Restore</strong> brings it back. Past events don't need archiving: they drop out of the newsletter by themselves.</p>

<h2 id="region">Region info</h2>
<p>Three screens hold the parts of the issue that aren't events. Each saves with its <strong>Save</strong> button. The site shows the change at once, and the newsletter preview picks it up when you reload.</p>
<table class="widefat striped">
	<thead><tr><th>Screen</th><th>Fields</th><th>How often</th></tr></thead>
	<tbody>
		<tr><td><strong>Desk of the Nan'tan</strong></td><td>Heading, From, Note, and an optional image</td><td>Weekly, when there's a note. Leave it empty to drop the section.</td></tr>
		<tr><td><strong>Shovel flags &amp; VQs</strong></td><td>Shovel flags (From, To, AO) and VQs this week (Name, AO)</td><td>Weekly. Replace last week's rows.</td></tr>
		<tr><td><strong>Region</strong></td><td>Every week (the Three F's), Shared leadership (SLT), Helpful links, and the FNG goal this year</td><td>When something changes</td></tr>
	</tbody>
</table>
<p><strong>Rows</strong> are added with <strong>Add a row</strong>, reordered with the ↑ ↓ arrows and removed with ✕.</p>
<p><strong>Every week</strong> lists regular events and calendar links under Fitness, Fellowship or Faith. The 2nd F and 3rd F events in GloomSchedule are added automatically with GloomSchedule's times and places. Only type in the ones GloomSchedule doesn't have, like a monthly pizza night. If you type one with the same name as a GloomSchedule event, GloomSchedule's version wins.</p>
<p><strong>FNG numbers come from the FNG sign-up sheet,</strong> not from anything you type here. That includes the year's count and the FNGs listed for the week. You only set the year's goal. If a count looks wrong, fix the sheet. An administrator can then use <strong>Refresh now</strong> under Settings → Fort Stats rather than wait for the scheduled update.</p>

<h2 id="the-issue">Building the issue</h2>
<p>The issue builds itself from what's approved, so you don't lay it out by hand. <?php echo $fortw_screen( 'fortw-newsletter', 'Fort Weekly → Newsletter' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> shows it as it stands right now. The top line counts the events, for example "This week's issue: 6 this week, 4 coming up, 2 ongoing. Featured: Convergence."</p>
<ul>
	<li><strong>Phone / Email width</strong> switch the preview between a phone screen and a desktop email client.</li>
	<li><strong>Download email HTML</strong> saves the finished email, if you ever need it outside Mailchimp.</li>
	<li><strong>To change the issue</strong>, change the event or region screen and reload the preview.</li>
</ul>
<p><strong>From top to bottom, the issue has:</strong></p>
<ol>
	<li><strong>The masthead</strong> with the week's date.</li>
	<li><strong>The region table:</strong> FNG challenge progress, shovel flags, VQs and this week's FNGs.</li>
	<li><strong>Desk of the Nan'tan.</strong></li>
	<li><strong>Featured:</strong> the one featured event, as a big card.</li>
	<li><strong>Don't miss:</strong> events flagged for advance notice, soonest first, until they reach This week. They also keep a one-line link at their date.</li>
	<li><strong>This week:</strong> events with a date in the issue's Monday-to-Sunday week, grouped by day.</li>
	<li><strong>Happening now:</strong> things with a last day that started before the issue's Monday and are still on, ending soonest first.</li>
	<li><strong>Coming up:</strong> events whose next date is later, soonest first.</li>
	<li><strong>Ongoing:</strong> events with no dates, A to Z.</li>
	<li><strong>Every week:</strong> the Three F's table and the helpful links.</li>
	<li><strong>The footer:</strong> your SLT, a link to submit an event, and contact details.</li>
</ol>
<p>An empty section is left out. An event leaves the issue when it's held, rejected, archived or past its last date. Each event's title and link go to its page on the site.</p>

<h2 id="publishing">Publishing to Mailchimp</h2>
<p><strong>Publish to Mailchimp</strong> puts the issue in Mailchimp and schedules it to go to the whole list on <strong>Sunday at 8pm</strong>. Until then you can publish again as often as you like: each time replaces the scheduled issue with the latest. Nothing goes out the moment you press it, and WordPress never sends test emails.</p>
<ol>
	<li>On <?php echo $fortw_screen( 'fortw-newsletter', 'Fort Weekly → Newsletter' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>, click <strong>Publish to Mailchimp</strong>. The confirmation names the issue and when it goes out; click OK.</li>
	<li>It creates the coming Sunday's campaign, or updates the one already there. The campaign is named for the Sunday ("December 6, 2026") and its subject is "F3 The Fort Weekly Newsletter - 12/06/2026".</li>
	<li>A message confirms "Published: “December 6, 2026” is scheduled to go out Sunday, December 6 at 8:00pm", with two links:
		<ul>
			<li><strong>Preview ↗</strong>: the issue as subscribers will see it. Anyone with the link can open it, no log-in needed.</li>
			<li><strong>Open in Mailchimp ↗</strong>: the campaign itself (log in to Mailchimp first), where you can send yourself a test.</li>
		</ul>
	</li>
	<li><strong>Recently published</strong>, at the bottom of the screen, lists who published which issue and when, with the same links.</li>
</ol>
<p><strong>Changed something?</strong> Publish again before the send time. WordPress takes the scheduled issue back, updates it and schedules it again for the same time.</p>
<ul>
	<li><strong>In the last 15 minutes</strong> before it goes out, WordPress won't touch it. Make any last-minute change in Mailchimp.</li>
	<li><strong>Once it's sending or sent,</strong> WordPress leaves it alone and says so.</li>
	<li><strong>To stop an issue going out,</strong> unschedule it in Mailchimp. Publishing again would schedule it again.</li>
</ul>
<p>If the button is greyed out, Mailchimp isn't connected on the site. Ask a site admin. On a test copy of the site the button reads <strong>Save as Mailchimp draft</strong> and never schedules.</p>

<h2 id="troubleshooting">When something looks wrong</h2>
<p>Most surprises come from an event's dates or status. Check those first.</p>
<table class="widefat striped">
	<thead><tr><th>What you see</th><th>Why</th><th>Fix</th></tr></thead>
	<tbody>
		<tr><td>An event is missing from the issue</td><td>It's still in Needs approval, or it's held, archived or past</td><td>Approve it, or untick <strong>Hold from the newsletter</strong>. Check <strong>Held from newsletter</strong> and <strong>Past</strong> in Events.</td></tr>
		<tr><td>It's under Coming up, not This week</td><td>Its next date is outside the issue's Monday-to-Sunday week</td><td>Check its <strong>Dates</strong>. The issue covers the week after the Sunday it goes out.</td></tr>
		<tr><td>A time shows as typed ("TBD")</td><td>It couldn't be read as a time</td><td>Fix it in <strong>Dates</strong>, e.g. 0530 or 6:30am.</td></tr>
		<tr><td>The featured event changed</td><td>Only one event can be featured, so the last one ticked wins</td><td>Feature the one you want again.</td></tr>
		<tr><td>The FNG count or names are wrong</td><td>They come from the FNG sign-up sheet</td><td>Fix the sheet. An admin can use <strong>Refresh now</strong>.</td></tr>
		<tr><td>An Every week event has the wrong time or place</td><td>It comes from GloomSchedule</td><td>Fix it in GloomSchedule.</td></tr>
		<tr><td><strong>Write one for me</strong> or <strong>Publish to Mailchimp</strong> is greyed out</td><td>That service isn't connected on the site</td><td>Ask a site admin.</td></tr>
		<tr><td>"…is saved in Mailchimp but NOT scheduled"</td><td>Mailchimp took the issue but wouldn't schedule it; the message says why</td><td>Press <strong>Publish to Mailchimp</strong> again. If it still fails, schedule it in Mailchimp, or ask a site admin. It won't go out until it's scheduled.</td></tr>
		<tr><td>"It's too close to the send time"</td><td>It goes out in under 15 minutes</td><td>Make the change in Mailchimp, or leave it.</td></tr>
		<tr><td>"…is already sent in Mailchimp"</td><td>This Sunday's issue has gone out</td><td>Nothing to do. Next week's issue starts on Monday.</td></tr>
		<tr><td>A submitter lost their edit link</td><td>—</td><td>Copy it from the event's <strong>Submitted by</strong> box and send it to them.</td></tr>
		<tr><td>The site still shows the old version</td><td>The page cache hasn't caught up</td><td>Wait a few minutes and reload. If it persists, ask a site admin.</td></tr>
	</tbody>
</table>
<p><strong>Who to ask:</strong> the other editors in Slack for anything about an event or the issue. Ask a site admin for logins, a greyed-out button, or anything that looks broken.</p>

<h2 id="admins">For site admins</h2>
<p>Fort editors don't see these; administrators do.</p>
<ul>
	<li><strong>Appearance → Customize → Who we are:</strong> the homepage introduction, the three F's and "Every F3 workout is…". Leave a box empty to go back to the default wording.</li>
	<li><strong>Appearance → Customize → About page:</strong> the "In the community" tiles on the page at /about/, one per line as <code>figure | label | what</code>, e.g. <code>~200 | Turkeys | donated during Thanksgiving</code>. Anything written in the About page's own editor shows below the tiles.</li>
	<li><strong>Settings → Fort Stats → Refresh now:</strong> reloads the schedule, AOs and FNG numbers straight away.</li>
	<li><strong>Accounts:</strong> Users → Add New, with the <strong>Fort editor</strong> role for newsletter editors. Anyone with the <strong>Editor</strong> role can run Fort Weekly too.</li>
</ul>
