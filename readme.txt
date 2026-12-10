=== Screenroom – YouTube Gallery & Video Slider for Channels, Playlists & Shorts ===
Contributors: devenzi
Tags: youtube, youtube feed, video gallery, youtube shorts, gdpr
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.10.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Gallery and slider for YouTube videos: a channel’s newest videos, playlists and Shorts. No API key, nothing from Google before the click.

== Description ==

Screenroom is made for YouTube videos: it shows a YouTube channel’s newest videos, a playlist or your own pick as a slider, a player with playlist, a grid, a Shorts wall, a list or a single video. Your website stays fast, and visitors are not connected to Google before they click play.

Looking for a slider of pictures or of videos stored on your own website? Screenroom is not that: it shows YouTube videos only.

https://www.youtube.com/watch?v=zMInyorzlmE

Use it as a YouTube channel feed on your homepage, a video gallery for your portfolio, courses or products, a Shorts wall or a playlist player. You no longer embed videos one by one, and unlike other YouTube feed plugins it does not ask for an API key.

**Step by step:** a new gallery starts with three short steps – paste a YouTube link, pick a layout, a style and your color, put it on a page. All other settings wait until you want them.

**Try it first:** click **Live Preview** above. The studio opens in your browser with four demo galleries of the Blender open movies, and there is nothing to install.

**Three ways to pick videos**

* **Channel:** the newest videos of any channel appear automatically. Choose videos, Shorts or both.
* **Playlist:** any public playlist, also from other channels.
* **Your own list:** paste links to any videos, or pick them from the videos your galleries have loaded.

Show them as they come, newest or oldest first, A–Z, most viewed first or in random order.

**Six layouts**

* Slider with swipe support, endless and optionally moving on by itself; arrows left, centered, right, far apart or on the pictures; progress as lines, dots, a number or a bar
* Large player with a playlist beside or below it, a soft ambient glow and a cinema mode
* Grid with a large lead video
* Shorts wall: upright videos side by side, swipeable on phones
* Compact list for long archives with title, date and a small picture, newest or oldest first
* Single video

**Design**

* Four styles to start from (Modern, Classic, Minimal and Cinema), for the whole website or as a style of its own for one gallery
* Any accent color, also as a gradient of two colors, light or dark scheme, corner radius, spacing
* Image formats 16:9, 4:3, 1:1 and 9:16 for Shorts
* Title below or on the image, hover effects (zoom, drift, shine, lift)
* Play button in three colors, four shapes (circle, rounded square, wide or just the triangle) and four triangle styles
* Play in place, large right below its row in a grid, or in a lightbox that grows from the card. An “Up next” card appears before the next video starts
* Start time per video, subtitles on, start muted
* Show dates, view counts, the description and a “New” badge for fresh videos
* Hide single videos or filter by words in the title
* Swipe and keyboard in every layout; no animation for visitors who turned animations off

**Fast pages**

Video lists are loaded in the background about once an hour and cached, so pages never wait for YouTube. The YouTube player is only loaded when a visitor clicks play. A page with ten videos loads as fast as a page with none.

**Privacy-friendly**

* Thumbnails are copied to your own website. Before clicking play, visitors do not connect to Google at all.
* Videos play from youtube-nocookie.com, YouTube’s privacy-enhanced mode.
* Optional notice before playing, with an “always play” choice that is remembered in the visitor’s browser without a cookie.
* Follows your cookie banner: Borlabs Cookie, Complianz, Real Cookie Banner, CookieYes, Cookiebot, Usercentrics and Klaro are asked at the moment of the click.

**Easy to use**

* The studio: each gallery is edited full screen, with the real gallery in the middle. Where the videos come from is on the left, its design on the right, and below it you pick the device (desktop, tablet, phone) and a light or dark website. Click a part of the gallery to change it, or switch to “Try it” and use it like a visitor. Undo and redo, keyboard shortcuts and panels you can widen are there too. It saves itself.
* From the block editor, the block opens the studio right over the page.
* Overview: what needs attention at a glance. Videos: every video your galleries have loaded. Search them, hide one everywhere or make a gallery from a selection.
* Shows on which pages each gallery is used.
* Privacy check with a text suggestion for your privacy policy.
* Settings: how often YouTube is asked, how new galleries start, whether editors may edit galleries, export and import.
* Moving in: brings over the feeds of “Feeds for YouTube” and the playlists and channels of “Embed Plus for YouTube” as galleries. Their shortcodes and blocks keep working once that plugin is deactivated.
* Help and status page: frequently asked questions, last refresh, a one-click refresh and “Copy diagnostics” for the support forum.
* “Screenroom” block for the block editor, shortcode for page builders. Pages that show a gallery leave the page cache when it changes (WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, SiteGround Optimizer, Elementor).
* No YouTube API key and no Google account needed.

**Pro version**

Everything above is free, without limits on galleries. An optional Pro version adds coverflow, stories, bento, spotlight and testimonial layouts, smart galleries that fill themselves by rules, chapters and a course mode, “Show more” for long galleries, an end card with a call to action, moments that show a note, a button, a coupon or a form below the video at a set second, a page of its own for every video that Google can find, the style worlds Neon, Frosted, Editorial, Retro TV, Film reel and Polaroid, the hover effects Aura, Aura in your colors and Room light, galleries as tabs or as a shelf of tiles, a search field, a link to each video, several channels in one gallery, up to 200 videos via your own YouTube API key, live streams and premieres first with a countdown, a mini player, a call-to-action button, video SEO, statistics without cookies on starts, how far each video is watched and what visitors click, and an Elementor widget and Divi module. The free version works fully on its own.

== Installation ==

1. Install and activate the plugin.
2. Open **Screenroom** in the admin menu.
3. Open the “Default” gallery in the studio: enter a channel (its ID, which starts with “UC”, or a link that contains it), a playlist link or a list of video links. The gallery saves itself.
4. Add the **Screenroom** block to a page, or paste the shortcode shown next to the gallery, for example `[devenzi_video gallery="default"]`.

== Frequently Asked Questions ==

= Do I need a YouTube API key? =

No. The plugin uses the public video feeds that YouTube offers for every channel and playlist.

= How do I find the channel ID? =

It starts with “UC”. Your own: on YouTube under Settings → Advanced settings (the studio links there). Any channel: on its page under “more” → “Share channel” → “Copy channel ID”. A link that contains the ID works too. The plugin never reads YouTube's web pages to look it up, so an @name alone does not work. If you paste one, the studio shows these steps. With Pro and your own YouTube API key, an @handle works as well.

= What happens when I delete the plugin? =

By default your galleries and settings stay, so you can switch to Pro or reinstall without losing anything. Turn on “Remove all galleries and settings” under **Screenroom → Settings** to remove everything when the plugin is deleted: galleries, settings, statistics and the stored thumbnails. On a multisite network every site decides for itself.

= Why at most 15 videos per channel or playlist? =

The public feeds contain the 15 newest entries. To show older videos, add them as your own list.

= Does it slow down my website? =

No. All data is loaded in the background (WP-Cron) and cached. Visitors only download the thumbnails from your own server; the YouTube player loads after a click.

= Do plays on my website count as views on YouTube? =

Visitors watch in YouTube’s own player, so YouTube can count the views. Which plays it counts is YouTube’s decision; very short ones, for example, often do not count. The plugin cannot see or change this.

= A video shows “Error 153”. =

YouTube needs to know on which website its player runs. The plugin asks the browser to tell it, but some security plugins or servers forbid that for the whole site (rule “Referrer-Policy: no-referrer”). Set this rule to “strict-origin-when-cross-origin” in the security plugin or ask your host. Screenroom → Help & status shows the rule your site sends.

= Is it GDPR compliant (DSGVO)? =

The plugin is built to avoid data transfers to Google until a visitor actively clicks play, and it can show a notice before playing. Whether this is sufficient for your website depends on your situation. Please check with your privacy advisor and mention YouTube in your privacy policy.

= How is it different from other YouTube feed plugins? =

Most of them need a YouTube API key, a Google account or a connection to YouTube as soon as the page opens. Screenroom reads YouTube's public feeds on your server, keeps the thumbnails on your website and connects visitors to YouTube only when they click play. You design each gallery in a full-screen studio with the real gallery in the middle.

= Does it work with my cookie banner? =

Yes. With “Follow the cookie banner” switched on (Screenroom → Privacy, on by default), the plugin asks Borlabs Cookie, Complianz, Real Cookie Banner, CookieYes, Cookiebot, Usercentrics or Klaro at the moment a visitor clicks play. If YouTube is allowed there, the video starts right away. If not, the plugin’s own notice appears first, even when “Play right away” is set. Other banners can answer through a small function in your theme: `window.devenziVideoConsent = function () { return true; }` (true: allowed, false: not allowed, null: no answer).

= A new video does not show up yet. =

Video lists refresh every hour (under **Screenroom → Settings** also twice or once a day). Use **Screenroom → Help & status → Refresh now** to update immediately. If WP-Cron is disabled on your site and no server cron runs it either, a page view starts the refresh in the background once it is 15 minutes overdue. Visitors do not wait for it.

= Does it work with caching plugins? =

Yes. When a gallery changes (you save it, or the background refresh brings new videos or their thumbnails), the pages that show it are removed from the page cache, so visitors never keep seeing an old or half-loaded state. Supported: WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, SiteGround Optimizer and Elementor’s cache; other cache plugins can listen to the action `devenzi_video_purge_post`.

= Visitors see grey boxes instead of thumbnails. =

The thumbnails of a gallery are copied to your website when you save it; the rest follow in the background. If they still do not appear, your site probably cannot start its own background jobs (WP-Cron). **Screenroom → Help & status → Copy diagnostics** shows whether it can. Paste the text in the support forum and we will help.

= Can I use it with page builders? =

Yes. Use the shortcode `[devenzi_video gallery="…"]`. You can override settings per use, for example `[devenzi_video gallery="default" layout="grid" count="3"]`, or show any channel, playlist or videos without creating a gallery: `[devenzi_video channel="UC…"]` (the channel ID, see above; an @handle works only with Pro and your own YouTube API key), `[devenzi_video playlist="https://www.youtube.com/playlist?list=…"]`, `[devenzi_video ids="https://youtu.be/…, https://youtu.be/…"]`.

= Can I change the colors in my theme? =

Yes, under Screenroom → Design: pick a style, any accent color, corners, spacing and more, with a live preview. In CSS you can fine-tune everything through the custom properties `--vsfy-accent`, `--vsfy-ink`, `--vsfy-radius`, `--vsfy-gap` and `--vsfy-ratio`.

= Can I hide single videos of a channel? =

Yes. In the gallery, open “Filter and hide videos” and click the videos you do not want to show. You can also show only videos whose title contains certain words, or leave out videos with certain words.

= Is there a Pro version? =

Yes, optional. See **Screenroom → Pro** in your admin area for what it adds. Your galleries and settings stay as they are when you upgrade. If Pro ends later, nothing breaks. After a paid licence the galleries keep showing as built; after a trial (or without the Pro plugin) they show the closest free version (a Pro layout as a slider, several channels as the first one). Visitors never see an error.

= I used “NR Video Slider” or “Video Slider Rich” before. What happens? =

On activation, the plugin imports their channel or video list into the “Default” gallery. Their shortcodes `[nr_videos]` and `[Rich_Web_Video]` then show that gallery, so existing pages keep working. These two shortcodes are only registered when such an import took place and no other plugin uses them. For new content, use `[devenzi_video]`.

= I use “Feeds for YouTube” or “Embed Plus for YouTube”. Can I move to Screenroom? =

Yes. Under **Screenroom → Settings → Move in from another plugin**, Screenroom lists what it found on your site: the channel, playlist, Shorts and single-video feeds of “Feeds for YouTube”, and the playlists and channels in the `[embedyt]` shortcodes of “Embed Plus for YouTube”. Tick what you want and import it; each becomes a gallery you can edit in the studio. Nothing in the other plugin is changed, and as long as it is active it keeps showing its own output.

Once you deactivate the other plugin, Screenroom answers its shortcodes (`[youtube-feed]`, `[embedyt]`) and blocks with the imported galleries, and shows single videos in their place, so your pages need no change. Search, live and favorites feeds have no counterpart and are left out, as are widgets for Elementor or Divi. Without a YouTube API key a channel or playlist shows its 15 newest videos.

== External services ==

This plugin connects to YouTube, a service provided by Google LLC, to show videos. No API key or account is used.

**From your server (in the background, about once an hour, and when you save a gallery):**

* `https://www.youtube.com/feeds/videos.xml`: loads the list of videos (ID, title, date, view count) of the channels and playlists you configured. Sent: the channel or playlist ID.
* `https://www.youtube.com/oembed`: loads the title of videos you added as your own list. Sent: the video URL.
* `https://www.youtube.com/feeds/videos.xml?user=…`: used only when you enter an old channel link with /user/, to find its channel ID once. Sent: the user name.
* `https://i.ytimg.com`: downloads video thumbnails to your uploads folder (unless “Serve thumbnails from this website” is turned off). Sent: the video ID.

These requests come from your server and contain no data about your visitors. If WP-Cron is disabled and a refresh is overdue, a page view starts wp-cron.php once in the background, which is a request from your site to itself. The admin area also asks your own site, at most once a day, which referrer rule it sends, and Help & status checks at most twice a day whether the site can reach itself. Both are requests from your site to itself; nothing goes to other servers.

**From your visitors’ browsers:**

* `https://www.youtube-nocookie.com`: the YouTube player, loaded only after a visitor clicks play. YouTube receives the visitor’s IP address and browser data.
* `https://i.ytimg.com`: thumbnails are loaded directly from YouTube, but only if you turn off “Serve thumbnails from this website”.

**In the admin area only:** the live preview and the gallery overview may load thumbnails directly from `https://i.ytimg.com` while local copies do not exist yet. Visitors are not affected.

YouTube Terms of Service: https://www.youtube.com/t/terms
Google Privacy Policy: https://policies.google.com/privacy

**Devenzi: feedback**

* What it is for: the "Feedback" button in the studio and on the Screenroom admin pages, and the short question when an administrator deactivates Screenroom on the plugins screen (it can be skipped).
* What is sent and when: only when you press "Send" or "Send and deactivate", from your server: your text, the reason you picked, your e-mail if you entered one, the Screenroom and WordPress versions, your admin language, the screen and your browser. Not your site address or user name. "Skip and deactivate" sends nothing.
* Server: devenzi.com · Provider: Devenzi (the developer of this plugin) · https://devenzi.com/
* Privacy policy: https://devenzi.com/privacy.html · Imprint: https://devenzi.com/imprint.html

== Screenshots ==

1. YouTube videos in a slider, with swipe, arrows and page dots. Visitors play each YouTube video right on your page; the thumbnails come from your own website.
2. Player with playlist: one large player with a soft ambient glow, the other videos beside it.
3. Grid with a large lead video; videos open in a lightbox that grows from the card.
4. The studio: the real gallery in the middle, its videos on the left and its design on the right.
5. Switch between six layouts with one click: slider, player with playlist, grid, Shorts wall, compact list and single video.
6. The overview: your galleries, how many videos they show, where they are used and what needs attention.
7. Privacy: how the data flows, the privacy check and a ready-to-paste text for your privacy policy.

== Changelog ==

= 2.10.9 =
* The plugin is now called “Screenroom – YouTube Gallery & Video Slider for Channels, Playlists & Shorts”. Nothing else changes.
* Moving in from Embed Plus for YouTube: its channels and playlists are listed by their names from YouTube instead of their IDs, and once imported by the name of their gallery.

= 2.10.8 =
* Once a gallery is live, the overview greets you with a small video window instead of the three first steps; it also asks for a review at the top of the page, a week after the gallery went onto a published page.

= 2.10.7 =
* Pro: the “Search field” switch of a tabs gallery gives every tab its own search.
* Pro: tabs can be moved up and down in the studio to change their order.
* Pro: tabs stay in one row and can be swiped when they do not fit, instead of wrapping into a block on phones. The bar behind them can have a soft background or none.
* Pro: “Show more” can start with 3 videos.

= 2.10.6 =
* Studio: the name in the shortcode can be changed under “Add to a page”. Pages, blocks and tabs that use the old name keep working.
* Pro: a playlist with more than 200 videos shows its 200 newest additions instead of the first 200 – good for playlists that keep growing. Shorter playlists stay as they are.
* Studio: the Shorts wall says at “Image format” that it is always portrait, with a button to switch to the grid for 16:9. Layouts with a fixed format (Bento, Spotlight, Stories) no longer show a format switch that does nothing.
* Feedback: sending without an e-mail address asks once whether you would like an answer.

= 2.10.5 =
* Player with playlist: new choice “Grid below” – all videos in rows of three below the player, two on phones. With Pro, “Show more” works there too.
* Player with the list beside it: the list fades out at the bottom where more videos follow; the current video is marked with a ring instead of a coloured area. Pro: the call-to-action button sits under the player, level with the title, instead of floating in the middle.
* Pro: “Only public videos” for galleries that load via the YouTube API – unlisted videos in a playlist wait until they are public on YouTube.
* Grid: the large first video ends level with the two small ones beside it – its picture stays whole, a blurred copy fills the edges.
* Shorts wall: when the videos do not fill a row, they sit centered instead of on the left.
* Pro tab: Style worlds, Aura, Video pages, Moments and Links below each video show a preview too.

= 2.10.4 =
* Fixed: since 2.10.1, a gallery with videos added by hand on top of a channel or playlist showed more videos than before – “Number of videos” now counts the channel or playlist only. Galleries set up before get a number that shows what they showed before; where the videos added by hand filled every place, the gallery is set to “Own selection” (the channel or playlist stays saved).
* Grid: three columns again with medium and large cards, as before 2.10.2. Small cards take as many columns as fit.

= 2.10.3 =
* Galleries: the list of pages a gallery is on opens over its card; the other cards keep their size.
* Studio: while designing, the preview holds still under the mouse – no hover effects or Aura light; “Try it” shows them.
* Studio: “Try it” shows the gallery as wide as the text, wide or across the full width – as the block’s alignment sets it on the page.
* Studio: a second click on the chosen hover effect switches it off.
* Studio: a popup for a part taller than the view (a long gallery) opens in sight, near where it was clicked.
* Studio: the play button tiles keep one neutral look, so they are always found the same; the sketch of a card shows the button as it is now – color, icon, material and shape.
* Studio: the color picker has a “Cancel” button that puts back the colors as they were when it opened – also after “Use for all parts”, which now has an “Undo” of its own right beside its message.
* Fixed: after undo or redo in the studio, the color fields and the play button tiles showed the colors from before.
* Studio: the popup of a video keeps to that video; what every card shows is set on the right, under “What is shown”, one click away.
* Lightbox: a note or the end card below a portrait video is as wide as the player.
* Pro: the links of a video show in the lightbox too – for Shorts, Stories and cards too small to play in.
* Pro: the arrows of Stories and chapters are plain chevrons in the text color, beside the row instead of on it – easy to see on dark galleries too.
* Pro: Coverflow shows the links of the video in front only; the cards behind no longer stack their buttons.
* Pro: Coverflow follows the card size again – small, medium or large.
* Pro: Aura is a soft light along the edge of the video, in which the softened colors of the picture (or yours) slowly travel round – it stays at the video, covers nothing and comes on at once, without the swarm of lights before. A playing video has no hover light.
* Pro: “Aura in your colors” has a color field of its own; a gradient gives the light two colors.
* Pro: Room light stays inside the gallery’s box and is quieter.
* Pro: Coverflow – moving on while a video plays starts the video now in the middle. Sliders stop a video pushed out of view.

= 2.10.2 =
* Wide pages: a gallery is at most 1,600 px wide and centred. The grid keeps at least three columns with the large first video, and shows more columns when there is room, so the cards keep their size.
* Grid: the large first video keeps its picture uncut in 16:9; the start of its description fills the room beside the small cards.
* Play in place: a card too small for the YouTube player plays large in its row, on the page, instead of in the lightbox.
* Fixed: opening the lightbox no longer makes the gallery behind it jump.
* Slider with many videos: a bar with “3 / 41” instead of dozens of dots. A gallery at the edge of the page no longer adds a horizontal scrollbar.
* Sliders can be dragged with the mouse, as with a finger on a phone: a hard push glides on through the videos and comes to rest on one. Dragging no longer selects text.
* Grid and list: the large video opens and closes smoothly, also with hundreds of videos, while the page glides along; its picture no longer loads anew. Stepping on with its arrows keeps them under the mouse, also when the next video sits in another row.
* Player with playlist: a video without description no longer shortens the list beside it.
* The “Subscribe” button sits at the top right of grid, Shorts wall and compact list (there beside the order buttons) instead of below a long gallery. Fixed: Stories, Bento and the testimonial wall showed no “Subscribe” button.
* Galleries: “On 2 pages” unfolds to the pages that show the gallery, each with a link to view or edit it.
* Pro: Coverflow in a new shape – the videos beside the middle one turn towards it and line up behind each other. The arrow keys move on one video at a time, and the video in the middle stays there when the window changes size.
* Pro: chapters without a scrollbar, with arrows at both ends. The running chapter fills up as it plays and comes into view; a click inside it winds the video on to that point.
* Pro: Stories can be dragged with the mouse and have arrows at both ends.
* Pro: Bento – the large player below a wide tile shows in full, with its title and arrows.
* Pro: Spotlight glows in calmer colours, taken from the middle of the picture.
* Pro: buttons below narrow cards stay on one line.
* Pro: in the block editor, galleries show with their Pro look (buttons, links, layouts) as on the page.
* Block editor: galleries start up there as on the page – sliders, Coverflow and chapters move instead of standing still.
* Faster thumbnails for large new galleries: the background download now takes as many as fit into 20 seconds per run instead of 25 videos, so a gallery of 200 videos shows its pictures within a few minutes.
* Pro: the links below each video can have a color of their own, and their corners follow the style of the gallery – round, slightly rounded or square.
* Pro: the YouTube API key is saved and checked without reloading the page; the answer shows right below the field.
* Pro: the playlists of your channel are offered in the studio also when your galleries only show playlists.

= 2.10.1 =
* Pro: links below each video – to the matching article, product or booking page. Screenroom links each video to the post or page of your site that contains it, or you enter up to three links per video. As text links or buttons, below the cards and below the player; the first one can also show when the video ends.
* New: "Sources" under "Videos" – every channel and playlist your galleries load, with how many videos each one brought, how many came in the last 30 days, the newest video and the last check. One click shows its videos or starts a new gallery from it. A new gallery offers these sources too, so a channel you use already takes one click instead of its link.
* Pro: with a YouTube API key, the playlists of your channels show in the studio to pick – no need to copy their links from YouTube.
* Fixed: with "Serve thumbnails from this website" switched off, galleries showed the copies saved before instead of the current pictures from YouTube. Switched on, the copies are now checked against YouTube once a day, so a new picture arrives within a day; an unchanged one is not downloaded again.
* Fixed: single videos no longer take the place of the videos of a channel or playlist. “Number of videos” now counts the videos of the source, and the single videos come on top – the 15 newest of your channel plus the older ones you added.
* Fixed: in the studio, the heads of the “Videos” and “Design” panels could slide out of view after a jump to a setting.

= 2.10.0 =
Move in from another YouTube plugin, and a color for every part.
* New: Screenroom finds the feeds of “Feeds for YouTube” and the playlists and channels of “Embed Plus for YouTube” on your site and makes galleries of them, with their name, layout and number of videos. You find it under Settings → “Move in from another plugin”. Nothing in the other plugin changes.
* Your pages need no change: once the other plugin is deactivated, Screenroom answers its shortcodes and blocks with the imported galleries, and shows single videos in their place.
* The overview says when galleries of another plugin are waiting.
* New: the play button, the arrows, the “New” badge, the mark of the current video and the subscribe button each have a color of their own – one color or a gradient at any angle, picked right where you set the part up. Your galleries look the same as before.
* The play button: material (solid or glass) and color are two choices now, and its icon can have a color of its own.
* The design panel of the studio has a new order: one place per topic, a labelled sketch of a card that leads to each setting, and settings a layout does not use are left out. After the update a short note in the studio says so, once.
* “On click” shows its ways of opening a video with a small picture each.
* Lightbox: the frame stays black while the player loads, instead of showing the enlarged preview image.
* Player with playlist: switching to another video no longer flashes the play button in between.
* Changed: the play button keeps its color on hover. Until now a glass or white button took the accent color.

= 2.9.2 =
* When you deactivate Screenroom, each reason now offers a few buttons to click – several can be picked, and the text field stays optional. One click tells us more than an empty field.

= 2.9.1 =
A clearer start, and the shortcode in plain sight.
* After activating, Screenroom opens its welcome page, and “Let’s go” starts the step-by-step guide for your first gallery too. Until now the first gallery opened the full studio.
* The shortcode of a gallery is visible on its card and at the top of the studio. One click copies it, and a note says where it goes: a “Shortcode” block, Elementor or another page builder.
* Fixed: a gallery that has no videos yet no longer shows a source as chosen.
* Back from the editor, the studio shows the new page under “Used on” right away.

= 2.9.0 =
One clear source per gallery, single videos on top, and a studio that answers at once.
* New: add single videos to a channel or playlist – an older video the channel no longer lists, or one from another channel. They come first and count towards the number of videos.
* The source is one line now: the studio shows the source the gallery uses, and “Change” brings the three choices back. No more wondering which one counts.
* “Show the description” now counts in the compact list too. Lists you already have keep it switched on.
* Faster studio: a switch like “Show dates” saves at once instead of waiting for thumbnails, and the play buttons no longer turn into spinners while the preview reloads.
* The Design tab names the galleries a change reaches and says how many keep a style of their own.
* “New galleries start with” is folded away and says that it only applies to galleries you create from now on.
* Block editor: a pasted shortcode becomes the Screenroom block, and the block can be aligned left or right so text flows around it.
* Deactivating: “I’m just pausing it” instead of “Only for a moment”.

= 2.8.0 =
A calmer studio: the basics in view, the fine-tuning folded away.
* Layout, style and color now sit together at the top of the design panel – the three choices that change the most.
* Rarely changed settings wait under “More …”: order and Shorts, the slider’s arrows, the playback switches, the filter. A closed “More …” says what is chosen inside, and opens by itself where you changed something.
* Sections you can leave as they are carry an “optional” tag.
* “Shared or own style” is no longer a question up front: change the style and the gallery gets its own; one line says which it uses and brings the shared style back.
* “Slider moves on by itself” and the glow behind the player moved to “Playback”, where they belong.

= 2.7.0 =
Step by step to your first gallery, a clearer name and a calmer look.
* New: a new gallery starts step by step – your YouTube link, then layout, style and color, then onto a page. The panels with all other settings wait until you click “Show all settings” or “Done”.
* The plugin is now called “Screenroom – YouTube Video Gallery & Slider”, so it is clear at first sight that it shows YouTube videos. Nothing else changes.
* When you deactivate Screenroom and pick a reason, the optional text field asks a matching question, for example “Which feature were you looking for?”. Pro asks the same in its deactivation form.
* Each hover effect tile shows its effect at rest: zoom, drift, shine, lift, aura and room light are told apart at a glance.
* Buttons and switches follow the new Devenzi style: a night-blue main button, a clear edge on the other buttons, green switches. Nothing jumps on hover any more. Buttons use the plugin’s own font in Safari too.
* The small pictures in the design tiles are grey-blue instead of lilac, so the tiles no longer compete with your preview. Tiles for the accent color show the color of your gallery.
* Pro: the style world “Glass” is now called “Frosted”, so “Glass” only means the glass look of arrows and the play button. Your galleries keep their style.

= 2.6.0 =
Easier to start, calmer to design, and new looks for Pro.
* New: pin videos to the top of a gallery. Click a video in the studio preview and choose “Pin to the top”.
* “Add to a page” now creates a draft page with the gallery in one click and opens it in the editor.
* The design panel shows less at once: rarely changed settings wait under “More”, and stay open where you changed them. Settings → Your settings → “Show every design option” opens all of them.
* “Try it” in the studio is as wide as the content of your theme, so it shows as many videos side by side as your page.
* A card smaller than YouTube’s minimum player size (200 × 200 px) plays its video in the lightbox. On phones the lightbox uses the full width.
* A channel link with an @name now says right away that Screenroom needs the channel ID, and shows where to find it.
* A new gallery takes the name of its channel or playlist. The gallery list shows the channel name instead of its ID.
* Undo for pinning and hiding a video. After deleting a gallery, the count and “Recently deleted” update at once.
* New: a “Feedback” button in the studio and on the admin pages, and a short, skippable question when you deactivate Screenroom. Nothing is sent unless you press “Send”.
* Pro: the style worlds Film reel and Polaroid, and the hover effects Room light and Aura in your colors. Every Pro option now carries the Pro tag.

= 2.5.0 =
A big update: nothing on top of the YouTube player any more, a color gradient for everyone and five new Pro features.
* The “Up next” card now appears below the player instead of on it, as YouTube’s rules ask. With the title on the image, the title steps aside while a video plays in its card.
* The next video starts by itself only while the player is in view and the browser tab is open.
* New: a color gradient. A second color turns the play button, buttons and badges into a gradient, in the direction you choose.
* Pro: Moments. At a set second, a note, a button, a coupon or a form appears below the video. Visitors can close it.
* Pro: video pages. Every video can get a page of its own that Google can find, with the player, chapters and description. Off until you switch it on.
* Pro: the style worlds Neon, Glass, Editorial and Retro TV, and the Aura hover effect, where each video glows in its own colors.
* Pro: the statistics show how far visitors watch each video and what they click.
* Pro: the end card also sits below the player, the close button of the mini player has a strip of its own, stories move on only while the tab is open, and the video SEO data no longer contains a wrong content URL.

= 2.4.2 =
A smoother studio and a first tap that does something on phones.
* Phones that block a video with sound after the tap (Safari on iPhone above all) now start it muted instead of waiting for a second tap; YouTube offers to turn the sound on.
* “Own selection” is a list now: paste a link and press Enter, drag or use the arrow keys to sort, remove with undo. Sorting by date or views uses what Screenroom knows from your channels and playlists.
* The studio preview keeps the chosen layout with only one or two videos and shows empty slots; “Try it” shows the gallery exactly as on the website.
* Clicking a video in the studio shows a small card with what appears where, actions as cards, and a way to the style settings. “Reset” brings the design, or just one part, back to the defaults, with undo.
* “Style of this gallery”: the shared style or its own; changing a style option switches to its own style by itself. Colors you pick are remembered under “Your colors”.
* “Colors and shapes” is sorted into colors, cards, play button and motion. The text color is picked like the accent color (or left on “Automatic”), and the hover effects are tiles that play in the preview when you point at them.
* The studio preview is as wide as a website, and “Try it” shows the gallery in a page column like most themes.
* The “Subscribe” button can now be shown for playlists too (off until you switch it on), and its text, symbol, color and shape can be changed per gallery.
* Videos tab: filters in a column (status, type, gallery, source, published, views), counts, sorting, tiles or list, and likes from YouTube.
* Notices of other plugins no longer appear on Screenroom's pages.
* Help & status has guides now: short steps for the most common tasks, a “Show me” button that opens the right place in the studio, and one search for guides and questions.
* Finding the ID of someone else’s channel is explained step by step, with small drawings.

= 2.4.1 =
This release is about not losing work.
* Deleted galleries stay under “Recently deleted” for 30 days and can be restored there.
* Two windows on the same gallery no longer overwrite each other: the studio asks which version to keep. “Done” in the block editor waits until everything is saved.
* A video that was private for a while comes back by itself; an empty answer from YouTube no longer empties a gallery, and pictures that cached pages may still show are kept for a week.
* Names keep “%”, “&” and “<” as typed; imports keep the start times of videos; adding from the library says when a gallery is full.
* The studio's videos column is laid out like the design column, with sections for source, selection and filters.
* Pro: testimonials of videos not shown in the editor are kept, and deleting Pro while the free version is active works.

= 2.4.0 =
* New: set the slider's arrows and progress yourself (left, center, right, far apart or on the pictures); arrows as ring, filled, glass or arrow only, in three sizes; progress as lines, dots, a number (“2 / 8”), a bar or none.
* The studio: click the arrows or the progress to set them right there, and every choice shows the gallery with it while you point at it.
* Choices in the studio and under Design are now small pictures of the result: the play button on a video picture, the arrows and progress as they will look.

= 2.3.4 =
* “Try it” in the studio: the panels make room and the gallery sits on a page of your website (with a browser bar, a head, a heading and a section below), on desktop, tablet and phone, light or dark.

= 2.3.3 =
* The welcome picture of the overview shows the same three videos as the new icon.

= 2.3.2 =
* A new icon: the video in front, the ones before and after it beside it.

= 2.3.1 =
* The plugin now shows its full name, “Screenroom – Video Gallery & Slider for YouTube”. Nothing else changes.

= 2.3.0 =
* Only one video plays at a time: with several galleries on one page, starting a video now pauses the videos of the other galleries too.
* New: lines in “Video links” that are not a YouTube video are named right below the field, instead of being left out silently.
* New name: Video Slider for YouTube is now Screenroom. Galleries, settings, blocks and shortcodes stay as they are; blocks saved with the old name move over by themselves.
* Changed: “Follow the cookie banner” is on for existing websites too. Where a banner has not allowed YouTube, visitors now see the notice before a video plays, even with “Play right away”.
* New: the studio. Each gallery is edited full screen with the real gallery in the middle, videos on the left, design on the right, device and a light or dark website below. Click a part of the gallery to change it or “Try it” as a visitor; undo and redo, keyboard shortcuts, panels you can widen. The block opens it right over the block editor.
* New: a style of its own for a single gallery, besides the design of the whole website.
* New layouts: Shorts wall and compact list. Player with playlist: the list also below the player, and a cinema mode. Grids can open a video large right below its row.
* Videos in the order you choose (newest, oldest, A–Z, most viewed, random); start time per video, subtitles on, start muted; the description below the player and on the cards.
* Smoother playback: soft transitions, a lightbox that grows from the card, an “Up next” card with a countdown, swipe and keyboard in every layout, an endless slider, hover effects “Drift” and “Shine”.
* Follows your cookie banner: Borlabs Cookie, Complianz, Real Cookie Banner, CookieYes, Cookiebot, Usercentrics and Klaro are asked at the moment of the click.
* New tabs: Overview (what needs attention), Videos (every loaded video: search, hide everywhere, make a gallery from a selection) and Settings (refresh interval, defaults for new galleries, editors may edit galleries, export and import). Gallery cards show the real gallery in small.
* No more grey boxes: saving a gallery copies the thumbnails it shows first right away, and the background loads the rest until all are there.
* Pages that show a changed gallery leave the page cache (WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, SiteGround Optimizer, Elementor).
* A channel’s @name in the studio or the shortcode now explains how to find the channel ID, instead of “no videos found”.
* Help & status: “Copy diagnostics” for the support forum, help for YouTube’s “Error 153”; a clear message for private playlists, right under the field.
* A studio tab left open overnight keeps saving (it fetches a fresh security token), and a change made just before closing the page is still saved.
* Without WP-Cron, an overdue refresh starts wp-cron.php instead of an own background request.
* Pro: smart galleries, stories, bento, spotlight and testimonial layouts, shelf and search, live streams first, chapters and course mode, “Show more”, end card with a call to action, a free trial. When Pro ends, paid galleries stay as built and a trial falls back to the free version.

= 2.2.0 =
* Settings save themselves, with “Undo”; a gallery saves without reloading the page, also with Ctrl+S; deleting a gallery can be undone.
* Saving a gallery no longer waits for YouTube: videos and thumbnails load in the background.
* Channels are entered by their ID; YouTube's web pages are never read. Old /user/ links still work.
* “Used on” is kept up to date page by page instead of searching all posts.
* New switch: remove all data when the plugin is deleted (off by default); multisite aware.
* A slider that moves by itself has a pause button; video titles are headings for screen readers; better contrast.
* New admin look; all names in the code now carry the prefix devenzi_video. Settings, blocks and the shortcode [vsfy_videos] of 2.1 move over by themselves.

= 2.1.0 =
* Initial release.
* Guided gallery editor with live preview, design options with four styles, privacy check, help and status page.
* Sources: channel, playlist or your own list of videos; hide single videos or filter by title.
* Layouts: slider, player with playlist, grid, single video; lightbox, ambient glow, next video plays automatically.
* View counts and “New” badge.
* Play button with three colors, four shapes and four triangle styles.
* Local thumbnails and optional notice before playing.
* Block for the block editor.
* Imports settings from “NR Video Slider” and videos from “Video Slider Rich”; their shortcodes keep working.
* Works without WP-Cron: refreshes itself in the background when WP-Cron is disabled.
* If YouTube does not answer when a new gallery is first loaded, it tries again after 5, 15 and 30 minutes instead of waiting an hour.

== Upgrade Notice ==

= 2.10.9 =
New plugin name; channels and playlists from Embed Plus for YouTube are listed by their names.

= 2.10.8 =
Once a gallery is live, the overview shows a small video window in place of the first steps.

= 2.10.7 =
Pro tabs: search in every tab, order with arrows, one swipeable row on phones; “Show more” can start with 3 videos.

= 2.10.6 =
The name in the shortcode can be changed without breaking pages; long playlists show their newest videos.

= 2.10.5 =
The player can show its list as a grid below, and the list beside it looks tidier; a Shorts wall with only a few videos sits centered.

= 2.10.4 =
Galleries with videos added by hand show the same videos as before 2.10.1 again; the grid has three columns again.

= 2.10.3 =
Pro: links such as "Read the review" also in the lightbox and in Stories.

= 2.10.2 =
Wide pages, sliders to drag, a softer large player; Pro: a new Coverflow, chapters that follow the video, link colors.

= 2.10.1 =
Single videos added to a channel or playlist now come on top of its videos instead of replacing them.

= 2.10.0 =
Move in from “Feeds for YouTube” or “Embed Plus for YouTube”. Every part gets a color of its own, and the design panel has a new order. Your galleries look the same as before.

= 2.9.2 =
A quicker question when deactivating: buttons to click instead of only a text field.

= 2.9.1 =
A clearer start for new galleries, the shortcode in plain sight, and a fix for galleries without videos.

= 2.9.0 =
Single videos on top of a channel or playlist, one clear source per gallery, a faster studio.

= 2.8.0 =
A calmer studio: layout, style and color together, the fine-tuning folded away.

= 2.7.0 =
New galleries start step by step: link, look, page. Plus a clearer name and a calmer admin.

= 2.6.0 =
Pin videos, put a gallery on a new page in one click, and a calmer design panel. Small cards play in the lightbox, as YouTube’s minimum player size asks.

= 2.5.0 =
Cards after a video now appear below the player, as YouTube’s rules ask. New: a color gradient. Pro adds moments, video pages, style worlds, Aura and viewing statistics.

= 2.4.2 =
Phones start a video on the first tap, a list for your own selection, filters on the Videos tab, reset buttons in the studio and guides under Help. Your galleries look as before.

= 2.4.1 =
Keeps your work safe: a trash for galleries, a question instead of overwriting from a second window, and fixes for feeds and pictures.

= 2.4.0 =
Set the slider's arrows and progress, and choose looks from pictures in the studio. Your galleries look as before until you change them.

= 2.3.4 =
“Try it” shows the gallery on a page of your website.

= 2.3.3 =
A new welcome picture. Nothing else changes.

= 2.3.2 =
A new icon. Nothing else changes.

= 2.3.1 =
The full plugin name. Nothing else changes.

= 2.3.0 =
The new full-screen studio, a style per gallery, more layouts and playback options. Thumbnails load when you save, page caches follow your galleries. Video Slider for YouTube is now called Screenroom. Your galleries stay as they are.

= 2.2.0 =
Saving without reloading, channels by ID, a switch for removing data on delete. Your galleries move over by themselves.

= 2.1.0 =
First public release.
