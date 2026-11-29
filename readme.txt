=== WebLorem Sync for Contact Form 7 with Perfectum CRM ===
Contributors: eugenemazuryk, mazuryk
Tags: contact form 7, crm, perfectum, api, integration
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: contact-form-7
Stable tag: 4.1.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Send Contact Form 7 submissions to Perfectum CRM as leads. Map form fields to CRM fields in the admin panel, no code needed.

== Description ==

**WebLorem Sync for Contact Form 7 with Perfectum CRM** turns every Contact Form 7 submission into a lead in your Perfectum CRM. Choose a form, map its fields to CRM fields, set the lead source and status, and the plugin sends the data to the Perfectum CRM REST API right after the email is sent.

No coding is required. Developers can still extend it with a filter and `wp-config.php` constants.

= How it works =

1. A visitor submits a Contact Form 7 form.
2. After the form email is sent, the plugin builds a JSON payload from your field mapping.
3. The payload is sent to your Perfectum CRM API endpoint (by default `/leads`).
4. If a request fails, the reason is shown on the settings page in the "Recent sync errors" table.

= Features =

* **Visual field mapping** — match CF7 field names (for example `your-name`, `your-email`, `your-phone`) to CRM field keys.
* **Multiple forms** — configure each form separately and switch it on or off.
* **Custom fields** — send values into the CRM custom fields of a chosen entity.
* **Lead source and status** — set the required Source ID and Status ID per form.
* **Lead name prefix** — add a prefix and the page title (`page_title`) to the lead name, so you can see which page the lead came from.
* **Checkboxes and multi-selects** — several chosen values are sent as one comma-separated text.
* **Error log** — see failed requests and their reasons in the admin panel.
* **Secure credentials** — the API key is never shown again after saving. You can also define it in `wp-config.php`.
* **Developer friendly** — use the `wl_perfectum_cf7_form_mappers` filter for code-based mapping, or `wl_perfectum_request_timeout` to change the request timeout.
* **Translation ready** — English interface, Ukrainian translation included.

= Requirements =

* Contact Form 7
* A Perfectum CRM account with an API key (Settings → System → API Keys)

= External service =

This plugin sends form data to the Perfectum CRM API at the URL that you enter in the settings. Data is sent only when a form that you have configured and activated is submitted. The data includes the form values that you have mapped, the lead source/status and, if you use it, the page title. No data is sent until you configure the plugin. See the terms and privacy policy of your Perfectum CRM provider.

= Українською =

**WebLorem Sync for Contact Form 7 with Perfectum CRM** перетворює кожну заявку з Contact Form 7 на лід у вашій Perfectum CRM. Оберіть форму, зіставте її поля з полями CRM, вкажіть джерело та статус ліда — і плагін одразу після відправлення листа передасть дані через REST API Perfectum CRM.

Програмувати не потрібно. Розробники можуть розширювати плагін фільтром і константами в `wp-config.php`.

**Як це працює**

1. Відвідувач відправляє форму Contact Form 7.
2. Після відправлення листа плагін формує JSON за вашим зіставленням полів.
3. Дані надсилаються на ендпоінт API Perfectum CRM (за замовчуванням `/leads`).
4. Якщо запит не вдався, причину видно на сторінці налаштувань у таблиці «Останні помилки синхронізації».

**Можливості**

* **Візуальне зіставлення полів** — прив'язка імен полів CF7 (наприклад, `your-name`, `your-email`, `your-phone`) до ключів полів CRM.
* **Кілька форм** — окреме налаштування для кожної форми з можливістю вмикати й вимикати.
* **Користувацькі поля** — передача значень у custom-поля вибраної сутності CRM.
* **Джерело та статус ліда** — обов'язкові ID джерела й статусу для кожної форми.
* **Префікс назви ліда** — префікс і заголовок сторінки (`page_title`) у назві ліда, щоб було видно, з якої сторінки прийшла заявка.
* **Чекбокси та мультивибір** — кілька обраних значень передаються одним текстом через кому.
* **Журнал помилок** — невдалі запити та їхні причини видно в адмін-панелі.
* **Безпечне зберігання ключа** — після збереження API-ключ більше не показується. Його також можна задати в `wp-config.php`.
* **Для розробників** — фільтр `wl_perfectum_cf7_form_mappers` для зіставлення кодом і `wl_perfectum_request_timeout` для зміни тайм-ауту запиту.
* **Переклад** — англійський інтерфейс і готовий український переклад.

**Вимоги**

* Contact Form 7
* Акаунт Perfectum CRM з API-ключем (Налаштування → Система → API-ключі)

**Зовнішній сервіс**

Плагін надсилає дані форм на API Perfectum CRM за адресою, яку ви вказали в налаштуваннях. Дані передаються лише тоді, коли відправляється форма, яку ви налаштували й активували: зіставлені значення полів, джерело/статус ліда та, якщо використовується, заголовок сторінки. Доки плагін не налаштовано, нічого не надсилається. Умови використання та політику конфіденційності дивіться у вашого постачальника Perfectum CRM.

== Installation ==

1. Upload the `weblorem-sync-cf7-perfectum-crm` folder to `/wp-content/plugins/`
2. Activate the plugin through the **Plugins** menu in WordPress
3. Ensure **Contact Form 7** is installed and active
4. Go to **Contact → Sync with Perfectum CRM**
5. Enter API URL and API Key (or define constants in `wp-config.php`)
6. Add a form, map CF7 fields to CRM fields, set Source/Status IDs, and save

== Frequently Asked Questions ==

= Where do I get the API Key? =

In Perfectum CRM: **Settings → System → API Keys**.

= How do I set credentials in wp-config.php? =

Add these constants (they override the admin fields):

    define( 'PERFECTUM_API_URL', 'https://crm.yourdomain.com/api' );
    define( 'PERFECTUM_API_KEY', 'your_actual_api_token_here' );


= What is the CF7 field name? =

It is the `name` attribute of the form control, e.g. `your-name`, `your-email`, `your-phone`. Special value `page_title` is also supported.

= Can I still use PHP mappers? =

Yes. If a form is not configured (or not enabled) in the admin panel, the plugin falls back to the `wl_perfectum_cf7_form_mappers` filter for backwards compatibility.

== Changelog ==

= 4.1.4 =
* Fixed missing admin menu item with Contact Form 7 6.2+
* Security: API key is no longer printed back into the settings form, redirects are disabled for API requests, endpoint is sanitized, warning for http:// API URL
* New: "Recent sync errors" log on the settings page, "Settings" link on the Plugins screen
* New: warnings for active forms without Lead Source/Status and for duplicated forms
* Checkbox / multi-select values are sent as comma-separated text
* Plugin data is removed on uninstall
* Tested up to WordPress 7.2
* Added plugin icon and banner

= 4.1.3 =
* Plugin Check compliance (text domain matches slug, sanitization, escaping)
* Fixed readme Stable tag and Tested up to
* Ukrainian translation (PO/MO)

= 4.0.2 =
* Full i18n support
* Security and coding standards fixes

= 4.0.0 =
* Admin UI for form and field mapping
* Custom fields, source/status, display_name prefix

== Upgrade Notice ==

= 4.1.4 =
Fixes the missing "Sync with Perfectum CRM" menu item with Contact Form 7 6.2 and newer.

= 4.1.3 =
Recommended update for Plugin Check / security compliance and Ukrainian translation.
