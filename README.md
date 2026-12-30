# bitblog

A simple, file-based blog system built with PHP and Markdown.
No database, no admin panel, no build step: drop in the files,
write Markdown posts, done.

![bitblog with the Nostromo theme](screenshot.png)

## Features

- Markdown posts with front matter (title, date, tags)
- Full-text search (titles, tags and content), tag filtering, archive page
- Responsive pagination
- RSS feed (`?feed=rss`) and sitemap (`?sitemap`)
- Open Graph / canonical tags for link previews
- Hardened by default: Parsedown safe mode, CSP with nonce,
  escaped output, capped inputs, no write paths

## Installation

1. Upload the files to a PHP-enabled server (PHP 7.1+).
   Parsedown is bundled (`Parsedown.php`).
2. Edit `config.php` — blog name, description, URL, posts per page.
3. Create Markdown posts in the `posts/` directory.

## Configuration

All settings live in `config.php`, so updating `index.php`
never clobbers them:

```php
$blogName = "My Blog";
$blogDescription = "A blog about nothing";
$blogUrl = "https://example.com"; // no trailing slash; used for RSS/sitemap links
$postsPerPage = 5;
$blogFavicon = "favicon.ico";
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

Posts dated in the future stay hidden until that date (server time).

## URLs

- `?post=slug` — single post (slug is the filename without `.md`)
- `?tag=name` — posts with a tag
- `?s=words` — search
- `?archive` — archive by month
- `?feed=rss` — RSS feed
- `?sitemap` — XML sitemap
