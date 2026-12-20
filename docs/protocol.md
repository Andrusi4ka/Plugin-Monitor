# Protocol 1: how a site reports to the centre

## Finding the centre

The beacon reads a public JSON file on GitHub (Plugin Monitor → Settings → Connection makes its text):

```json
{ "protocol": 1, "address": "https://…/wp-json/plugin-monitor/v1/", "issued": 1797596821, "signature": "base64" }
```

`signature` is Ed25519 over these lines joined with `\n` (no newline at the end):
`plugin-monitor`, `address`, `1`, the address, `issued`.
The beacon checks it with the public key built into the plugin, and refuses an address that is not HTTPS or whose `issued` is older than the one it has.

## Signal

`POST {address}signal`, header `X-Plugin-Monitor-Token`: 64 lowercase hex digits the site made for itself (`random_bytes( 32 )`). The centre keeps only its SHA-256.

```json
{
  "protocol": 1,
  "site_id": "UUID the site made for itself",
  "sent_at": 1797596821000,
  "previous_url": "only after a new id, see 409",
  "site": { "url": "https://klient.no", "wp_version": "7.2", "php_version": "8.3.1", "environment": "production" },
  "plugins": [
    { "slug": "success-screens", "name": "Success Screens", "version": "1.3.0", "status": "active", "access": { "administrator": 2, "editor": 3 }, "available": "1.4.0", "description": "Ready-made success screens for WPForms.", "author": "Relevant AS",
      "repository": "Andrusi4ka/success-screens", "requires": "6.5", "requires_php": "7.4", "tested": "7.2",
      "changelog": [ { "version": "1.3.0", "notes": [ "Faster." ] } ],
      "screenshots": [ { "path": "docs/screenshot.png", "caption": "The editor" } ] }
  ],
  "events": [
    { "id": "UUID", "type": "updated", "plugin": "success-screens", "from": "1.2.0", "to": "1.3.0", "role": "administrator", "source": "user", "at": 1797596800 }
  ]
}
```

- `sent_at` is in milliseconds, `at` in seconds. The state is always made anew when sending, also when trying again.
- Plugin `status`: `active`, `inactive`, `deleted`. `access`: users per role who really have the plugin's capability, never names. `available` (beacon 1.2.0 on): the newer version WordPress on the site offers to update to, `""` when none; the centre keeps it only when it is above `version`. `description`, `author` (beacon 1.2.0 on): from the plugin's main file, as on Plugins. `repository`: `owner/name` on GitHub. `requires`, `requires_php`, `tested`, `changelog`: from its `readme.txt`, the changelog with the latest 3 versions of at most 8 notes each. `screenshots`: the pictures of its `README.md`, at most 6, a path within the plugin and the picture's alt text; the centre takes only image files (png, jpg, gif, webp) and shows them from `https://raw.githubusercontent.com/{repository}/v{version}/{path}`, so only for a public repository. The plugin's icon is not sent: the centre looks for `docs/icon.svg` in the same place. The centre keeps all these of the site with the newest version, or of the latest release on GitHub when that is newer.
- Event `type`: `installed`, `activated`, `deactivated`, `updated`, `deleted`; `source`: `user`, `auto`, `center`, `unknown`. `role`: that of the user, with the source `user`. Never a name: `user`, which beacon 1.0.0 sends, is dropped.
- An event keeps its `id` until the centre has answered 200; the same `id` is stored once.
- At most 30 plugins, 100 events, 64 KB.

The centre adds by itself `found` (a plugin first seen on a site without an `installed`), `wp_changed`, `php_changed`, and any change of version or status that came without an event. Before 0.4.0 it also added `site_added` for a site's first signal; those are no longer shown.

## Answers

| Status | Meaning for the beacon |
|---|---|
| 200 | Stored. With `"ignored": true` nothing was kept; go on as usual. |
| 400, 413 | The signal is wrong; sending the same again does not help. |
| 403 | No HTTPS, or the token does not belong to this `site_id`. |
| 409 | The `site_id` belongs to another address (a copy or a move): make a new id and token, send the old address as `previous_url`. |
| 429, 5xx | Try again later. |

## What the centre asks of a site

Since Plugin Monitor 0.4.0 the centre asks nothing of a site: it only shows what the sites report (and, since 0.6.3, what it reads on GitHub: our plugins and their latest releases). The beacons still know this request (centres up to 0.3.0 sent it), so it is described here.

`POST {site}/?rest_route=/relevant-beacon/v1/ask`

```json
{ "site_id": "the site's own id", "plugin": "success-screens", "by": "", "time": 1797596821000, "purpose": "update", "signature": "base64" }
```

- `purpose`: `report` (send a signal now; `plugin` is empty) or `update` (install the plugin's latest release). There is nothing else.
- `signature` is Ed25519 over these lines joined with `\n`: `plugin-monitor`, the purpose, `1`, `site_id`, `plugin`, `by`, `time`. `by` is always empty (it once was a user name).
- `time` in milliseconds: at most 10 minutes off, and later than that of the last request taken. So each request works once, and on one site only.
- The request never says where to take a plugin from. The repository is written in the plugin itself; the file is `https://github.com/{repository}/releases/latest/download/{slug}.zip`.

The site answers `{ "ok": true }` once its signal has arrived at the centre, else an error `relevant_beacon_…`:

| Code | Meaning |
|---|---|
| `refused` (403) | Reports are off, or the request is not a valid one for this site. |
| `unknown_plugin` | Not running there, or without a repository. |
| `working_copy`, `not_allowed`, `filesystem` | The plugin's files may not or cannot be changed there. |
| `busy` | Another update is running. |
| `download`, `package`, `up_to_date`, `incompatible` | The release is missing, is not this plugin, is not newer, or needs a newer PHP or WordPress. Nothing was touched. |
| `failed` | WordPress reported an error. |
| `restored` | The site gave a server error with the new version; the former one was put back. |
| `broken` | As above, but it could not be put back. |
