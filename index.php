<?php
ini_set('display_errors', '0');
require_once __DIR__ . '/Parsedown.php';

// Configuration lives in config.php so updating this script never
// clobbers your settings. Defaults below apply if it is missing.
$postsPerPage = 5;
$blogName = "My Blog";
$blogDescription = "A blog about nothing";
$blogStyle = "style.css";
$blogFavicon = "favicon.ico";
$blogUrl = "";        // e.g. "https://example.com" — used for RSS links
$allowHtml = false;   // true only if you are the sole, trusted author
if (is_file(__DIR__ . '/config.php')) {
    require __DIR__ . '/config.php';
}
$postsDir = __DIR__ . '/posts/';
$parsedown = new Parsedown();
$parsedown->setSafeMode(!$allowHtml);

// Security headers. The nonce permits only this page's inline search script.
$cspNonce = base64_encode(random_bytes(16));
header("Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'; img-src 'self' data:; object-src 'none'; script-src 'nonce-{$cspNonce}'; style-src 'self'");
header('Permissions-Policy: camera=(), geolocation=(), microphone=()');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

function getPosts() {
    global $postsDir;
    $posts = [];
    $files = glob($postsDir.'*.md');
    
    $postsReal = realpath($postsDir);
    foreach ($files as $file) {
        // Skip symlinks and anything resolving outside the posts directory,
        // and cap file size so one huge post cannot exhaust memory.
        if (is_link($file)) continue;
        $real = realpath($file);
        if ($real === false || $postsReal === false || strpos($real, $postsReal) !== 0) continue;
        if (filesize($file) > 1048576) continue;
        $content = file_get_contents($file);
        if ($content === false) continue;
        $slug = basename($file, '.md');
        
        // Parse front matter
        $frontMatter = [];
        if (preg_match('/^---\s*\n(.*?)\n---\s*\n(.*)/s', $content, $matches)) {
            $frontLines = explode("\n", $matches[1]);
            foreach ($frontLines as $line) {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $key = trim($parts[0]);
                    $value = trim($parts[1]);
                    $frontMatter[$key] = $value;
                }
            }
            $content = $matches[2];
        }
        
        // Validate required fields
        if (!isset($frontMatter['title']) || !isset($frontMatter['date'])) {
            continue;
        }
        
        $timestamp = strtotime($frontMatter['date']);
        if ($timestamp === false) {
            continue;
        }

        $posts[] = [
            'title' => $frontMatter['title'],
            'date' => date('F j, Y', $timestamp),
            'timestamp' => $timestamp,
            'content' => $content,
            'slug' => $slug,
            'tags' => isset($frontMatter['tags'])
                ? array_filter(array_map('trim', explode(',', $frontMatter['tags'])))
                : []
        ];
    }
    
    // Sort by timestamp descending
    usort($posts, function($a, $b) {
        return $b['timestamp'] - $a['timestamp'];
    });
    
    return $posts;
}


// Handle current page
$page = isset($_GET['page']) && is_string($_GET['page'])
    ? max(1, intval($_GET['page']))
    : 1;
$searchQuery = isset($_GET['s']) && is_string($_GET['s'])
    ? trim(substr($_GET['s'], 0, 200))
    : null;
$selectedPost = isset($_GET['post']) && is_string($_GET['post'])
    ? basename($_GET['post'])
    : null;

// Get posts or search results
$allPosts = getPosts();
if ($selectedPost !== null && !in_array($selectedPost, array_column($allPosts, 'slug'), true)) {
    http_response_code(404);
}
if ($searchQuery) {
    $keywords = preg_split('/\s+/', $searchQuery);
    $allPosts = array_filter($allPosts, function($post) use ($keywords) {
        $text = strip_tags(strtolower($post['content']));
        foreach ($keywords as $keyword) {
            if (strpos($text, strtolower($keyword)) === false) return false;
        }
        return true;
    });
}

$selectedTag = isset($_GET['tag']) && is_string($_GET['tag'])
    ? trim(substr($_GET['tag'], 0, 100)) : null;
if ($selectedTag) {
    $allPosts = array_values(array_filter($allPosts, function($post) use ($selectedTag) {
        foreach ($post['tags'] as $t) {
            if (strcasecmp($t, $selectedTag) === 0) return true;
        }
        return false;
    }));
}

// Sitemap: ?sitemap
if (isset($_GET['sitemap'])) {
    $base = rtrim($blogUrl, '/');
    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    echo '<url><loc>' . htmlspecialchars($base . '/', ENT_XML1, 'UTF-8') . '</loc></url>';
    foreach ($allPosts as $post) {
        echo '<url><loc>' . htmlspecialchars($base . '/?post=' . urlencode($post['slug']), ENT_XML1, 'UTF-8') . '</loc>';
        echo '<lastmod>' . date('Y-m-d', $post['timestamp']) . '</lastmod></url>';
    }
    echo '</urlset>';
    exit;
}

// RSS feed: ?feed=rss
if (isset($_GET['feed']) && $_GET['feed'] === 'rss') {
    $base = rtrim($blogUrl, '/');
    header('Content-Type: application/rss+xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<rss version="2.0"><channel>';
    echo '<title>' . htmlspecialchars($blogName, ENT_XML1, 'UTF-8') . '</title>';
    echo '<link>' . htmlspecialchars($base . '/', ENT_XML1, 'UTF-8') . '</link>';
    echo '<description>' . htmlspecialchars($blogDescription, ENT_XML1, 'UTF-8') . '</description>';
    foreach (array_slice($allPosts, 0, 20) as $post) {
        $link = $base . '/?post=' . urlencode($post['slug']);
        echo '<item>';
        echo '<title>' . htmlspecialchars($post['title'], ENT_XML1, 'UTF-8') . '</title>';
        echo '<link>' . htmlspecialchars($link, ENT_XML1, 'UTF-8') . '</link>';
        echo '<guid isPermaLink="true">' . htmlspecialchars($link, ENT_XML1, 'UTF-8') . '</guid>';
        echo '<pubDate>' . date(DATE_RSS, $post['timestamp']) . '</pubDate>';
        echo '<description><![CDATA[' . str_replace(']]>', ']]&gt;', $parsedown->text($post['content'])) . ']]></description>';
        echo '</item>';
    }
    echo '</channel></rss>';
    exit;
}

// Pagination
$totalPosts = count($allPosts);
$totalPages = max(1, (int) ceil($totalPosts / $postsPerPage));
$page = min($page, $totalPages);
$posts = array_slice($allPosts, ($page-1)*$postsPerPage, $postsPerPage);

$currentPage = $page;
$displayPages = [];

if ($totalPages > 0) {
    $displayPages[] = 1; // Always show first page

    $doubleTruncation = ($currentPage > 6) && ($currentPage < $totalPages - 5);

    if ($doubleTruncation) {
        // Add left ellipsis if needed
        if ($currentPage - 2 > 2) {
            $displayPages[] = '...';
        }

        // Add middle pages around current
        for ($i = $currentPage - 2; $i <= $currentPage + 2; $i++) {
            if ($i > 1 && $i < $totalPages) {
                $displayPages[] = $i;
            }
        }

        // Add right ellipsis if needed
        if ($currentPage + 2 < $totalPages - 1) {
            $displayPages[] = '...';
        }
    } else {
        // Single truncation logic
        $middleStart = max(2, $currentPage - 2);
        $middleEnd = min($totalPages - 1, $currentPage + 2);

        if ($middleStart > 2) {
            $displayPages[] = '...';
        }

        for ($i = $middleStart; $i <= $middleEnd; $i++) {
            $displayPages[] = $i;
        }

        if ($middleEnd < $totalPages - 1) {
            $displayPages[] = '...';
        }
    }

    if ($totalPages > 1) {
        $displayPages[] = $totalPages; // Always show last page
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($blogDescription, ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($blogName, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars($blogStyle, ENT_QUOTES, 'UTF-8') ?>">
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
        <header>
         <h1 class="site-title"><a href="/"><?= htmlspecialchars($blogName, ENT_QUOTES, 'UTF-8') ?></a></h1>
         <img src="avatar.png" alt="User Avatar" class="user-avatar">
         <nav class="menu-items">
            <a href="/">Home</a>
            <a href="?archive">Archive</a>
            <a href="#">Contact</a>
            <a href="#" id="search-toggle">Search</a>
            <div class="search-container">
                <form action="" method="get">
                    <input type="text" name="s" class="search-input" placeholder="Search posts..." 
                           value="<?= htmlspecialchars($searchQuery ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </form>
            </div>
        </nav>
        </header>
        <main>
        <?php if (isset($_GET['archive'])): ?>
            <div class="post"><div class="post-title"><h2>Archive</h2></div>
            <?php $lastGroup = null; foreach ($allPosts as $post):
                $group = date('F Y', $post['timestamp']);
                if ($group !== $lastGroup) { if ($lastGroup !== null) echo '</ul>'; echo '<h3>' . htmlspecialchars($group, ENT_QUOTES, 'UTF-8') . '</h3><ul>'; $lastGroup = $group; } ?>
                <li><?= htmlspecialchars($post['date'], ENT_QUOTES, 'UTF-8') ?> — <a href="?post=<?= urlencode($post['slug']) ?>"><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></a></li>
            <?php endforeach; if ($lastGroup !== null) echo '</ul>'; ?>
            </div>
        <?php elseif ($selectedPost): ?>
            <?php foreach ($allPosts as $post): ?>
                <?php if ($post['slug'] === $selectedPost): ?>
                    <div class="post">
                        <div class="post-title"><h2><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></h2></div>
                        <div class="date"><?= $post['date'] ?><?php if (!empty($post['tags'])): ?> · <?php foreach ($post['tags'] as $i => $t): ?><?= $i ? ', ' : '' ?><a href="?tag=<?= urlencode($t) ?>"><?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?></a><?php endforeach; ?><?php endif; ?></div>
                        <div class="post-content">
                            <?= $parsedown->text($post['content']) ?>
                        </div>
                        <a href="/">← Back</a>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php else: ?>
            <?php foreach ($posts as $post): ?>
                <div class="post">
                    <div class="post-title"><h2><a href="?post=<?= urlencode($post['slug']) ?>"><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></a></h2></div>
                    <div class="date"><?= $post['date'] ?><?php if (!empty($post['tags'])): ?> · <?php foreach ($post['tags'] as $i => $t): ?><?= $i ? ', ' : '' ?><a href="?tag=<?= urlencode($t) ?>"><?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?></a><?php endforeach; ?><?php endif; ?></div>
                    <div class="post-content">
    <?php
        $content = $post['content'];
        $excerpt = strpos($content, '<!--more-->') !== false
            ? substr($content, 0, strpos($content, '<!--more-->'))
            : $content;
        echo $parsedown->text($excerpt);
    ?>
    <?php if (strpos($content, '<!--more-->') !== false): ?>
        <a href="?post=<?= urlencode($post['slug']) ?>">Read More</a>
    <?php endif; ?>
</div>
                </div>
            <?php endforeach; ?>
    </main>
    <div class="pagination">
    <?php foreach ($displayPages as $p): ?>
        <?php if ($p === '...'): ?>
            <span class="ellipsis">...</span>
        <?php else: ?>
            <a href="?page=<?= $p ?><?= $searchQuery ? '&s='.urlencode($searchQuery) : '' ?>" 
               <?= $p == $currentPage ? 'class="active" aria-current="page"' : '' ?>>
                <?= $p ?>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
        <?php endif; ?>

        <footer>
        <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($blogName, ENT_QUOTES, 'UTF-8') ?>. All rights reserved.</p>
        </footer>
    </div>
    <script nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>">
        const searchToggle = document.getElementById('search-toggle');
        const searchContainer = document.querySelector('.search-container');
        const searchInput = document.querySelector('.search-input');

        // Toggle search container
        searchToggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            searchContainer.classList.toggle('active');
            if (searchContainer.classList.contains('active')) {
                searchInput.focus();
            }
        });

        // Close search when clicking outside
        document.addEventListener('click', function(e) {
            if (!searchContainer.contains(e.target) && e.target !== searchToggle) {
                searchContainer.classList.remove('active');
            }
        });

        // Prevent closing when clicking inside search container
        searchContainer.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    </script>
</body>
</html>