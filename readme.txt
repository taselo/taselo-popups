=== Taselo Popups – Popup Builder, Announcement Bar & Notices ===
Contributors: taselo
Tags: popup, announcement bar, notification bar, notice, banner
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Popups people don't mind: notices, bars and signs with the right shape for each screen, shown when you choose.

== Description ==

Taselo Popups shows a message to the visitors of your site: a sale, free delivery, the days you are closed, a letter to sign up to. You choose a shape for the computer, one for the tablet and one for the phone, and you see the notice on your real home page before it goes on the site.

The first time, four steps take you from a new notice to your site, and tick themselves as you go.

**Eight layouts, one for each screen**

* **Popup**: in the middle of the screen, over a veil.
* **Top bar** and **Bottom bar**: a line across the page.
* **Floating**: a round bar that floats at the bottom.
* **Corner**: a small card in a corner.
* **Sheet**: it rises from the bottom, like the apps of a phone, and goes with a finger.
* **Ticker**: the words run across the top. A button stops them.
* **Door sign**: a shop sign that swings on its strings.

A notice can also be hidden on a screen: for example a popup on a computer and nothing on a phone.

**The message**

* A heading, a few words, a picture or a YouTube video.
* Two buttons, each to a page of yours.
* A form of your site, with its shortcode: a contact form or a letter to sign up to.
* A countdown, to a day and an hour.

**When, where, for whom**

* When it appears: at once or after some seconds, after scrolling part of the page, when a part of the page is reached, when the visitor stops, when the mouse is about to leave the page, or with a click on a part you choose.
* Where: all the site, the home page, only some pages, posts, products or categories, or all but those.
* For whom: everybody, only visitors who are not logged in, or only those who are.
* Which days: from a day to a day, as the calendar of the visitor says them.
* Once it is closed: it waits as a small round sign in the corner, or it comes back on the next page, the next day, after a week, or never.

**Never two at once, and bars that make room**

Only one notice that stops the visitor (Popup, Sheet, Corner, Door sign) appears on a page. When two are due, the one higher in your list shows. Bars do not count: a bar at the top or at the foot moves the page instead of covering it, and two bars on one side go one under the other.

**Kind to the visitor and to Google**

* On a phone a popup that opens at once comes up as a sheet: it covers less, and Google prefers it.
* The panel tells you when a choice is not kind, such as long words in a bar, or two bars on the same side.
* Escape closes; a popup keeps the focus inside it and gives it back; the buttons can be reached with the keyboard and read by screen readers.
* With "less movement" set on the device, nothing moves by itself.
* What a visitor closed is kept in their own browser only. Nobody is recognised, and nothing is sent anywhere.
* The notices work with pages kept in a cache: days, logins and what was closed are checked in the browser.

**Your look**

* Background, text and button colours, a veil, a shadow.
* Text size, round or square buttons, round corners.
* Quick styles: three for each layout, and your site's colours once you choose them in Settings.
* Width and height: automatic, or your own.
* My styles: save a look and use it in other notices.

**Safe to change**

* Changes are drafts until you choose Publish.
* A trash for the notices you delete.

**In your pages too**

A link to #the-name-of-the-notice opens it from any page or menu. The block, the shortcode and the widget for Elementor place a notice inside a page, as a card.

A page loads only the layouts of its own notices, with no jQuery.

== External services ==

This plugin connects to an outside service only when you add a video to a notice.

* **YouTube** (youtube-nocookie.com), a service of Google. When a visitor opens a notice that has a video, the video is loaded from YouTube in that notice, and YouTube receives the address of the visitor and the page. Nothing is loaded from YouTube until the notice opens. [Terms of service](https://www.youtube.com/t/terms), [privacy policy](https://policies.google.com/privacy).

The file assets/engine/tsl-lightbox.js is shared with Taselo Gallery, which uses it when both plugins are installed; Taselo Popups never loads it. The video and share addresses in it (YouTube, Vimeo, Dailymotion, TikTok and the share pages of social networks) are used only by a gallery, when a visitor plays a video or shares a photo.

YouTube: [terms](https://www.youtube.com/t/terms), [privacy](https://policies.google.com/privacy). Vimeo: [terms](https://vimeo.com/terms), [privacy](https://vimeo.com/privacy). Dailymotion: [terms](https://legal.dailymotion.com/en/terms-of-use/), [privacy](https://legal.dailymotion.com/en/privacy-policy/). TikTok: [terms](https://www.tiktok.com/legal/terms-of-service), [privacy](https://www.tiktok.com/legal/privacy-policy).

== Installation ==

1. Install and activate the plugin.
2. Open Taselo → Popups and create a notice.
3. Choose Publish: the notice is on your site, by its rules.

== Frequently Asked Questions ==

= Is there a limit to the notices? =

No.

= Will a popup hurt my place on Google? =

Google may show lower a page that is covered on a phone as soon as it opens. The panel tells you when a notice does this, and offers the Sheet in its place. Bars, the Corner and notices that wait for the visitor are not a problem.

= Does it work with my cache plugin? =

Yes. The site writes the notices of each page, and the browser of the visitor decides the rest.

= Does it work with Elementor or another page builder? =

Yes: a widget for Elementor, with a list of your notices. Any other builder can use the shortcode, copied from the **Use it** tab.

= What happens to my notices if I delete the plugin? =

They stay in your database, unless you choose in Settings to delete them too. Install the plugin again and they are back.

= Where is the source code? =

Our JavaScript and CSS files are minified one by one, under the same names, with [esbuild](https://esbuild.github.io). Their human-readable source, with the command that minifies them, is public on GitHub: [github.com/taselo/taselo-popups](https://github.com/taselo/taselo-popups).

== Screenshots ==

1. A popup on a computer, the same notice as a sheet on a phone.
2. Bars at the top give the page room, one under the other.
3. Write the notice and see it on your own home page.
4. A layout for each screen: computer, tablet and phone.
5. Quick styles, your site's colours and your own saved styles.
6. Rules: when it appears, where, for whom, on which days, and what happens once it is closed.
7. On a phone: a door sign, a corner card and a sheet.

== Changelog ==

= 1.0.0 =
* First version.
