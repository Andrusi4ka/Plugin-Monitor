=== Plugin Monitor ===
Contributors: relevantas
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.9.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shows on which sites your own plugins are installed, their versions, and who updated what and when.

== Description ==

Your plugins carry a small beacon. A site with one of them appears here by
itself and reports once a day, and whenever one of the plugins is installed,
activated, updated, deactivated or deleted.

* Overview: your plugins as cards, with a search: each with its latest version, on how many sites it is and on how many it needs an update.
* A plugin's sites: the version each runs and since when, and which need an update.
* Events: what happened, when, and the role of whoever did it.

It only shows: nothing on the sites can be started or changed from here.

== Changelog ==

= 0.9.1 =
* Alerts show the plugin's icon (its letter when it has none), as on the Overview.
* Under the alerts, "And N more" and "Close all" no longer sit on a white panel.

= 0.9.0 =
* Alerts: on the plugin's admin pages, cards in the bottom right corner tell what sites installed, updated or deleted. Each card closes with ×, or all at once; a closed one does not come again. Each user has their own; the first time they show the last 7 days. Only for those who see the centre, not on the page without logging in.
* Settings → Alerts turns them off (or on again) for everyone.

= 0.8.0 =
* A page without logging in: the Overview and the plugins' sites at an address of the centre's site (say /monitor/), behind a password, for those without an account there. Turn it on under Settings → Page without logging in. Only to look at: no events, no report, no search of a plugin's sites, and a site's address is text, not a link. Search engines do not see it. A visit lasts 12 hours; after five wrong passwords one waits 15 minutes; a new password logs everyone out. Users who see the centre in the admin need no password there.
* Settings come in tabs: Language, Access, History, Page without logging in, Connection and Help. Each tab saves only its own settings.
* The Overview shows 20 plugins a page, with page numbers above and below the cards. The search stays from page to page.

= 0.7.0 =
* Your plugins come from GitHub by themselves, before any site has them: once an hour the centre looks through the account's public repositories, and one whose latest release has an update.json is a plugin. Its card says "On 0 sites" until a site reports it.
* The description, requirements, changelog, screenshots and icon of a plugin follow its latest release on GitHub, also when no site runs that release yet.
* Help: where the plugins come from, and what to check when one is on GitHub but not on the Overview.

= 0.6.3 =
* The latest version of a plugin also comes from GitHub: once an hour the centre reads a small public file (update.json) of its latest release. A release is known here within about an hour, before any site reports it, also for a plugin that is on no site. Without an answer from GitHub the sites' reports count, as before.
* A plugin's details: "Download from GitHub" gives the zip of its latest release at once, and "Repository on GitHub" opens the repository. They replace "Releases on GitHub".
* Plugins: the icon of a plugin that is on no site now has its usual colours instead of being grey. The card still says "On 0 sites".

= 0.6.2 =
* Updates of Plugin Monitor itself: it reads one small file of the latest release instead of asking GitHub's API, which allows few requests from one server. No more "Could not determine if updates are available" (HTTP status code: 403) where many sites or plugins share a server. This update itself may still meet it once: try again an hour later.

= 0.6.1 =
* A plugin that gets a new name in a release has it here too, once a site runs that release. Its sites and events stay with it.

= 0.6.0 =
* Download report on the Overview: an Excel file that lists every site with your plugins on it, their versions and whether they are active. For a check when the centre moves or changes.

= 0.5.0 =
* A plugin's own icon on its card and in its details, when its repository has docs/icon.svg. The browser loads it from GitHub, from the release tagged v + the version. Without one the first letter of its name stays.

= 0.4.0 =
* The centre only shows what the sites report. Gone: Ask now, Update, Ignore this site and the GitHub repository of each plugin. The centre now asks no site and not GitHub.
* Sites ignored before stay ignored.
* The Overview shows your plugins as cards, like the ones WordPress shows when you add a plugin, with a search. Each card leads to the plugin's sites: the version each runs, since when, and "Needs an update". The pages Sites and Plugins are gone.
* The latest version of a plugin is the highest one a site runs or is offered by WordPress there. Beacon 1.2.0 reports the latter, and also what the plugin says of itself: the cards show its description and author, and its name opens its details in tabs (Description, Screenshots, Changelog): what it needs, the screenshots of its README, its latest changes and its releases on GitHub. The browser loads the screenshots from GitHub, from the release tagged v + the version.
* A plugin's sites as a table: version, installed, updated (dates), whether it is up to date, active, not active or deleted (since when), the last contact, who may use it per role. Sorting by the columns, a search by address, 50 a page. A site's name leads to its events.
* Events look the same, in plain text: sorting, the search and the page numbers in one row. A site is found by its address in the search; the filter with one site is gone.
* No more "New site" events: a site's first report told nothing the tables do not. "First report" is now "Found on the site".
* Settings has a Help tab: how the centre works, its pages, how to set it up or move it, and how to add the beacon to a plugin. In English or Ukrainian, as the user chose.

= 0.3.0 =
* No user names any more: events show only the role of whoever made the change. The names stored so far are erased, and names that older plugins still send are not taken in.

= 0.2.0 =
* Ukrainian. Every user chooses the plugin's language under Settings: English, Ukrainian, or the same as WordPress.

= 0.1.0 =
* First version.
