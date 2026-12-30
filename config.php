<?php
// bitblog configuration. Edit these; index.php reads them if present.

$blogName = "My Bitblog";           // Name of your blog
$blogDescription = "A blog about nothing"; // Description for SEO/RSS
$blogUrl = "";                        // e.g. "https://example.com" (no trailing slash); best set, guessed if empty
$postsPerPage = 5;                    // Posts shown per page
$blogFavicon = "favicon.ico";         // Favicon path; skipped if the file is missing
$blogImage = "";                      // Image for link previews when a post has none, e.g. "images/blog.jpg"
$timezone = "";                       // e.g. "Europe/London"; used for scheduled posts, server's own if empty

// Raw HTML in posts. Leave false unless you are the only author and
// trust every post file completely: with true, HTML/JavaScript in a
// post is rendered as-is.
$allowHtml = false;
$theme = "default";            // folder under themes/: default, midnight or editorial
