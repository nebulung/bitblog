<?php
// Page head + masthead. Variables: $blogName,
// $blogDescription, $blogUrl, $blogStyle, $blogFavicon, $selectedPost,
// $allPosts, $searchQuery, $theme.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($blogDescription, ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($blogName, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="themes/<?= htmlspecialchars(basename($theme), ENT_QUOTES, 'UTF-8') ?>/style.css">
    <?php $ogTitle = $blogName; $ogDesc = $blogDescription; $ogUrl = rtrim($blogUrl, '/') . '/';
    if ($selectedPost) { foreach ($allPosts as $p) { if ($p['slug'] === $selectedPost) {
        $ogTitle = $p['title'] . ' — ' . $blogName;
        $ogDesc = trim(substr(strip_tags($p['content']), 0, 160));
        $ogUrl = rtrim($blogUrl, '/') . '/?post=' . urlencode($p['slug']);
    } } } ?>
    <link rel="canonical" href="<?= htmlspecialchars($ogUrl, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:title" content="<?= htmlspecialchars($ogTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($ogDesc, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:type" content="<?= $selectedPost ? 'article' : 'website' ?>">
    <meta property="og:url" content="<?= htmlspecialchars($ogUrl, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="alternate" type="application/rss+xml" title="<?= htmlspecialchars($blogName, ENT_QUOTES, 'UTF-8') ?>" href="?feed=rss">
    <link rel="icon" href="<?= htmlspecialchars($blogFavicon, ENT_QUOTES, 'UTF-8') ?>" type="image/x-icon">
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
            <a href="?feed=rss">RSS</a>
            <a href="#" id="search-toggle">Search</a>
            <div class="search-container">
                <form action="" method="get">
                    <input type="text" name="s" class="search-input" placeholder="Search entries..."
                           value="<?= htmlspecialchars($searchQuery ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </form>
            </div>
        </nav>
        </header>
        <main>
