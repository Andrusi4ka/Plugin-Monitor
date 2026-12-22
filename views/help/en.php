<?php
/**
 * Help in English. Nothing here is secret: all of it shows in the code too.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="plugin-monitor-help">
	<nav class="plugin-monitor-help__contents" aria-label="Contents">
		<ol>
			<li><a href="#pm-help-what">What it is</a></li>
			<li><a href="#pm-help-pages">The centre's pages</a></li>
			<li><a href="#pm-help-start">First setup</a></li>
			<li><a href="#pm-help-move">Changing the centre</a></li>
			<li><a href="#pm-help-beacon">The beacon in a new plugin</a></li>
			<li><a href="#pm-help-trouble">When something is wrong</a></li>
		</ol>
	</nav>

	<section id="pm-help-what">
		<h2>1. What it is</h2>
		<p>Plugin Monitor shows which sites run our plugins (Success Screens, for one), which versions, whether they need an update and who did what with them. The site Plugin Monitor runs on is the <strong>centre</strong>.</p>
		<p>Each of our plugins carries a small module, the <strong>beacon</strong> (the <code>beacon/</code> folder). It reports the site to the centre by itself: once a day, and whenever the plugin is installed, activated, updated, deactivated or deleted. No site is added by hand: a site appears after its first report.</p>

		<h3>How the beacon finds the centre</h3>
		<ol class="plugin-monitor-help__flow">
			<li><strong>The beacon</strong> has two things built in: a link to the address file on GitHub and the centre's public key.</li>
			<li><strong>The address file</strong> is <code>address.json</code> in the <code>Andrusi4ka/plugin-monitor-address</code> repository: the centre's address, signed.</li>
			<li><strong>The check.</strong> The beacon checks the signature with the public key. When it is right, it keeps the address.</li>
			<li><strong>The centre.</strong> The beacon sends the site's data there.</li>
		</ol>
		<p>The key works like a seal. The centre seals the address file with its secret key; the beacon checks the seal with the public one. A file with another address and without that seal is refused, so no one can send our sites to another centre.</p>
		<div class="plugin-monitor-help__note plugin-monitor-help__note--warn">
			<p><strong>The secret key is kept only in the centre's database.</strong> Back the database up. If Plugin Monitor is deleted or the database is lost, the key is gone and every plugin has to be released again with a new key.</p>
		</div>

		<h3>What is sent</h3>
		<p>The site's address, its WordPress and PHP versions; our plugins: version, whether active, the newer version WordPress offers; how many users of each role may use the plugin; the role of whoever changed something. From beacon 1.2.0 on also the plugin's description and author, its requirements and changelog from <code>readme.txt</code> and the pictures of its <code>README.md</code>. <strong>User names are never sent.</strong></p>

		<h3>Is it secret</h3>
		<p>No. This help, the public key and the address file are not secret: they are in the plugins' code anyway. Whoever installs Plugin Monitor gets a centre of their own with a key of their own, and our sites do not report there. Only the centre's database, with the secret key, needs guarding.</p>
	</section>

	<section id="pm-help-pages">
		<h2>2. The centre's pages</h2>
		<p>All in the admin, menu <span class="plugin-monitor-help__ui">Plugin Monitor</span>. Everyone picks their own language in <span class="plugin-monitor-help__ui">Settings → Language</span>: English, Ukrainian or WordPress's.</p>
		<table class="widefat striped plugin-monitor-help__table">
			<thead>
				<tr><th>Page</th><th>What is there</th></tr>
			</thead>
			<tbody>
				<tr>
					<td><span class="plugin-monitor-help__ui">Overview</span></td>
					<td>Our plugins as cards, with a search by name. A plugin appears here by itself: from GitHub after its first release, before any site has it (then "On 0 sites"), or from a site's report. A card tells on how many sites the plugin is and how many need an update. A click on the name opens a window with the tabs <em>Description</em>, <em>Screenshots</em> (when its README has any) and <em>Changelog</em>; its button <span class="plugin-monitor-help__ui">Download from GitHub</span> gives the zip of the latest release at once, ready to upload to a site. A click on "On N sites" opens the plugin's page. <span class="plugin-monitor-help__ui">Download report</span> gives an Excel file with every site and our plugins on it: the version and whether the plugin is active.</td>
				</tr>
				<tr>
					<td><span class="plugin-monitor-help__ui">A plugin's page</span></td>
					<td>
						The sites with the plugin, 50 a page, with a search by address. A click on a heading sorts.
						<ul>
							<li><strong>Site</strong> leads to the site's events.</li>
							<li><strong>Version</strong>, <strong>Installed</strong>, <strong>Updated</strong>: dates; the exact time in the tooltip.</li>
							<li><strong>Freshness</strong>: <span class="plugin-monitor-tag plugin-monitor-tag--good">Up to date</span> or <span class="plugin-monitor-tag plugin-monitor-tag--warn">Needs an update</span>.</li>
							<li><strong>Activity</strong>: <span class="plugin-monitor-tag plugin-monitor-tag--active">Active</span>, <span class="plugin-monitor-tag plugin-monitor-tag--off">Not active since a date</span> or <span class="plugin-monitor-tag plugin-monitor-tag--deleted">Deleted on a date</span>. Deleted ones come last and the cards do not count them.</li>
							<li><strong>Contact</strong>: when the site last reported; after 7 days <span class="plugin-monitor-tag plugin-monitor-tag--bad">No contact since a date</span>.</li>
							<li><strong>Access</strong>: how many users of which role may use the plugin.</li>
						</ul>
					</td>
				</tr>
				<tr>
					<td><span class="plugin-monitor-help__ui">Events</span></td>
					<td>The history: what was installed, activated, updated, deactivated, deleted, when and by which role (or "automatically", "from here"). A search by the site's address, filters by event and plugin, sorting. "Found on the site": a plugin already there when the site first reported.</td>
				</tr>
				<tr>
					<td><span class="plugin-monitor-help__ui">Settings</span></td>
					<td>Language, Access (which roles see the centre), History (how many months to keep events, 12 at first), Alerts (on or off for everyone), Page without logging in, Connection (the address file and the public key) and this help. Administrators only.</td>
				</tr>
				<tr>
					<td><span class="plugin-monitor-help__ui">Page without logging in</span></td>
					<td>The same Overview and plugins' pages (not the Events) at an address of this site, for those without an account here (a client, a colleague), behind a password. Turned on in <span class="plugin-monitor-help__ui">Settings → Page without logging in</span>: an address (say <code>monitor</code>) and a password of at least 8 characters. Only to look at: without the report, the search of a plugin's sites and the admin's bars. Search engines do not see it. Whoever gives the password sees the pages for 12 hours; after five wrong passwords from one address, it waits 15 minutes. A new password logs out everyone who gave the old one. Users who see the centre in the admin need no password there.</td>
				</tr>
			</tbody>
		</table>
		<div class="plugin-monitor-help__note">
			<p><strong>The centre only shows.</strong> Nothing can be started or changed on the sites from it. It asks nothing of the sites: it waits for their reports and shows them. Fresh data comes once a day and whenever something is done with a plugin.</p>
			<p>The latest version of each plugin the centre reads on GitHub once an hour, from <code>update.json</code> of its latest release. If GitHub does not answer, the highest version the sites report counts.</p>
			<p>It then also looks for new plugins among the public repositories of our account: a repository whose latest release has an <code>update.json</code> is a plugin. The description, changelog and screenshots of a new release the centre reads on GitHub too, by the tag <code>vX.Y.Z</code>.</p>
		</div>
		<p>Plugin Monitor itself updates like any plugin, from its releases on GitHub. After an update a "What's new" window shows once.</p>
	</section>

	<section id="pm-help-start">
		<h2>3. First setup of the centre</h2>
		<ol>
			<li>Install and activate Plugin Monitor on a site <strong>with HTTPS</strong> (without it sites will not report there).</li>
			<li>Open <span class="plugin-monitor-help__ui">Settings → Connection</span>. There are two fields: <span class="plugin-monitor-help__ui">Address file for GitHub</span> and <span class="plugin-monitor-help__ui">Public key</span>.</li>
			<li>Put the text of "Address file" in <code>address.json</code> of the <code>plugin-monitor-address</code> repository and commit it.</li>
			<li>Put the public key in the beacon of every plugin (section 5) and release them again.</li>
		</ol>
	</section>

	<section id="pm-help-move">
		<h2>4. Changing the centre</h2>
		<p>There are two different cases. First find out which is yours.</p>
		<table class="widefat plugin-monitor-help__table">
			<thead>
				<tr><th>A. The same centre moves</th><th>B. A whole new centre</th></tr>
			</thead>
			<tbody>
				<tr>
					<td>The centre moves to another domain <strong>with its database</strong>. The key stays.</td>
					<td>Plugin Monitor is installed on another site from scratch. It has a <strong>new key</strong>.</td>
				</tr>
				<tr>
					<td><strong>Easy:</strong> only the address file changes. No plugin is released again.</td>
					<td><strong>Longer:</strong> the new key in every plugin, releases, and only then the address file.</td>
				</tr>
			</tbody>
		</table>

		<p>Before you change anything, download the report: <span class="plugin-monitor-help__ui">Overview → Download report</span>. It lists every site, so you can check that all of them moved. It is no backup: neither the key nor the events are in it.</p>

		<h3>A. The centre moved to a new address (same key)</h3>
		<ol>
			<li>Move the site with its database (the secret key is in it). The new site needs HTTPS.</li>
			<li>On the new address open <span class="plugin-monitor-help__ui">Settings → Connection</span> and make sure the public key is the same as before.</li>
			<li>Click <span class="plugin-monitor-help__ui">Copy</span> next to "Address file for GitHub".</li>
			<li>On GitHub, in <code>Andrusi4ka/plugin-monitor-address</code>, replace all of <code>address.json</code> with it and commit.</li>
			<li>Done. Sites read the address file about once a day, so within a day all report to the new address.</li>
		</ol>

		<h3>B. A new centre with a new key</h3>
		<p>The order matters: <strong>the key in the plugins first, the address file after.</strong></p>
		<ol>
			<li><strong>Prepare the new centre:</strong> install Plugin Monitor on the new site with HTTPS and copy its public key.</li>
			<li><strong>Put the new key in every plugin:</strong> <code>beacon/config.php</code>, the line <code>'public_key' =&gt; '…'</code>. Leave the address file (<code>address_file</code>) as it is.</li>
			<li><strong>Release</strong> every plugin with the new key.</li>
			<li><strong>Wait for the sites to update.</strong> While the address file is the old one they report to the old centre; nothing is lost. Who has updated shows in the old centre, in the Version column.</li>
			<li><strong>Replace the address file:</strong> copy "Address file for GitHub" of the new centre into <code>address.json</code>.</li>
			<li>Within a day the sites appear in the new centre. The old centre's events do not move.</li>
		</ol>
		<div class="plugin-monitor-help__note plugin-monitor-help__note--bad">
			<p><strong>Sites that did not update the plugin</strong> have the old key. They refuse the new address file and keep reporting to the old centre. Update the plugin there beforehand, and keep the old centre on until all have moved.</p>
		</div>
	</section>

	<section id="pm-help-beacon">
		<h2>5. The beacon in a new plugin</h2>
		<ol>
			<li>Copy the <code>beacon/</code> folder of any of our plugins (Success Screens, say) as it is.</li>
			<li>In the plugin's main file, before its own code:
				<pre class="plugin-monitor-help__code">require_once __DIR__ . '/beacon/load.php';
Relevant_Beacon_Loader::plugin( 'slug', __FILE__, 'Name', 'capability', 'Andrusi4ka/repo' );</pre>
				<code>capability</code> is what a user needs to use the plugin (the Access column counts by it); <code>Andrusi4ka/repo</code> is its repository on GitHub.
			</li>
			<li>In <code>uninstall.php</code>, after its own cleanup:
				<pre class="plugin-monitor-help__code">require_once __DIR__ . '/beacon/load.php';
Relevant_Beacon_Loader::uninstall( 'slug' );</pre>
			</li>
			<li>Write in <code>readme.txt</code> and <code>README.md</code> what the plugin sends (as Success Screens does).</li>
			<li>For screenshots in the plugin's window, put them in <code>README.md</code>: <code>![Caption](docs/screenshot.png)</code>, up to six, files within the repository. The centre takes them from GitHub by the release tag <code>vX.Y.Z</code>, so releases need such tags.</li>
			<li>For the plugin's icon on its card, instead of the first letter of its name, put a square <code>docs/icon.svg</code> in the repository. The centre takes it by the same tag.</li>
		</ol>
		<p>With several of our plugins on a site only the newest copy of the beacon runs, for all of them. After a change to the beacon raise its version in <code>beacon/load.php</code>.</p>
	</section>

	<section id="pm-help-trouble">
		<h2>6. When something is wrong</h2>
		<table class="widefat striped plugin-monitor-help__table">
			<thead>
				<tr><th>What you see</th><th>What to check</th></tr>
			</thead>
			<tbody>
				<tr>
					<td>A site with the plugin does not appear</td>
					<td>Is the plugin active? Has the beacon the right public key (the one under Connection)? Does the address file on GitHub lead here? Has the centre HTTPS? Reports go from the admin and WP-Cron: open that site's admin.</td>
				</tr>
				<tr>
					<td>Connection warns of a damaged key</td>
					<td>Restore the option <code>plugin_monitor_keypair</code> from a database backup. The plugins trust no other key.</td>
				</tr>
				<tr>
					<td><span class="plugin-monitor-tag plugin-monitor-tag--bad">No contact</span> in the Contact column</td>
					<td>The site is off, the plugin was removed without a report, or WP-Cron does not run there. Open that site's admin: a report goes from there.</td>
				</tr>
				<tr>
					<td>No Screenshots tab, or an empty Changelog</td>
					<td>They come from the latest release on GitHub, or from a site with beacon 1.2.0 or later. Has the release a <code>README.md</code> with pictures and a <code>readme.txt</code> with a Changelog section? A private repository does not give them.</td>
				</tr>
				<tr>
					<td>A letter instead of the plugin's icon</td>
					<td>The release on GitHub has no <code>docs/icon.svg</code>, or the repository is private.</td>
				</tr>
				<tr>
					<td>A plugin is on GitHub but not on the Overview</td>
					<td>Is the release more than an hour old? Is the repository public? Has the latest release an <code>update.json</code>? Is the zip it names <code>slug.zip</code>, without the version? If it has the version, add a field <code>slug</code> to <code>update.json</code>.</td>
				</tr>
			</tbody>
		</table>
	</section>
</div>
