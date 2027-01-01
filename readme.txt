=== Taselo Popups – Announcement Bar & Exit Intent Popup ===
Contributors: taselo
Tags: popup, announcement bar, notification bar, exit intent, promo bar
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Popups and announcement bars for sales, free delivery and closing days, with exit intent, countdown and email sign-up. Free, no limits.

== Description ==

Taselo Popups shows a popup or an announcement bar to the visitors of your site: a sale, free delivery, the days you are closed, a newsletter to sign up to. You write it, see it on your real home page, and publish it when it is ready.

No account to open, no limit on notices or visits, no "made with" line on your site. Start empty, or from one of twelve ready examples.

**Six layouts for every screen**

* **Popup**: in the middle of the screen, or from the foot, like the apps of a phone.
* **Bar**: across the top, at the foot, floating, or with words that run and a button to stop them.
* **Corner**: a small card in a corner.
* **Side panel**: as tall as the screen, with room for a form.
* **Hint**: a small bubble that points at a part of your page.
* **Door sign**: a shop sign that swings on its strings.

One layout fits a computer, a tablet and a phone by itself. You can also choose a different one for each screen, or hide the notice on one. Each layout has its own shapes, such as a cloud, a ticket or an awning.

**The message**

* A heading, a few words with bold and links, a picture or a YouTube video (see External services).
* Two buttons, each to a page of yours.
* A discount code that visitors copy with one tap.
* A countdown, to a day and an hour.
* An email sign-up, with a box to tick to agree.
* A gift for who signs up: a code or a file, shown in the notice and sent by email too.
* A form you already have: those of the most used form plugins are in a list, any other goes in with its shortcode.

**When, where, for whom**

* When it appears: at once or after some seconds, after scrolling, when a part of the page is reached, when the visitor stops, when the mouse is about to leave the page (exit intent), or with a click on a part you choose.
* Where: all the site, the home page, only some pages, posts, products or categories, or all but those.
* For whom: everybody, only visitors who are not logged in, or only those who are.
* On which days and at which hours, such as only in your opening hours.
* Once it is closed: it waits as a small round sign, or it comes back on the next page, the next day, after a week, or never.

**Email sign-ups, on your site**

The addresses are kept on your site. See them in Sign-ups, delete one, or download them all as a CSV file. Each keeps the day, the notice, the page and the words the visitor agreed to. The privacy tools of WordPress (Export and Erase Personal Data) find them. If you want, an email tells you of each new sign-up. The emails are sent by your own site, as any other email of WordPress.

**How each notice does**

How many times it was seen, clicked and closed, and how many signed up. The numbers are totals kept on your site: nobody is recognised and no cookie is set.

**Kind to the visitor**

* Only one notice that stops the visitor appears on a page, and you choose which comes first. Bars make room instead of covering the page.
* On a phone, a popup that opens with the page comes up from the foot and covers less.
* Escape closes, the keyboard reaches every button, and with "less movement" set on the device nothing moves by itself.
* What a visitor closed is kept in their own browser only.

**Your look**

Colours, text size, corners, shadow and movement, with quick styles for each layout, and My styles to save your own. Light or dark can follow the device of the visitor.

**And also**

* Changes are drafts until you choose Publish, and deleted notices go to a trash.
* Export notices to a file, and bring them to another site of yours with their pictures.
* Copy the popups made with some other plugins, as drafts. The originals are not touched.
* A block, a shortcode and a page builder widget place a notice inside a page. A link to #the-name-of-the-notice opens it.
* Works with the most used translation plugins and cache plugins.
* For developers: an API in JSON, to work with your notices from a program of yours. It uses the application passwords of WordPress, and only for who can manage notices.
* On WordPress 6.9 and later, an AI assistant you have connected to your site can write a notice as a draft and, if you ask it to and your account can, publish it or move it to the trash. It never sees the email addresses.

== External services ==

This plugin connects to an outside service only when you add a video to a notice.

* **YouTube** (youtube-nocookie.com), a service of Google. When a notice with a video opens, or a visitor reaches one placed in a page, the video is loaded from YouTube in that notice, and YouTube receives the IP address of the visitor and the address of the site. Nothing is loaded from YouTube before that. [Terms of service](https://www.youtube.com/t/terms), [privacy policy](https://policies.google.com/privacy).

When you bring in notices from another site, or copy popups, your site downloads their pictures once from the address where they are. Nothing else is sent.

The file assets/engine/tsl-lightbox.js is shared with Taselo Gallery, which uses it when both plugins are installed; Taselo Popups never loads it. The video and share addresses in it are used only by a gallery, when a visitor plays a video or shares a photo: YouTube (above), Vimeo ([terms](https://vimeo.com/terms), [privacy](https://vimeo.com/privacy)), Dailymotion ([terms](https://legal.dailymotion.com/en/terms-of-use/), [privacy](https://legal.dailymotion.com/en/privacy-policy/)), TikTok ([terms](https://www.tiktok.com/legal/terms-of-service), [privacy](https://www.tiktok.com/legal/privacy-policy)), and the share pages of Facebook, X, Pinterest, LinkedIn, WhatsApp and Telegram.

== Installation ==

1. Install and activate the plugin.
2. Open Taselo → Popups and create a notice.
3. Choose Publish: the notice is on your site, by its rules.

== Frequently Asked Questions ==

= Where do the email addresses go? =

They stay on your own site. Download them as a CSV file from Sign-ups and import them in the mailing service you use. Nobody is signed up without ticking the box.

= The email with the gift does not arrive. Why? =

Your site sends it the way it sends all its emails, such as the one for a new password. If those do not arrive either, ask your hosting. The gift is shown in the notice too, so nobody goes without.

= Will a popup hurt my place on Google? =

Google may show lower a page that is covered on a phone as soon as it opens. The panel tells you when a notice does this, and brings it up from the foot in its place.

= Does it work with my cache plugin? =

Yes. The browser of the visitor decides what to show, and when you publish, the pages kept by the most used cache plugins are emptied. With another one, or a network in front of your site, empty it yourself.

= What happens to my notices if I delete the plugin? =

They stay in your database, with the sign-ups, unless you choose in Settings to delete them too.

= Where is the source code? =

Our JavaScript and CSS files are minified one by one, under the same names, with [esbuild](https://esbuild.github.io). Their human-readable source, with the command that minifies them, is public on GitHub: [github.com/taselo/taselo-popups](https://github.com/taselo/taselo-popups).

== Screenshots ==

1. A popup with the picture behind the words, and the same notice from the foot of a phone.
2. An offer in large letters, with a countdown to its last day.
3. Bars at the top and at the bottom give the page room.
4. On a phone: a door sign, a corner card and a popup from the foot.
5. A side panel with a sign-up form and its consent.
6. Write the notice and see it on your own home page.
7. The layouts: one for every screen or a different one on a computer, a tablet and a phone.
8. Quick styles, your site's colours and your own saved styles.
9. When: when it appears, where, for whom, on which days, and what happens once it is closed.
10. Each layout has its own shapes: a cloud, an awning, a ticket, a leaf.

== Changelog ==

= 1.2.0 =
* New, for developers: an API in JSON, with no limits. A program of yours can make popups and bars, change their words, look and rules, switch them on and off, and read their numbers and sign-ups. The guide, with examples in cURL, PHP, JavaScript and Python, is at https://taselo.com/docs/popups/api
* Changed: the colours of your site are chosen in Settings, no longer in the Taselo Hub.
* Fixed: a popup shown only in a category now shows in its subcategories too.
* Fixed: popups now open in pages made with page builders, and no longer open inside their editors.
* Fixed: an email address is kept exactly as it was written, and the visitor is told when a sign-up could not be saved.
* Fixed: on sites behind a proxy, visitors no longer share one limit on sign-ups.
* Fixed: after an import, links to the old site lead to the new one, and a note says what to choose again.
* Fixed: the close button of the side panel, of the hint and of the popup from the foot, on phones.
* Fixed: large words in a door sign are no longer cut in two on narrow phones.
* Fixed: in the editor, a popup whose changes were discarded can be saved again at once.

= 1.1.0 =
* First release on WordPress.org.
