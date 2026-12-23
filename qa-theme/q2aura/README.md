# Q2Aura

![The Q2Aura home page on a computer in light mode and on a phone in dark mode](00-cover.png)

A calm, modern, mobile friendly theme for [Question2Answer](https://www.question2answer.org/).

- Joins every question in a list to its best answer
- Light and dark mode; visitors can switch for themselves
- Ten main colours, or your own
- An icon for each category
- A bottom menu bar on phones
- Supports right-to-left languages

## What is included

| Folder | Needed? | What it is |
|---|---|---|
| `qa-theme/q2aura` | Yes | The theme |
| `qa-plugin/q2aura-settings` | Optional | A settings page for the colour, font, headline, category icons and side boxes |

Without the plugin, the theme uses its standard look: Indigo, IBM Plex Sans and automatic category icons.

## Requirements

- Question2Answer 1.8 or later (tested with 1.8.8)
- PHP 7.0 or later (tested with 7.0, 7.4, 8.0, 8.2 and 8.4)
- An up-to-date browser

## Install

1. Back up your site.
2. Copy these two folders into your Question2Answer site:

   | Copy this folder | Into your site's |
   |---|---|
   | `qa-theme/q2aura` | `qa-theme` folder |
   | `qa-plugin/q2aura-settings` (optional) | `qa-plugin` folder |

   Copy only these two. Don't replace your site's whole `qa-theme` or `qa-plugin` folder, because your other themes and plugins are in there.
3. Turn the theme on:
   - **With the plugin:** go to **Admin > Plugins**, open the options for "Q2Aura settings" and click **Use Q2Aura on computers and phones**.
   - **Without the plugin:** go to **Admin > General** and choose Q2Aura for both **Site theme** and **Theme for mobiles**.

If an "Enabled" box is shown beside the plugin and is not ticked, tick it and save first.

## Settings

Go to **Admin > Plugins > Q2Aura settings > options** to change:

- the main colour
- light, dark, or the visitor's own device setting
- the font
- the home page headline
- the recently solved questions under the headline
- the side boxes next to question lists
- the icon for each category

## Clean web addresses

The theme works with addresses that leave out `index.php`, at the top of a domain or in a subfolder. This is a Question2Answer setting: rename `.htaccess-example` to `.htaccess`, then choose the first **URL structure** in **Admin > General**.

On newer versions of Apache, that option may not show "OK", and profile pages for names with a space may say "Forbidden". This happens with any theme. To fix it, change the end of the last `RewriteRule` line in `.htaccess` from `[L]` to `[BCTLS,L]`. If the site then shows a server error, your Apache is too old for this change, so put `[L]` back.

## Font and privacy

IBM Plex Sans is loaded from Google Fonts, so visitors' browsers contact Google. To avoid that, either:

- choose "The visitor's system font" in the settings, or
- put `ibm-plex-sans-400.woff2` and `ibm-plex-sans-600.woff2` in `qa-theme/q2aura/fonts`. The theme then uses those files instead.

## Translate

The theme has a few words of its own. Copy `lang/q2aura-lang-default.php` to `lang/q2aura-lang-xx.php`, where `xx` is your site's language code (for example `de`), and change the text on the right of each line. Keep every `^` sign. The settings page is in English only.

## Update

Copy the same two folders over the old ones. Your settings are kept in the database. Keep a copy of any files you changed yourself.

## Remove

Choose another theme for both **Site theme** and **Theme for mobiles** in **Admin > General**, then delete the two folders.

## Author

[ProThoughts](https://github.com/prothoughts)

## Licence

GNU General Public License, version 2 or (at your option) any later version. See the `LICENSE` file.
