<?php
/**
 * Ukrainian. English text => translation; for a number, the two English forms
 * and the three Ukrainian ones (1, 2, 5), "\0" between them.
 * tests/test-language.php checks that nothing is missing.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'domain'       => 'plugin-monitor',
	'language'     => 'uk',
	'plural-forms' => 'nplurals=3; plural=(n%10==1 && n%100!=11 ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2);',
	'messages'     => array(
		'Plugin Monitor' => 'Plugin Monitor',
		'Shows on which sites your own plugins are installed, their versions, and who updated what and when. The sites report by themselves.' => 'Показує, на яких сайтах встановлені ваші плагіни, їхні версії, а також хто, що й коли оновив. Сайти звітують самі.',

		// Pages.
		'Overview' => 'Огляд',
		'Sites' => 'Сайти',
		'Plugins' => 'Плагіни',
		'Events' => 'Події',
		'Settings' => 'Налаштування',
		'Plugin Monitor settings' => 'Налаштування Plugin Monitor',

		// Lists.
		'All sites' => 'Усі сайти',
		'All plugins' => 'Усі плагіни',
		'All events' => 'Усі події',
		'All events of this site' => 'Усі події цього сайту',
		'Filter' => 'Фільтрувати',
		'Search addresses' => 'Шукати за адресою',
		'Search sites and users' => 'Шукати сайти й користувачів',
		'When' => 'Коли',
		'Site' => 'Сайт',
		'Plugin' => 'Плагін',
		'What' => 'Що сталося',
		'User' => 'Користувач',
		'WordPress / PHP' => 'WordPress / PHP',
		'WordPress' => 'WordPress',
		'PHP' => 'PHP',
		'Added' => 'Додано',
		'Last contact' => 'Останній зв’язок',
		'Version' => 'Версія',
		'Version changed' => 'Версію змінено',
		'Users with access' => 'Користувачі з доступом',
		'Latest events' => 'Останні події',
		'None.' => 'Немає.',
		'Nothing has happened yet.' => 'Поки що нічого не сталося.',
		'No sites here. A site appears by itself once a plugin that reports to this centre is active on it.' => 'Тут немає сайтів. Сайт з’являється сам, щойно на ньому активний плагін, який звітує цьому центру.',
		'No plugins yet. One appears here once a site reports it.' => 'Плагінів ще немає. Плагін з’явиться тут, коли про нього повідомить сайт.',
		"%s item\0%s items" => "%s запис\0%s записи\0%s записів",
		"%s site\0%s sites" => "%s сайт\0%s сайти\0%s сайтів",
		'%1$s of %2$s' => '%1$s з %2$s',

		// States.
		'Needs an update' => 'Потрібне оновлення',
		'No contact' => 'Немає зв’язку',
		'Not only administrators' => 'Не лише адміністратори',
		'New' => 'Новий',
		'Ignored' => 'Ігнорується',
		'Not active' => 'Не активний',
		'%s available' => 'доступна %s',
		'from %s' => 'з %s',

		// Events.
		'Updated' => 'Оновлено',
		'Installed' => 'Встановлено',
		'Activated' => 'Активовано',
		'Deactivated' => 'Деактивовано',
		'Deleted' => 'Видалено',
		'Update failed' => 'Не вдалося оновити',
		'First report' => 'Перший звіт',
		'New site' => 'Новий сайт',
		'WordPress version' => 'Версія WordPress',
		'PHP version' => 'Версія PHP',
		'formerly %s' => 'раніше %s',
		'automatically' => 'автоматично',
		'unknown' => 'невідомо',
		'%s (from here)' => '%s (звідси)',

		// Roles.
		'Administrator' => 'Адміністратор',
		'Editor' => 'Редактор',
		'Author' => 'Автор',
		'Contributor' => 'Дописувач',
		'Subscriber' => 'Підписник',
		'Customer' => 'Клієнт',
		'Shop manager' => 'Менеджер магазину',

		// Times.
		'Y-m-d H:i' => 'd.m.Y H:i',
		"%s year ago\0%s years ago" => "%s рік тому\0%s роки тому\0%s років тому",
		"%s month ago\0%s months ago" => "%s місяць тому\0%s місяці тому\0%s місяців тому",
		"%s week ago\0%s weeks ago" => "%s тиждень тому\0%s тижні тому\0%s тижнів тому",
		"%s day ago\0%s days ago" => "%s день тому\0%s дні тому\0%s днів тому",
		"%s hour ago\0%s hours ago" => "%s годину тому\0%s години тому\0%s годин тому",
		"%s minute ago\0%s minutes ago" => "%s хвилину тому\0%s хвилини тому\0%s хвилин тому",
		"%s second ago\0%s seconds ago" => "%s секунду тому\0%s секунди тому\0%s секунд тому",

		// One site.
		'Open the site' => 'Відкрити сайт',
		'Ask now' => 'Запитати зараз',
		'Asking…' => 'Запитую…',
		'Has the site report at once. It also does so by itself once a day.' => 'Сайт надішле звіт одразу. Раз на день він робить це й сам.',
		'Update' => 'Оновити',
		'Updating…' => 'Оновлюю…',
		'Update %1$s to %2$s on %3$s? It takes up to a minute.' => 'Оновити %1$s до %2$s на %3$s? Це триватиме до хвилини.',
		'Ignore this site' => 'Ігнорувати цей сайт',
		'Ignore this site? Its history and plugins are erased here. Nothing changes on the site itself.' => 'Ігнорувати цей сайт? Його історію та плагіни буде стерто тут. На самому сайті нічого не зміниться.',
		'Not one of yours, or no longer? Ignored, it leaves the lists, its data is erased here and its reports are dropped. Nothing changes on the site itself.' => 'Це не ваш сайт або вже не ваш? Якщо його ігнорувати, він зникне зі списків, його дані тут буде стерто, а звіти відкидатимуться. На самому сайті нічого не зміниться.',
		'This site is ignored: whatever it reports is dropped.' => 'Цей сайт ігнорується: усі його звіти відкидаються.',
		'Follow again' => 'Стежити знову',

		// Plugins.
		'Latest version: not known.' => 'Остання версія: невідома.',
		'Latest version: %s' => 'Остання версія: %s',
		'Show its sites' => 'Показати сайти з ним',
		'GitHub repository' => 'Репозиторій GitHub',
		'Save' => 'Зберегти',
		'Check GitHub now' => 'Перевірити GitHub зараз',
		'Checked once a day by itself.' => 'Раз на день перевіряється автоматично.',

		// Settings.
		'Save changes' => 'Зберегти зміни',
		'Language' => 'Мова',
		'Same as WordPress' => 'Як у WordPress',
		'For Plugin Monitor only, and only for you: every user chooses their own.' => 'Лише для Plugin Monitor і лише для вас: кожен користувач вибирає свою.',
		'Access' => 'Доступ',
		'Roles that may see the sites, plugins and history. Administrators always have access, and only they open this page.' => 'Ролі, які бачать сайти, плагіни та історію. Адміністратори мають доступ завжди, і лише вони відкривають цю сторінку.',
		'always' => 'завжди',
		'History' => 'Історія',
		'Keep events for' => 'Зберігати події',
		'months' => 'міс.',
		'Events hold the user names of those who updated a plugin. Older ones are deleted once a day.' => 'У подіях є імена користувачів, які оновлювали плагін. Старіші події видаляються раз на день.',
		'Connection' => 'Зв’язок',
		'Address file for GitHub' => 'Файл адреси для GitHub',
		'Tells your plugins where to report. Put this text in the address file again whenever this site moves to another address.' => 'Вказує вашим плагінам, куди звітувати. Якщо цей сайт переїде на іншу адресу, знову вставте цей текст у файл адреси.',
		'Public key' => 'Публічний ключ',
		'Goes into your plugins: with it they recognise this centre. The secret key that belongs to it stays in this site\'s database, so keep a backup of the database. Deleting this plugin deletes the key.' => 'Вписується у ваші плагіни: за ним вони впізнають цей центр. Секретний ключ до нього лежить у базі даних цього сайту, тому тримайте резервну копію бази. Разом із цим плагіном видаляється і ключ.',
		'Copy' => 'Копіювати',
		'Copied' => 'Скопійовано',
		'This site has no HTTPS address. Sites will not report here until it has one.' => 'Цей сайт не має адреси HTTPS. Поки її немає, сайти сюди не звітуватимуть.',
		'The stored key pair is damaged. Restore the option "plugin_monitor_keypair" from a database backup: the plugins on your sites trust only that key.' => 'Збережену пару ключів пошкоджено. Відновіть опцію «plugin_monitor_keypair» з резервної копії бази: плагіни на ваших сайтах довіряють лише цьому ключу.',

		// After a button.
		'Saved.' => 'Збережено.',
		'You are not allowed to do this.' => 'Вам не дозволено це робити.',
		'There is no such site.' => 'Такого сайту немає.',
		'The site is ignored and its data erased. You find it under the filter "Ignored".' => 'Сайт ігнорується, його дані стерто. Знайти його можна за фільтром «Ігнорується».',
		'The site is followed again. Its data comes with its next report, within a day.' => 'За сайтом знову стежимо. Його дані з’являться з наступним звітом, протягом дня.',
		'The latest versions are up to date.' => 'Дані про останні версії оновлено.',
		'The site has reported.' => 'Сайт надіслав звіт.',
		'Updated. The site runs and reports the new version.' => 'Оновлено. Сайт працює і повідомляє нову версію.',
		'GitHub gave no release for at least one repository. Is it public, and does it have a release?' => 'GitHub не повернув реліз щонайменше для одного репозиторію. Чи він публічний і чи є в ньому реліз?',
		'That is no GitHub repository. Write it as owner/name.' => 'Це не репозиторій GitHub. Запишіть його як owner/name.',
		'The site said the update is done, but did not confirm the new version. Open the site and have a look.' => 'Сайт повідомив, що оновлення завершено, але не підтвердив нову версію. Відкрийте сайт і перевірте.',

		// Why a site did not do it.
		'No answer from the site. It may be down, behind a password, or block such requests. If you started an update, ask the site again in a minute.' => 'Сайт не відповів. Можливо, він не працює, закритий паролем або блокує такі запити. Якщо ви запустили оновлення, запитайте сайт ще раз за хвилину.',
		'The site answers, but none of your plugins does: deactivated, deleted or too old.' => 'Сайт відповідає, але жоден з ваших плагінів – ні: вони деактивовані, видалені або застарі.',
		'The site answered, but its report did not arrive here.' => 'Сайт відповів, але його звіт сюди не надійшов.',
		'The site refused: reports are switched off there, its clock is wrong, or it does not know this centre\'s key.' => 'Сайт відмовив: звіти там вимкнено, годинник збитий або він не знає ключа цього центру.',
		'This plugin cannot be updated from here.' => 'Цей плагін не можна оновити звідси.',
		'Not updated: the plugin there is a git working copy.' => 'Не оновлено: плагін там є робочою копією git.',
		'Not updated: the site does not allow changing its files (DISALLOW_FILE_MODS).' => 'Не оновлено: сайт не дозволяє змінювати свої файли (DISALLOW_FILE_MODS).',
		'Not updated: WordPress cannot write its own files there. Update it on the site.' => 'Не оновлено: WordPress не може там записувати свої файли. Оновіть плагін на самому сайті.',
		'Another update is running there. Try again in a few minutes.' => 'Там уже триває інше оновлення. Спробуйте за кілька хвилин.',
		'Not updated: the release on GitHub does not hold this plugin.' => 'Не оновлено: у релізі на GitHub немає цього плагіну.',
		'There is nothing newer to install.' => 'Новішої версії немає.',
		'Not updated: the new version needs a newer PHP or WordPress than the site has.' => 'Не оновлено: нова версія потребує новішого PHP або WordPress, ніж є на сайті.',
		'Not updated: the site could not download the release from GitHub.' => 'Не оновлено: сайт не зміг завантажити реліз з GitHub.',
		'Not updated: WordPress on the site reported an error. The former version is still there.' => 'Не оновлено: WordPress на сайті повідомив про помилку. Попередня версія лишилась на місці.',
		'The site broke with the new version, so the former one was put back. The site runs.' => 'З новою версією сайт зламався, тому попередню повернуто. Сайт працює.',
		'The site broke with the new version, and the former one could not be put back. Look at it now.' => 'З новою версією сайт зламався, а попередню повернути не вдалося. Перевірте його зараз.',

		// What's new.
		'What\'s new in Plugin Monitor %s' => 'Що нового в Plugin Monitor %s',
		'Plugin Monitor has been updated to %s.' => 'Plugin Monitor оновлено до %s.',
		'See what\'s new' => 'Переглянути, що нового',
		'Close' => 'Закрити',
		'Got it' => 'Зрозуміло',
	),
);
