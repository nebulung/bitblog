<?php
ini_set('display_errors', '0');
require_once __DIR__ . '/Parsedown.php';

// Configuration lives in config.php so updating this script never
// clobbers your settings. Defaults below apply if it is missing.
$postsPerPage = 5;
$blogName = "My Blog";
$blogDescription = "A blog about nothing";
$blogFavicon = "favicon.ico";
$blogUrl = "";        // e.g. "https://example.com"; worked out per request if empty
$blogImage = "";      // image for link previews when a post has none
$timezone = "";       // e.g. "Europe/London"; the server's own if empty
$allowHtml = false;   // true only if you are the sole, trusted author
$theme = "default";   // folder under themes/
if (is_file(__DIR__ . '/config.php')) {
    require __DIR__ . '/config.php';
}
if ($timezone !== '') { date_default_timezone_set($timezone); }
$postsDir = __DIR__ . '/posts/';
$pagesDir = __DIR__ . '/pages/';
$themeDir = __DIR__ . '/themes/' . basename($theme) . '/';
if (!is_file($themeDir . 'header.php')) { $themeDir = __DIR__ . '/themes/default/'; }
$parsedown = new Parsedown();
$parsedown->setSafeMode(!$allowHtml);

// Security headers. The nonce permits only this page's inline search script.
$cspNonce = base64_encode(random_bytes(16));
header("Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'; img-src 'self' data: https:; object-src 'none'; script-src 'nonce-{$cspNonce}'; style-src 'self'");
header('Permissions-Policy: camera=(), geolocation=(), microphone=()');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Reads every Markdown file in a folder, leaving out drafts.
function readMarkdownDir($dir) {
    $entries = [];
    $files = glob($dir . '*.md') ?: [];
    
    $dirReal = realpath($dir);
    foreach ($files as $file) {
        // Skip symlinks and anything resolving outside the folder,
        // and cap file size so one huge post cannot exhaust memory.
        if (is_link($file)) continue;
        $real = realpath($file);
        if ($real === false || $dirReal === false || strpos($real, $dirReal) !== 0) continue;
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
        
        // Anything but a clear "no" hides the file, so a typo never publishes a draft
        $draft = strtolower(array_change_key_case($frontMatter)['draft'] ?? '');
        if (!in_array($draft, ['', 'false', 'no', 'off', '0'], true)) continue;

        $entries[] = ['slug' => $slug, 'meta' => $frontMatter, 'content' => $content];
    }
    return $entries;
}

function getPosts() {
    global $postsDir;
    $posts = [];
    foreach (readMarkdownDir($postsDir) as $entry) {
        $frontMatter = $entry['meta'];

        // Validate required fields
        if (!isset($frontMatter['title']) || !isset($frontMatter['date'])) {
            continue;
        }
        
        $timestamp = strtotime($frontMatter['date']);
        // Posts dated in the future stay hidden until that date and time
        if ($timestamp === false || $timestamp > time()) {
            continue;
        }

        $posts[] = [
            'title' => $frontMatter['title'],
            'date' => date('F j, Y', $timestamp),
            'timestamp' => $timestamp,
            'content' => $entry['content'], // keeps <!--more-->; themes cut the excerpt there
            'slug' => $entry['slug'],
            'image' => $frontMatter['image'] ?? '',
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

// Static pages such as About: a title and content, no date or tags.
function getPages() {
    global $pagesDir;
    $pages = [];
    foreach (readMarkdownDir($pagesDir) as $entry) {
        if (!isset($entry['meta']['title'])) continue;
        $pages[] = [
            'title' => $entry['meta']['title'],
            'content' => $entry['content'],
            'slug' => $entry['slug'],
            'image' => $entry['meta']['image'] ?? '',
            'order' => (int) ($entry['meta']['order'] ?? PHP_INT_MAX)
        ];
    }
    // Numbered pages first, then the rest by title
    usort($pages, function($a, $b) {
        return [$a['order'], $a['title']] <=> [$b['order'], $b['title']];
    });
    return $pages;
}

function lowercase($text) {
    return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
}

// Plain-text summary of a post for meta tags, at most 160 characters.
function describePost($post) {
    global $parsedown;
    $html = $parsedown->text(str_replace('<!--more-->', '', $post['content']));
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
    $text = trim(preg_replace('/\s+/', ' ', $text));
    // The u flag cuts between characters, never inside one
    return preg_match('/^.{0,160}/us', $text, $m) ? trim($m[0]) : '';
}

// Full address of an image named in front matter or config, or '' if unusable.
function imageUrl($image) {
    global $blogUrl;
    $image = str_replace(' ', '%20', trim($image));
    if ($image === '' || preg_match('#^https?://#i', $image)) return $image;
    if (strpos($image, '//') === 0) return 'https:' . $image;
    if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $image)) return '';
    // A leading slash means the top of the site, not the blog's own folder
    if ($image[0] === '/') return preg_replace('#^(https?://[^/]+).*#i', '$1', $blogUrl) . $image;
    return $blogUrl . '/' . preg_replace('#^\./#', '', $image);
}

// Blog address taken from the request, used when $blogUrl is not set.
function detectBlogUrl() {
    $host = 'localhost';
    foreach (['HTTP_HOST', 'SERVER_NAME'] as $key) {
        $value = $_SERVER[$key] ?? '';
        if (preg_match('/^([a-z0-9.-]+|\[[0-9a-f:.]+\])(:[0-9]+)?$/iD', $value)) {
            $host = $value;
            break;
        }
    }
    $https = !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off';
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = str_replace('%2F', '/', rawurlencode(rtrim($dir, '/.')));
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

$blogUrl = rtrim($blogUrl !== '' ? $blogUrl : detectBlogUrl(), '/');

// Handle current page
$page = isset($_GET['page']) && is_string($_GET['page'])
    ? max(1, intval($_GET['page']))
    : 1;
$searchQuery = isset($_GET['s']) && is_string($_GET['s'])
    ? trim(substr($_GET['s'], 0, 200))
    : null;
$selectedPost = isset($_GET['post']) && is_string($_GET['post']) && $_GET['post'] !== ''
    ? basename($_GET['post'])
    : null;

$selectedPage = $selectedPost === null && isset($_GET['p']) && is_string($_GET['p']) && $_GET['p'] !== ''
    ? basename($_GET['p'])
    : null;

// Get posts or search results
// $sitePosts is every published post; $allPosts is narrowed by search and tag
$sitePosts = getPosts();
$allPosts = $sitePosts;
$sitePages = getPages();
$currentPost = null;
$olderPost = null; // neighbours of $currentPost, for the previous/next links
$newerPost = null;
$staticPage = null;
if ($selectedPost !== null) {
    foreach ($sitePosts as $i => $post) {
        if ($post['slug'] !== $selectedPost) continue;
        $currentPost = $post;
        $newerPost = $sitePosts[$i - 1] ?? null;
        $olderPost = $sitePosts[$i + 1] ?? null;
    }
    if ($currentPost === null) http_response_code(404);
}
if ($selectedPage !== null) {
    foreach ($sitePages as $sitePage) {
        if ($sitePage['slug'] === $selectedPage) $staticPage = $sitePage;
    }
    if ($staticPage === null) http_response_code(404);
}
if ($searchQuery) {
    $keywords = preg_split('/\s+/', $searchQuery);
    $allPosts = array_filter($allPosts, function($post) use ($keywords) {
        $text = lowercase($post['title'] . ' ' . implode(' ', $post['tags']) . ' ' . $post['content']);
        foreach ($keywords as $keyword) {
            if (strpos($text, lowercase($keyword)) === false) return false;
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
    $base = $blogUrl;
    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    echo '<url><loc>' . htmlspecialchars($base . '/', ENT_XML1, 'UTF-8') . '</loc></url>';
    foreach ($allPosts as $post) {
        echo '<url><loc>' . htmlspecialchars($base . '/?post=' . urlencode($post['slug']), ENT_XML1, 'UTF-8') . '</loc>';
        echo '<lastmod>' . date('Y-m-d', $post['timestamp']) . '</lastmod></url>';
    }
    foreach ($sitePages as $sitePage) {
        echo '<url><loc>' . htmlspecialchars($base . '/?p=' . urlencode($sitePage['slug']), ENT_XML1, 'UTF-8') . '</loc></url>';
    }
    echo '</urlset>';
    exit;
}

// RSS feed: ?feed=rss
if (isset($_GET['feed']) && $_GET['feed'] === 'rss') {
    $base = $blogUrl;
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
        echo '<description><![CDATA[' . str_replace(']]>', ']]&gt;', $parsedown->text(str_replace('<!--more-->', '', $post['content']))) . ']]></description>';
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
$showPagination = $selectedPost === null && $selectedPage === null && !isset($_GET['archive']);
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

// Values for the page head
$pageTitle = $blogName;
$pageDesc = $blogDescription;
$pageUrl = $blogUrl . '/';
if ($currentPost !== null) {
    $pageTitle = $currentPost['title'] . ' — ' . $blogName;
    $pageDesc = describePost($currentPost) ?: $blogDescription;
    $pageUrl = $blogUrl . '/?post=' . urlencode($currentPost['slug']);
} elseif ($staticPage !== null) {
    $pageTitle = $staticPage['title'] . ' — ' . $blogName;
    $pageDesc = describePost($staticPage) ?: $blogDescription;
    $pageUrl = $blogUrl . '/?p=' . urlencode($staticPage['slug']);
} elseif ($selectedPost !== null || $selectedPage !== null) {
    $pageTitle = 'Not found — ' . $blogName;
}
$pageImage = imageUrl(($currentPost ?? $staticPage)['image'] ?? '') ?: imageUrl($blogImage);
// Link the favicon only if it is there; URLs and absolute paths are trusted
$showFavicon = $blogFavicon !== ''
    && (preg_match('#^(/|https?:|data:)#i', $blogFavicon) || is_file(__DIR__ . '/' . $blogFavicon));

function showMessage($title, $text) {
    echo '<div class="post"><div class="post-title"><h2>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h2></div>';
    echo '<div class="post-content"><p>' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p><a href="./">← Back</a></p></div></div>';
}

// ---- Render -----------------------------------------------------
// Templates are plain PHP in themes/<name>/: header.php, post.php,
// archive.php, footer.php and, optionally, page.php for static pages
// (the default theme's is used otherwise). Variables available to them are documented
// at the top of each template file.
require $themeDir . 'header.php';
if (isset($_GET['archive'])) {
    require $themeDir . 'archive.php';
} elseif ($currentPost !== null) {
    $post = $currentPost;
    $single = true;
    require $themeDir . 'post.php';
} elseif ($selectedPost !== null) {
    showMessage('Post not found', 'There is no post at this address.');
} elseif ($staticPage !== null) {
    require is_file($themeDir . 'page.php') ? $themeDir . 'page.php' : __DIR__ . '/themes/default/page.php';
} elseif ($selectedPage !== null) {
    showMessage('Page not found', 'There is no page at this address.');
} elseif (!$posts && ($searchQuery || $selectedTag)) {
    showMessage('No posts found', 'Nothing matches ' . ($searchQuery ? '“' . $searchQuery . '”' : 'the tag “' . $selectedTag . '”') . '.');
} elseif (!$posts) {
    showMessage('No posts yet', 'Check back soon.');
} else {
    $single = false;
    foreach ($posts as $post) {
        require $themeDir . 'post.php';
    }
}
require $themeDir . 'footer.php';
