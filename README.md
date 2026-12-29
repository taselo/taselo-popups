<p align="center">
  <a href="https://taselo.com/popups"><img src=".github/banner.png" alt="Taselo Popups: popups people don't mind." width="100%"></a>
</p>

# Taselo Popups

Popups people don't mind. Notices, bars and signs with the right shape for each screen: a popup on a computer, the same popup from the foot of the screen on a phone, and only one that stops the visitor at a time.

A notice can carry a discount code to copy with one tap, an email sign-up kept on your own site (with a CSV download and WordPress's privacy tools), a countdown, and rules for the days of the week and the hours. Each notice counts how many times it was seen, clicked and closed, without cookies and without recognising anybody.

| | |
|---|---|
| ![A popup on a computer, the same notice from the foot of a phone.](.github/screenshot-1.jpg) | ![Bars at the top give the page room, one under the other.](.github/screenshot-2.jpg) |
| A popup on a computer, from the foot on a phone. | Bars that make room. |
| ![Write the notice and see it on your own home page.](.github/screenshot-3.jpg) | ![A layout for each screen: computer, tablet and phone.](.github/screenshot-4.jpg) |
| Write it, see it on your page. | A layout for each screen. |

This is the source code of the free plugin [Taselo Popups](https://wordpress.org/plugins/taselo-popups/), with its JavaScript and CSS as we write them (on WordPress.org the same files are minified), plus the `tokens/` folder (see below) and the pictures of this page (`.github/`). Guide: [taselo.com/docs/popups](https://taselo.com/docs/popups).

## Source code

Every JavaScript and CSS file is human-readable here, as it was written: nothing is bundled or transpiled. The plugin on WordPress.org has the same files, under the same names, minified one by one with [esbuild](https://esbuild.github.io):

```
npx esbuild@0.28.2 $(find . -name '*.js') --minify --target=esnext --charset=utf8 --outdir=. --outbase=. --allow-overwrite
npx esbuild@0.28.2 $(find . -name '*.css') --minify-whitespace --target=esnext --charset=utf8 --outdir=. --outbase=. --allow-overwrite
```

It works without this step too. Put this folder in `wp-content/plugins/taselo-popups` and it works.

- `taselo-popups.php` – the plugin.
- `includes/` – the PHP of the plugin: the panel, the notices, their rules on the site, the sign-ups (`People.php`), the numbers and the forms sent by visitors (`Visitors.php`), the block and the Elementor widget.
- `layouts/` – the PHP and CSS of each layout: popup, sheet, top bar, bottom bar, floating, ticker, corner, side panel, hint and door sign.
- `blocks/` – the block (`block.json`).
- `assets/js/` – the panel (`tsl-editor.js`, `tsl-editor-frame.js`) and the notices in the page (`tsl-popups.js`).
- `assets/engine/` – the scripts shared with other Taselo plugins: the admin pages, the panel and the block editor.
- `assets/css/` – the styles.
- `framework/` – the PHP shared with other Taselo plugins, with its namespace and text domain changed to this plugin's (`Taselo\Popups\Framework`, `taselo-popups`).

Two files are written by a tool, and both are plain text you can read:

- `assets/css/tsl-tokens.css` – the colours, type and sizes of the design of Taselo, as CSS custom properties. Its source is `tokens/tokens.json`, and `tokens/tokens.py` writes it (Python 3, nothing to install). The `tokens/` folder is only here, not in the plugin on WordPress.org:

  ```bash
  python3 tokens/tokens.py
  ```

- `languages/taselo-popups.pot` – the list of the texts to translate, made from the PHP files with `xgettext` (GNU gettext). WP-CLI makes the same list:

  ```bash
  wp i18n make-pot . languages/taselo-popups.pot
  ```

## Contributing

Issues and pull requests are welcome. The plugin is made in a larger repository with the other Taselo products: a change accepted here is brought there and comes back with the next version.

## License

Copyright 2026 Taselo Ltd.

GPLv2 or later. See [LICENSE](LICENSE).
