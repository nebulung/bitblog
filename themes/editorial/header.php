<?php
// Page head + masthead. Variables: $blogName,
// $blogDescription, $blogUrl, $blogFavicon, $showFavicon, $selectedPost,
// $allPosts, $searchQuery, $theme,
// $pageTitle, $pageDesc, $pageUrl, $currentPost (null unless showing a post),
// $pageImage ('' if none), $sitePages (static pages for the menu).
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($pageDesc, ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="themes/<?= htmlspecialchars(basename($theme), ENT_QUOTES, 'UTF-8') ?>/style.css">
    <link rel="canonical" href="<?= htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($pageDesc, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:type" content="<?= $currentPost ? 'article' : 'website' ?>">
    <meta property="og:url" content="<?= htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($pageImage !== ''): ?><meta property="og:image" content="<?= htmlspecialchars($pageImage, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:card" content="summary_large_image"><?php endif; ?>

    <link rel="alternate" type="application/rss+xml" title="<?= htmlspecialchars($blogName, ENT_QUOTES, 'UTF-8') ?>" href="?feed=rss">
    <?php if ($showFavicon): ?><link rel="icon" href="<?= htmlspecialchars($blogFavicon, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
</head>
<body>
    <div class="container">
        <header class="masthead">
          <div class="dateline"><?= date('l, F j, Y') ?></div>
          <h1 class="site-title"><a href="./"><?= htmlspecialchars($blogName, ENT_QUOTES, 'UTF-8') ?></a></h1>
          <div class="tagline"><?= htmlspecialchars($blogDescription, ENT_QUOTES, 'UTF-8') ?></div>
         <nav class="menu-items">
            <a href="./">Home</a>
            <a href="?archive">Archive</a>
            <?php foreach ($sitePages as $p): ?>
            <a href="?p=<?= urlencode($p['slug']) ?>"><?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?></a>
            <?php endforeach; ?>
            <a href="?feed=rss">RSS</a>
            <a href="#" id="search-toggle">Search</a>
            <div class="search-container">
                <form action="" method="get">
                    <input type="text" name="s" class="search-input" aria-label="Search posts" placeholder="Search entries..."
                           value="<?= htmlspecialchars($searchQuery ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </form>
            </div>
        </nav>
        </header>
        <main>
