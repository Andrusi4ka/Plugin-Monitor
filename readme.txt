=== Plugin Monitor ===
Contributors: relevantas
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shows on which sites your own plugins are installed, their versions, and who updated what and when.

== Description ==

Your plugins carry a small beacon. A site with one of them appears here by
itself and reports once a day, and whenever one of the plugins is installed,
activated, updated, deactivated or deleted.

* Overview: what needs an update, which sites are out of contact.
* Sites: versions, plugins, and whether others than administrators may use them.
* Plugins: the latest release on GitHub and where older ones are in use.
* Events: what happened, when, and the role of whoever did it.

== Changelog ==

= 0.3.0 =
* No user names any more: events show only the role of whoever made the change. The names stored so far are erased, and names that older plugins still send are not taken in.

= 0.2.0 =
* Ukrainian. Every user chooses the plugin's language under Settings: English, Ukrainian, or the same as WordPress.

= 0.1.0 =
* First version.
