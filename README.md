# Plugin Monitor

Shows on which sites your own WordPress plugins are installed, which versions they run, and who updated what and when. The sites report by themselves.

![The Sites page: each site with its plugins, versions and last contact](docs/screenshot.png)

## What it does

- **Overview**: what needs an update and which sites are out of contact.
- **Sites**: every site with one of your plugins, its versions of WordPress, PHP and the plugins, and whether others than administrators may use them.
- **Plugins**: the latest release on GitHub, and how many sites use each version.
- **Events**: what was installed, activated, updated, deactivated or deleted, when, and by which role.
- **Ask now and Update**: a site can be asked to report at once, or to update a plugin. If the site fails after an update, the former version is put back. Plugins cannot be deactivated or deleted from here.

## How it works

Your plugins carry a small beacon. A site with one of them appears here by itself, marked **New**. It reports once a day and whenever something happens to one of the plugins.

The beacon finds the centre through a small signed file on GitHub and trusts only the centre's own key. [docs/protocol.md](docs/protocol.md) describes it in full.

## Setting it up

1. Install and activate the plugin on a site with HTTPS.
2. Open **Plugin Monitor → Settings → Connection**.
3. Put the text under **Address file for GitHub** in the address file your beacons read.
4. Put the **Public key** into the beacons of your plugins and release them.
5. When a plugin has appeared under **Plugin Monitor → Plugins**, set its GitHub repository there.

Keep a backup of the site's database: the secret key is only there, and the beacons trust no other.

## Settings

Under **Plugin Monitor → Settings**, choose which roles may see the sites, plugins and history, and how long events are kept. Every user also chooses the plugin's language there: English, Ukrainian, or the same as WordPress. Only administrators change settings, ignore sites or start updates.

## What is stored

Addresses of the sites, versions, the number of users per role with access, and the role behind each event. Never user names.

## Requirements

- WordPress 6.5 or later, PHP 7.4 or later
- Public GitHub repositories for the plugins

## Installation

Download `plugin-monitor.zip` from the latest release, then go to **Plugins → Add New → Upload Plugin**. Updates then come from this repository's releases.

Uninstalling the plugin removes its tables, settings and key from the database. Files in the media library are not touched.

## Credits

Updates: [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker), MIT.

## Author

[Relevant AS](https://relevant.no/)

## License

GPLv2 or later.
