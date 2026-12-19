<?php
/**
 * Довідка українською. Тут немає нічого секретного: усе це видно й у коді.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="plugin-monitor-help">
	<nav class="plugin-monitor-help__contents" aria-label="Зміст">
		<ol>
			<li><a href="#pm-help-what">Що це таке</a></li>
			<li><a href="#pm-help-pages">Сторінки центру</a></li>
			<li><a href="#pm-help-start">Перше налаштування</a></li>
			<li><a href="#pm-help-move">Як змінити центр</a></li>
			<li><a href="#pm-help-beacon">Маяк у новому плагіні</a></li>
			<li><a href="#pm-help-trouble">Якщо щось не так</a></li>
		</ol>
	</nav>

	<section id="pm-help-what">
		<h2>1. Що це таке</h2>
		<p>Plugin Monitor показує, на яких сайтах стоять наші плагіни (наприклад, Success Screens), які там версії, чи їх треба оновити і хто що з ними робив. Сайт, на якому стоїть Plugin Monitor, називаємо <strong>центром</strong>.</p>
		<p>Кожен наш плагін несе в собі маленький модуль — <strong>маяк</strong> (папка <code>beacon/</code>). Маяк сам звітує центру про сайт: раз на добу і щоразу, коли плагін встановили, увімкнули, оновили, вимкнули чи видалили. Додавати сайти вручну не треба: сайт з'являється в центрі після першого звіту.</p>

		<h3>Як маяк знаходить центр</h3>
		<ol class="plugin-monitor-help__flow">
			<li><strong>Маяк у плагіні</strong> має вшиті дві речі: посилання на файл адреси на GitHub і публічний ключ центру.</li>
			<li><strong>Файл адреси</strong> — <code>address.json</code> у репозиторії <code>Andrusi4ka/plugin-monitor-address</code>. У ньому адреса центру з підписом.</li>
			<li><strong>Перевірка.</strong> Маяк перевіряє підпис публічним ключем. Підпис правильний — маяк запам'ятовує адресу.</li>
			<li><strong>Центр.</strong> Маяк шле туди дані сайту.</li>
		</ol>
		<p>Ключ — як печатка. Центр «ставить печатку» на файл адреси своїм секретним ключем, а маяк перевіряє її публічним. Файл з іншою адресою без цієї печатки маяк не прийме, тож ніхто не може перенаправити наші сайти на чужий центр.</p>
		<div class="plugin-monitor-help__note plugin-monitor-help__note--warn">
			<p><strong>Секретний ключ зберігається тільки в базі даних центру.</strong> Робіть бекапи бази. Якщо видалити Plugin Monitor або втратити базу, ключ зникне, і всі плагіни доведеться перевипускати з новим ключем.</p>
		</div>

		<h3>Що передається</h3>
		<p>Адреса сайту, версії WordPress і PHP; наші плагіни: версія, чи увімкнені, яку новішу версію пропонує WordPress; скільки користувачів кожної ролі мають доступ до плагіна; роль того, хто щось змінив. З маяком 1.2.0 і новішим ще опис і автор плагіна, вимоги та історія змін з <code>readme.txt</code> і картинки з <code>README.md</code>. <strong>Імена користувачів ніколи не передаються.</strong></p>

		<h3>Чи це секретно</h3>
		<p>Ні. Ця довідка, публічний ключ і адреса файлу на GitHub не секретні: вони й так є в коді плагінів. Хто встановить Plugin Monitor собі, отримає власний центр з власним ключем, і наші сайти туди звітувати не будуть. Берегти треба лише базу даних центру з секретним ключем.</p>
	</section>

	<section id="pm-help-pages">
		<h2>2. Сторінки центру</h2>
		<p>Усе в адмінці, меню <span class="plugin-monitor-help__ui">Plugin Monitor</span>. Мову кожен вибирає собі сам у <span class="plugin-monitor-help__ui">Налаштування → Мова</span>: англійська, українська або як у WordPress.</p>
		<table class="widefat striped plugin-monitor-help__table">
			<thead>
				<tr><th>Сторінка</th><th>Що там</th></tr>
			</thead>
			<tbody>
				<tr>
					<td><span class="plugin-monitor-help__ui">Огляд</span></td>
					<td>Наші плагіни картками, з пошуком за назвою. На картці: на скількох сайтах стоїть плагін і скільки з них треба оновити. Клік по назві відкриває вікно з вкладками <em>Опис</em>, <em>Скріншоти</em> (якщо є в README) та <em>Історія змін</em>. Клік по «На N сайтах» відкриває сторінку плагіна.</td>
				</tr>
				<tr>
					<td><span class="plugin-monitor-help__ui">Сторінка плагіна</span></td>
					<td>
						Таблиця сайтів з цим плагіном, по 50 на сторінку, з пошуком за адресою. Клік по заголовку сортує.
						<ul>
							<li><strong>Сайт</strong> — клік веде до подій цього сайту.</li>
							<li><strong>Версія</strong>, <strong>Встановлено</strong>, <strong>Оновлено</strong> — дати; точний час у підказці.</li>
							<li><strong>Актуальність</strong> — <span class="plugin-monitor-tag plugin-monitor-tag--good">Остання версія</span> або <span class="plugin-monitor-tag plugin-monitor-tag--warn">Потребує оновлення</span>.</li>
							<li><strong>Активність</strong> — <span class="plugin-monitor-tag plugin-monitor-tag--active">Активний</span>, <span class="plugin-monitor-tag plugin-monitor-tag--off">Не активний з дати</span> або <span class="plugin-monitor-tag plugin-monitor-tag--deleted">Видалений дати</span>. Видалені — внизу списку, на картках їх не рахують.</li>
							<li><strong>Зв'язок</strong> — коли сайт звітував востаннє; якщо понад 7 днів — <span class="plugin-monitor-tag plugin-monitor-tag--bad">Без зв'язку з дати</span>.</li>
							<li><strong>Доступ</strong> — скільки користувачів якої ролі можуть користуватися плагіном.</li>
						</ul>
					</td>
				</tr>
				<tr>
					<td><span class="plugin-monitor-help__ui">Події</span></td>
					<td>Історія: що встановили, увімкнули, оновили, вимкнули, видалили, коли і якою роллю (або «автоматично», «з центру»). Пошук за адресою сайту, фільтри за подією і плагіном, сортування. «Знайдено на сайті» — плагін, який уже стояв, коли сайт уперше звітував.</td>
				</tr>
				<tr>
					<td><span class="plugin-monitor-help__ui">Налаштування</span></td>
					<td>Мова, Доступ (які ролі бачать центр), Історія (скільки місяців зберігати події, типово 12), Зв'язок (файл адреси і публічний ключ) і ця довідка. Лише для адміністраторів.</td>
				</tr>
			</tbody>
		</table>
		<div class="plugin-monitor-help__note">
			<p><strong>Центр лише показує.</strong> З нього нічого не можна запустити чи змінити на сайтах. Він нікуди сам не звертається: чекає звітів і показує їх. Свіжі дані приходять раз на добу і щоразу, коли з плагіном щось роблять.</p>
		</div>
		<p>Сам Plugin Monitor оновлюється як звичайний плагін, з релізів на GitHub. Після оновлення один раз з'являється вікно «Що нового».</p>
	</section>

	<section id="pm-help-start">
		<h2>3. Перше налаштування центру</h2>
		<ol>
			<li>Встановіть і увімкніть Plugin Monitor на сайті <strong>з HTTPS</strong> (без HTTPS сайти туди не звітуватимуть).</li>
			<li>Відкрийте <span class="plugin-monitor-help__ui">Налаштування → Зв'язок</span>. Там два поля: <span class="plugin-monitor-help__ui">Файл адреси для GitHub</span> і <span class="plugin-monitor-help__ui">Публічний ключ</span>.</li>
			<li>Текст з поля «Файл адреси» вставте у файл <code>address.json</code> у репозиторії <code>plugin-monitor-address</code> і закомітьте.</li>
			<li>Публічний ключ вставте в маяк кожного плагіна (розділ 5) і випустіть нові релізи.</li>
		</ol>
	</section>

	<section id="pm-help-move">
		<h2>4. Як змінити центр</h2>
		<p>Є два різні випадки. Спершу визначте, який у вас.</p>
		<table class="widefat plugin-monitor-help__table">
			<thead>
				<tr><th>А. Той самий центр переїжджає</th><th>Б. Зовсім новий центр</th></tr>
			</thead>
			<tbody>
				<tr>
					<td>Сайт-центр переносять на інший домен <strong>разом з базою даних</strong>. Ключ той самий.</td>
					<td>Plugin Monitor ставлять на інший сайт з нуля. У нього <strong>новий ключ</strong>.</td>
				</tr>
				<tr>
					<td><strong>Просто:</strong> оновити лише файл адреси. Плагіни перевипускати не треба.</td>
					<td><strong>Довше:</strong> новий ключ у всі плагіни, релізи, і лише потім файл адреси.</td>
				</tr>
			</tbody>
		</table>

		<h3>А. Центр переїхав на нову адресу (ключ той самий)</h3>
		<ol>
			<li>Перенесіть сайт разом з базою даних (у ній секретний ключ). Новий сайт має бути на HTTPS.</li>
			<li>На новій адресі відкрийте <span class="plugin-monitor-help__ui">Налаштування → Зв'язок</span> і переконайтеся, що публічний ключ той самий, що й раніше.</li>
			<li>Натисніть <span class="plugin-monitor-help__ui">Копіювати</span> біля «Файл адреси для GitHub».</li>
			<li>На GitHub у репозиторії <code>Andrusi4ka/plugin-monitor-address</code> замініть весь текст <code>address.json</code> на скопійований і закомітьте.</li>
			<li>Готово. Сайти перечитують файл адреси приблизно раз на добу, тож протягом доби всі звітуватимуть на нову адресу.</li>
		</ol>

		<h3>Б. Новий центр з новим ключем</h3>
		<p>Порядок важливий: <strong>спершу ключ у плагіни, потім файл адреси.</strong></p>
		<ol>
			<li><strong>Підготуйте новий центр:</strong> встановіть Plugin Monitor на новому сайті з HTTPS і скопіюйте його публічний ключ.</li>
			<li><strong>Вставте новий ключ у кожен плагін:</strong> файл <code>beacon/config.php</code>, рядок <code>'public_key' =&gt; '…'</code>. Адресу файлу (<code>address_file</code>) не чіпайте.</li>
			<li><strong>Випустіть релізи</strong> всіх плагінів з новим ключем.</li>
			<li><strong>Дочекайтеся, поки сайти оновляться.</strong> Поки файл адреси старий, вони звітують у старий центр, нічого не губиться. Хто вже оновився, видно в старому центрі в колонці «Версія».</li>
			<li><strong>Замініть файл адреси:</strong> скопіюйте «Файл адреси для GitHub» з нового центру в <code>address.json</code>.</li>
			<li>Протягом доби сайти з'являться в новому центрі. Події зі старого центру не переносяться.</li>
		</ol>
		<div class="plugin-monitor-help__note plugin-monitor-help__note--bad">
			<p><strong>Сайти, які не оновили плагін,</strong> мають старий ключ. Вони не приймуть новий файл адреси і далі звітуватимуть у старий центр. Оновіть плагін на них заздалегідь, а старий центр тримайте увімкненим, доки всі не перейдуть.</p>
		</div>
	</section>

	<section id="pm-help-beacon">
		<h2>5. Маяк у новому плагіні</h2>
		<ol>
			<li>Скопіюйте папку <code>beacon/</code> з будь-якого нашого плагіна (наприклад, Success Screens) без змін.</li>
			<li>У головному файлі плагіна, перед власним кодом:
				<pre class="plugin-monitor-help__code">require_once __DIR__ . '/beacon/load.php';
Relevant_Beacon_Loader::plugin( 'slug', __FILE__, 'Назва', 'capability', 'Andrusi4ka/repo' );</pre>
				<code>capability</code> — право, з яким користуються плагіном (з нього рахується колонка «Доступ»); <code>Andrusi4ka/repo</code> — репозиторій на GitHub.
			</li>
			<li>В <code>uninstall.php</code>, після власного прибирання:
				<pre class="plugin-monitor-help__code">require_once __DIR__ . '/beacon/load.php';
Relevant_Beacon_Loader::uninstall( 'slug' );</pre>
			</li>
			<li>У <code>readme.txt</code> і <code>README.md</code> напишіть, що плагін передає (як у Success Screens).</li>
			<li>Щоб у вікні плагіна були скріншоти, додайте їх у <code>README.md</code>: <code>![Підпис](docs/screenshot.png)</code>, до шести, файли всередині репозиторію. Центр бере їх з GitHub за тегом релізу <code>vX.Y.Z</code>, тож релізи мають такі теги.</li>
			<li>Щоб на картці була іконка плагіна, а не перша літера його назви, покладіть у репозиторій файл <code>docs/icon.svg</code> (квадратний). Центр бере його за тим самим тегом.</li>
		</ol>
		<p>Якщо на сайті кілька наших плагінів, працює лише найновіша копія маяка — для всіх одразу. Після змін у маяку підвищуйте його версію в <code>beacon/load.php</code>.</p>
	</section>

	<section id="pm-help-trouble">
		<h2>6. Якщо щось не так</h2>
		<table class="widefat striped plugin-monitor-help__table">
			<thead>
				<tr><th>Що бачите</th><th>Що перевірити</th></tr>
			</thead>
			<tbody>
				<tr>
					<td>Сайт з плагіном не з'являється в центрі</td>
					<td>Плагін увімкнений? У маяку правильний публічний ключ (такий, як у «Зв'язок»)? Файл адреси на GitHub веде на цей центр? Центр на HTTPS? Звіти йдуть з адмінки і WP-Cron — відкрийте адмінку того сайту.</td>
				</tr>
				<tr>
					<td>На вкладці «Зв'язок» попередження про пошкоджений ключ</td>
					<td>Відновіть опцію <code>plugin_monitor_keypair</code> з бекапу бази. Інший ключ плагіни не приймуть.</td>
				</tr>
				<tr>
					<td><span class="plugin-monitor-tag plugin-monitor-tag--bad">Без зв'язку</span> у колонці «Зв'язок»</td>
					<td>Сайт вимкнений, плагін видалили без звіту, або на сайті не працює WP-Cron. Відкрийте адмінку того сайту — звіт піде звідти.</td>
				</tr>
				<tr>
					<td>Немає вкладки «Скріншоти» або «Історія змін» порожня</td>
					<td>Їх передає маяк 1.2.0 і новіший. Скріншоти беруться з <code>README.md</code> релізу на GitHub; приватний репозиторій GitHub не віддасть.</td>
				</tr>
				<tr>
					<td>Замість іконки плагіна літера</td>
					<td>У релізі на GitHub немає <code>docs/icon.svg</code>, репозиторій приватний, або жоден сайт ще не оновився до релізу з іконкою.</td>
				</tr>
			</tbody>
		</table>
	</section>
</div>
