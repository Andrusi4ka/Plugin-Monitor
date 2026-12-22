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
		'Download report' => 'Завантажити звіт',
		'Events' => 'Події',
		'Settings' => 'Налаштування',
		'Help' => 'Довідка',
		'Plugin Monitor settings' => 'Налаштування Plugin Monitor',

		// Lists.
		'All plugins' => 'Усі плагіни',
		'All events' => 'Усі події',
		'Filter' => 'Фільтрувати',
		'Search sites' => 'Шукати сайти',
		'Search plugins' => 'Шукати плагіни',
		'Nothing found.' => 'Нічого не знайдено.',
		'When' => 'Коли',
		'Site' => 'Сайт',
		'Plugin' => 'Плагін',
		'What' => 'Що сталося',
		'Who' => 'Хто',
		'Added' => 'Додано',
		'Version' => 'Версія',
		'Freshness' => 'Актуальність',
		'Activity' => 'Активність',
		'Contact' => 'Зв’язок',
		'Up to date' => 'Остання версія',
		'Nothing has happened yet.' => 'Поки що нічого не сталося.',
		'No plugins yet. They come from GitHub within about an hour, and from the reports of the sites.' => 'Плагінів ще немає. Вони з’являться з GitHub приблизно за годину, а також зі звітів сайтів.',
		'No site has it now.' => 'Зараз його немає на жодному сайті.',
		"%s item\0%s items" => "%s запис\0%s записи\0%s записів",
		"On %s site\0On %s sites" => "На %s сайті\0На %s сайтах\0На %s сайтах",
		'%1$s of %2$s' => '%1$s з %2$s',

		// States.
		'Needs an update' => 'Потребує оновлення',
		'No contact since %s' => 'Без зв’язку з %s',
		'Not active' => 'Не активний',
		'Not active since %s' => 'Не активний з %s',
		'Active' => 'Активний',
		'Deleted on %s' => 'Видалений %s',

		// Events.
		'Updated' => 'Оновлено',
		'Installed' => 'Встановлено',
		'Activated' => 'Активовано',
		'Deactivated' => 'Деактивовано',
		'Deleted' => 'Видалено',
		'Update failed' => 'Не вдалося оновити',
		'Found on the site' => 'Знайдено на сайті',
		'WordPress version' => 'Версія WordPress',
		'PHP version' => 'Версія PHP',
		'automatically' => 'автоматично',
		'unknown' => 'невідомо',
		'from here' => 'з центру',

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
		'Y-m-d' => 'd.m.Y',
		'Updated' => 'Оновлено',
		"%s year ago\0%s years ago" => "%s рік тому\0%s роки тому\0%s років тому",
		"%s month ago\0%s months ago" => "%s місяць тому\0%s місяці тому\0%s місяців тому",
		"%s week ago\0%s weeks ago" => "%s тиждень тому\0%s тижні тому\0%s тижнів тому",
		"%s day ago\0%s days ago" => "%s день тому\0%s дні тому\0%s днів тому",
		"%s hour ago\0%s hours ago" => "%s годину тому\0%s години тому\0%s годин тому",
		"%s minute ago\0%s minutes ago" => "%s хвилину тому\0%s хвилини тому\0%s хвилин тому",
		"%s second ago\0%s seconds ago" => "%s секунду тому\0%s секунди тому\0%s секунд тому",

		// Plugins.
		'Latest version' => 'Актуальна версія',
		'By %s' => 'Автор: %s',
		'Requires WordPress' => 'Потрібен WordPress',
		'Requires PHP' => 'Потрібен PHP',
		'Tested up to' => 'Перевірено до',
		'Changelog' => 'Історія змін',
		'Screenshots' => 'Скріншоти',
		'Description' => 'Опис',
		'Not known: neither its latest release nor a site has told it.' => 'Невідома: її не повідомили ні останній реліз, ні жоден сайт.',
		'Repository on GitHub' => 'Репозиторій на GitHub',
		'Download from GitHub' => 'Завантажити з GitHub',
		'Show its sites' => 'Показати сайти з ним',
		"%s site needs an update\0%s sites need an update" => "%s сайт потребує оновлення\0%s сайти потребують оновлення\0%s сайтів потребують оновлення",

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
		'Older events are deleted once a day.' => 'Старіші події видаляються раз на день.',
		'Alerts' => 'Сповіщення',
		'Show alerts' => 'Показувати сповіщення',
		'On the plugin\'s pages, cards in the corner tell what sites installed, updated or deleted since the last visit. Off, they show to no one.' => 'На сторінках плагіна картки в кутку показують, що сайти встановили, оновили або видалили після останнього візиту. Вимкнені, вони не показуються нікому.',
		'Connection' => 'Зв’язок',
		'Address file for GitHub' => 'Файл адреси для GitHub',
		'Tells your plugins where to report. Put this text in the address file again whenever this site moves to another address.' => 'Вказує вашим плагінам, куди звітувати. Якщо цей сайт переїде на іншу адресу, знову вставте цей текст у файл адреси.',
		'Public key' => 'Публічний ключ',
		'Goes into your plugins: with it they recognise this centre. The secret key that belongs to it stays in this site\'s database, so keep a backup of the database. Deleting this plugin deletes the key.' => 'Вписується у ваші плагіни: за ним вони впізнають цей центр. Секретний ключ до нього лежить у базі даних цього сайту, тому тримайте резервну копію бази. Разом із цим плагіном видаляється і ключ.',
		'Copy' => 'Копіювати',
		'Copied' => 'Скопійовано',
		'This site has no HTTPS address. Sites will not report here until it has one.' => 'Цей сайт не має адреси HTTPS. Поки її немає, сайти сюди не звітуватимуть.',
		'The stored key pair is damaged. Restore the option "plugin_monitor_keypair" from a database backup: the plugins on your sites trust only that key.' => 'Збережену пару ключів пошкоджено. Відновіть опцію «plugin_monitor_keypair» з резервної копії бази: плагіни на ваших сайтах довіряють лише цьому ключу.',

		// Messages.
		'Saved.' => 'Збережено.',
		'There is no such plugin.' => 'Такого плагіна немає.',

		// What's new.
		'What\'s new in Plugin Monitor %s' => 'Що нового в Plugin Monitor %s',
		'Plugin Monitor has been updated to %s.' => 'Plugin Monitor оновлено до %s.',
		'See what\'s new' => 'Переглянути, що нового',
		'Close' => 'Закрити',
		'Got it' => 'Зрозуміло',

		// Alerts.
		'New events' => 'Нові події',
		'Close all' => 'Закрити всі',
		"And %d more\0And %d more" => "І ще %d\0І ще %d\0І ще %d",

		// The page without logging in.
		'Page without logging in' => 'Сторінка без входу',
		'The overview and the plugins\' sites on a page of this site, for those without an account here: only to look at, behind a password. Search engines do not see it.' => 'Огляд і сайти плагінів на сторінці цього сайту для тих, хто не має тут облікового запису: лише для перегляду, під паролем. Пошукові системи її не бачать.',
		'Address' => 'Адреса',
		'Not one that other pages of the site have: this page takes its place.' => 'Не таку, як у інших сторінок сайту: ця сторінка займе її місце.',
		'Password' => 'Пароль',
		'New password' => 'Новий пароль',
		'A password is set. Leave it empty to keep it. A new one (at least %d characters) logs out everyone who gave the old one.' => 'Пароль задано. Залиште поле порожнім, щоб його зберегти. Новий пароль (щонайменше %d символів) виведе всіх, хто ввів старий.',
		'At least %d characters.' => 'Щонайменше %d символів.',
		'Turn the page off and forget the password' => 'Вимкнути сторінку й забути пароль',
		'The page is on:' => 'Сторінка увімкнена:',
		'The page is off: it needs an address and a password.' => 'Сторінка вимкнена: потрібні адреса й пароль.',
		'This site is not on HTTPS: the password would go over the network as plain text.' => 'Цей сайт без HTTPS: пароль ішов би мережею відкритим текстом.',
		'The password needs at least %d characters. It was not changed.' => 'Пароль має містити щонайменше %d символів. Його не змінено.',
		'Open' => 'Відкрити',
		'Wrong password.' => 'Неправильний пароль.',
		'The page was open too long. Try again.' => 'Сторінка була відкрита задовго. Спробуйте ще раз.',
		'Too many tries. Try again in 15 minutes.' => 'Забагато спроб. Спробуйте за 15 хвилин.',
	),
);
