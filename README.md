# Q2Aura

![The Q2Aura home page on a computer in light mode and on a phone in dark mode](screenshots/00-cover.png)

A calm, modern, mobile friendly theme for [Question2Answer](https://www.question2answer.org/).

- Joins every question in a list to its best answer
- Light and dark mode; visitors can switch for themselves
- Ten main colours, or your own
- An icon for each category
- A bottom menu bar on phones
- Supports right-to-left languages

## Screenshots

Click any picture to see it full size.

### Home page

Each question is joined to its best answer, so people can see the solution straight from the list.

<a href="screenshots/01-home.png"><img src="screenshots/01-home.png" alt="The home page in light mode" width="100%"></a>

### Questions and answers

<table>
<tr>
<td width="50%" valign="top" align="center"><a href="screenshots/03-question.png"><img src="screenshots/03-question.png" alt="A solved question with its list of answers" width="100%"></a><br><sub>The question, with every answer listed beside it</sub></td>
<td width="50%" valign="top" align="center"><a href="screenshots/13-best-answer.png"><img src="screenshots/13-best-answer.png" alt="A best answer in a green box with comments under it" width="100%"></a><br><sub>The best answer stands out in green</sub></td>
</tr>
</table>

### Light and dark

Follows each visitor's device, and they can switch for themselves.

<table>
<tr>
<td width="50%" valign="top" align="center"><a href="screenshots/02-home-dark.png"><img src="screenshots/02-home-dark.png" alt="The home page in dark mode" width="100%"></a><br><sub>Home page</sub></td>
<td width="50%" valign="top" align="center"><a href="screenshots/14-question-dark.png"><img src="screenshots/14-question-dark.png" alt="A question in dark mode" width="100%"></a><br><sub>Question page</sub></td>
</tr>
</table>

### Find it or ask it

<table>
<tr>
<td width="50%" valign="top" align="center"><a href="screenshots/12-search.png"><img src="screenshots/12-search.png" alt="Search suggestions under the search box" width="100%"></a><br><sub>Suggestions appear as you type; a tick means solved</sub></td>
<td width="50%" valign="top" align="center"><a href="screenshots/05-ask.png"><img src="screenshots/05-ask.png" alt="The ask page with a preview beside the form" width="100%"></a><br><sub>Asking a question, with a live preview</sub></td>
</tr>
</table>

### Categories and people

<table>
<tr>
<td width="50%" valign="top" align="center"><a href="screenshots/04-categories.png"><img src="screenshots/04-categories.png" alt="All categories with their icons" width="100%"></a><br><sub>An icon for every category</sub></td>
<td width="50%" valign="top" align="center"><a href="screenshots/06-profile.png"><img src="screenshots/06-profile.png" alt="A member profile with points and answers" width="100%"></a><br><sub>Member profile</sub></td>
</tr>
</table>

### On phones

<table>
<tr>
<td width="25%" valign="top" align="center"><a href="screenshots/08-phone-home.png"><img src="screenshots/08-phone-home.png" alt="The home page on a phone" width="100%"></a><br><sub>Home</sub></td>
<td width="25%" valign="top" align="center"><a href="screenshots/17-phone-answer.png"><img src="screenshots/17-phone-answer.png" alt="A best answer on a phone" width="100%"></a><br><sub>Best answer</sub></td>
<td width="25%" valign="top" align="center"><a href="screenshots/15-phone-categories.png"><img src="screenshots/15-phone-categories.png" alt="The categories on a phone" width="100%"></a><br><sub>Categories</sub></td>
<td width="25%" valign="top" align="center"><a href="screenshots/10-phone-dark.png"><img src="screenshots/10-phone-dark.png" alt="The home page on a phone in dark mode" width="100%"></a><br><sub>Dark mode</sub></td>
</tr>
</table>

### Pick your colour

Blue, Teal, Rose and Amber are shown here. Indigo, Cyan, Green, Purple, Clay and Slate are also included, or you can use your own.

<a href="screenshots/11-colours.png"><img src="screenshots/11-colours.png" alt="The home page in blue, teal, rose and amber" width="100%"></a>

### Easy settings

The optional plugin adds a settings page, so there are no files to edit.

<a href="screenshots/07-settings.png"><img src="screenshots/07-settings.png" alt="The settings page with colours, font and headline" width="100%"></a>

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
2. On this page, click **Code**, then **Download ZIP**, and unzip the file on your computer.
3. Copy these two folders into your Question2Answer site:

   | Copy this folder | Into your site's |
   |---|---|
   | `qa-theme/q2aura` | `qa-theme` folder |
   | `qa-plugin/q2aura-settings` (optional) | `qa-plugin` folder |

   Copy only these two. Don't replace your site's whole `qa-theme` or `qa-plugin` folder, because your other themes and plugins are in there.
4. Turn the theme on:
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

Download the ZIP again and copy the same two folders over the old ones. Your settings are kept in the database. Keep a copy of any files you changed yourself.

## Remove

Choose another theme for both **Site theme** and **Theme for mobiles** in **Admin > General**, then delete the two folders.

## Author

[ProThoughts](https://github.com/prothoughts)

## Licence

GNU General Public License, version 2 or (at your option) any later version. See the [LICENSE](LICENSE) file.
