# Plugin Monitor

Shows on which sites your own WordPress plugins are installed, which versions they run, and who updated what and when. The sites report by themselves.

## What it does

- **Overview**: your plugins as cards, with a search. A card shows the plugin's latest version, on how many sites it is and on how many of them it needs an update.
- **A plugin's sites**: every site it is on, the version it runs there and since when; marked when it needs an update, is not active, when the site is out of contact, or others than administrators may use it. Those that need an update come first.
- **Report**: every site with your plugins on it, their versions and whether they are active, as an Excel file to download. Useful before the centre moves or changes.
- **Events**: what was installed, activated, updated, deactivated or deleted, when, and by which role.
- **Page without logging in**: the overview and the plugins' sites at an address of the site, behind a password, for those without an account there. Only to look at: no events, no report, no search of a plugin's sites, a site's address as text; search engines do not see it.

It only shows. Nothing on the sites can be started or changed from here, and the centre asks no site: it waits for the sites to report. From GitHub it only reads which plugins there are and what their latest releases say of them.

The latest version is the highest one of the plugin's latest release on GitHub, of those the sites run and of those WordPress on a site offers to update to (sites with beacon 1.2.0 or later tell that). Once an hour the centre reads the release's `update.json`, a plain public file, not GitHub's API; nothing about the centre or the sites goes with the request.

The plugins themselves come from GitHub too, before any site has them: once an hour the centre asks GitHub's API, in one request, for the account's public repositories. One whose latest release has an `update.json` is a plugin. Its slug is the field `slug` of that file, else the name of the zip in `download_url` (so `wp-steps.zip`, without the version). What a new release says of its plugin (description, requirements, changelog, screenshots) is read from the repository at the tag `vX.Y.Z`.

Only repositories of the centre's own GitHub account count: anyone can send a signal, so a repository named in one is not trusted by itself.

## How it works

Your plugins carry a small beacon. A site with one of them appears here by itself, marked **New**. It reports once a day and whenever something happens to one of the plugins.

The beacon finds the centre through a small signed file on GitHub and trusts only the centre's own key. [docs/protocol.md](docs/protocol.md) describes it in full.

## Setting it up

1. Install and activate the plugin on a site with HTTPS.
2. Open **Plugin Monitor → Settings → Connection**.
3. Put the text under **Address file for GitHub** in the address file your beacons read.
4. Put the **Public key** into the beacons of your plugins and release them.

Keep a backup of the site's database: the secret key is only there, and the beacons trust no other.

## Settings

Under **Plugin Monitor → Settings**, choose which roles may see the plugins, their sites and the history, how long events are kept, and whether the alerts about new events show (under **Alerts**). Under **Page without logging in**, give an address and a password to show the centre to those without an account: a visit lasts 12 hours, five wrong passwords wait 15 minutes, a new password logs everyone out. Every user also chooses the plugin's language there: English, Ukrainian, or the same as WordPress. Only administrators change settings.

## What is stored

Addresses of the sites, versions, the number of users per role with access, and the role behind each event. Never user names.

## Requirements

- WordPress 6.5 or later, PHP 7.4 or later

## Installation

Download `plugin-monitor.zip` from the latest release, then go to **Plugins → Add New → Upload Plugin**. Updates then come from this repository's releases.

Uninstalling the plugin removes its tables, settings and key from the database. Files in the media library are not touched.

## Credits

Updates: [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker), MIT.

## Author

[Relevant AS](https://relevant.no/)

## License

GPLv2 or later.
