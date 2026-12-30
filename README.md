# bitblog

A simple, file-based blog system built with PHP and Markdown.
No database, no admin panel, no build step: drop in the files,
write Markdown posts, done.

![bitblog with the Nostromo theme](screenshot.png)

## Features

- Markdown posts with front matter (title, date, tags)
- Full-text search (titles, tags and content), tag filtering, archive page
- Responsive pagination
- Drafts and scheduled posts
- Previous/next links between posts
- Static pages such as About, added to the menu for you
- RSS feed (`?feed=rss`) and sitemap (`?sitemap`)
- Open Graph / canonical tags and images for link previews
- Hardened by default: Parsedown safe mode, CSP with nonce,
  escaped output, capped inputs, no write paths

## Installation

1. Upload the files to a PHP-enabled server (PHP 7.1+).
   Parsedown is bundled (`Parsedown.php`).
2. Edit `config.php` — blog name, description, URL, posts per page.
3. Create Markdown posts in the `posts/` directory.

`tests/` and `.github/` are for development and need not be uploaded.

`posts/` and `pages/` each hold an `.htaccess` file that stops Apache from
serving the raw `.md` files, which would show drafts to anyone who guesses
a file name. Upload those too (some upload tools hide them). Other servers
ignore `.htaccess`; for nginx, add:

```nginx
location ~ \.md$ { deny all; }
```

## Configuration

All settings live in `config.php`, so updating `index.php`
never clobbers them:

```php
$blogName = "My Blog";
$blogDescription = "A blog about nothing";
$blogUrl = "https://example.com"; // no trailing slash; used for RSS/sitemap links
$postsPerPage = 5;
$blogFavicon = "favicon.ico";
$blogImage = "";         // image for link previews when a post has none
$timezone = "";          // e.g. "Europe/London"; server's own if empty
$allowHtml = false;
$theme = "default";      // default, midnight or editorial
```

Set `$blogUrl` on a live site. If it is empty, bitblog works the address
out from each request, which can be wrong behind a proxy (for example
`http` instead of `https`).

The favicon is only linked if the file exists; bitblog does not ship one.

### Raw HTML in posts

By default, raw HTML in posts is escaped (Parsedown safe mode).
If you are the only author and trust every post file completely,
set `$allowHtml = true;` in `config.php` to render HTML as-is.
Never enable it if anyone else can add posts.

## Post format

Create `.md` files in `posts/` with front matter:

```md
---
title: My First Post
date: 2023-01-01
tags: music, doom
---

Post content in **Markdown**

<!--more-->
Everything after the separator only shows on the post page.
```

Optional front matter:

- `draft: true` hides the post. Delete the line, or set it to `false`,
  to publish.
- `image: images/cat.jpg` is the picture shown when the post is shared.
  Use a path inside the blog folder, or a full `https://` address.
  Without it, `$blogImage` from `config.php` is used. The image is not
  shown in the post itself.

To schedule a post, give it a future date, with a time if you like:
`date: 2027-01-15 09:00`. It stays hidden until then. Set `$timezone` in
`config.php` so the time is yours and not the server's.

## Static pages

Create `.md` files in `pages/` for things like About or Contact:

```md
---
title: About
order: 1
---

Who I am.
```

Each page gets a menu link. No date is needed. `order` is optional: numbered
pages come first, the rest follow by title. `draft` and `image` work as in
posts. `pages/about.md` is a draft to start from. Search and RSS cover posts
only.

## URLs

- `?post=slug` — single post (slug is the filename without `.md`)
- `?p=slug` — static page
- `?tag=name` — posts with a tag
- `?s=words` — search
- `?archive` — archive by month
- `?feed=rss` — RSS feed
- `?sitemap` — XML sitemap

## Tests

```
php tests/run.php
```

This runs the blog on a temporary copy with test posts and checks every
theme. GitHub Actions runs it on each push.
