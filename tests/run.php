<?php
// Checks bitblog end to end: php tests/run.php
// Copies the blog to a temporary folder, adds test posts, serves it with
// PHP's built-in server and looks at the pages in every theme.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$root = dirname(__DIR__);
$work = sys_get_temp_dir() . '/bitblog-test-' . getmypid();
$failed = 0;
$passed = 0;

function check($name, $ok) {
    global $failed, $passed;
    if ($ok) { $passed++; return; }
    $failed++;
    echo "FAIL  $name\n";
}

function copyDir($from, $to) {
    mkdir($to, 0777, true);
    foreach (scandir($from) as $name) {
        if ($name === '.' || $name === '..') continue;
        is_dir("$from/$name") ? copyDir("$from/$name", "$to/$name") : copy("$from/$name", "$to/$name");
    }
}

function removeDir($dir) {
    foreach (scandir($dir) as $name) {
        if ($name === '.' || $name === '..') continue;
        is_dir("$dir/$name") ? removeDir("$dir/$name") : unlink("$dir/$name");
    }
    rmdir($dir);
}

function writeConfig($theme, $extra = '') {
    global $work;
    file_put_contents("$work/config.php", '<?php
$blogName = "Test Blog"; $blogDescription = "Testing"; $blogUrl = "https://example.com/blog";
$postsPerPage = 3; $blogImage = "images/default.jpg"; $timezone = "America/Los_Angeles";
$theme = "' . $theme . '"; ' . $extra);
}

function entry($path, $meta, $body) {
    global $work;
    $lines = '';
    foreach ($meta as $key => $value) $lines .= "$key: $value\n";
    file_put_contents("$work/$path.md", "---\n$lines---\n$body\n");
}

// Returns [status code, body]
function get($query = '') {
    global $port;
    $context = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 10]]);
    $body = @file_get_contents("http://127.0.0.1:$port/$query", false, $context);
    if ($body === false) return [0, ''];
    $headers = function_exists('http_get_last_response_headers')
        ? http_get_last_response_headers() : $http_response_header;
    return [(int) substr($headers[0], 9, 3), $body];
}

function has($body, $text) { return strpos($body, $text) !== false; }

// ---- Syntax ----
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    if ($file->getExtension() !== 'php') continue;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file->getPathname()) . ' 2>&1', $out, $code);
    check('syntax of ' . $file->getPathname(), $code === 0);
}

// ---- Test blog ----
mkdir($work);
copy("$root/index.php", "$work/index.php");
copy("$root/Parsedown.php", "$work/Parsedown.php");
copyDir("$root/themes", "$work/themes");
mkdir("$work/posts");
mkdir("$work/pages");
writeConfig('default');

// If $timezone were ignored, "soon" would already be out on a UTC server
$now = new DateTime('now', new DateTimeZone('America/Los_Angeles'));
$at = function ($shift) use ($now) { return (clone $now)->modify($shift)->format('Y-m-d H:i'); };
entry('posts/oldest', ['title' => 'Oldest', 'date' => '2020-01-01', 'tags' => 'Émile, music'], "First part\n\n<!--more-->\n\nquokka <?php afterword");
entry('posts/middle', ['title' => 'Middle & <b>Co</b>', 'date' => '2021-01-01', 'image' => 'images/my cat.jpg'], '<script>alert(1)</script>');
entry('posts/newest', ['title' => 'Newest', 'date' => '2022-01-01', 'image' => '/top.jpg'], 'Hello');
entry('posts/justout', ['title' => 'Just Out', 'date' => $at('-1 hour'), 'image' => 'javascript:x'], 'Out now');
entry('posts/soon', ['title' => 'Soon Post', 'date' => $at('+1 hour')], 'secretword');
entry('posts/draft', ['title' => 'Draft Post', 'date' => '2021-06-01', 'draft' => 'true'], 'secretword');
entry('posts/drafttypo', ['title' => 'Draft Typo', 'date' => '2021-06-01', 'Draft' => 'ture'], 'secretword');
entry('posts/notdraft', ['title' => 'Not Draft', 'date' => '2019-01-01', 'draft' => 'false', 'image' => 'https://cdn.example/x.png'], 'Shown');
entry('pages/about', ['title' => 'About <Me>'], 'All *about* me');
entry('pages/contact', ['title' => 'Contact', 'order' => '1', 'image' => 'images/c.jpg'], 'Write to me');
entry('pages/hidden', ['title' => 'Hidden Page', 'draft' => 'yes'], 'secretword');

// ---- Server ----
$socket = stream_socket_server('tcp://127.0.0.1:0');
$port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
fclose($socket);
$errorLog = "$work/errors.log";
$command = (DIRECTORY_SEPARATOR === '/' ? 'exec ' : '') . escapeshellarg(PHP_BINARY)
    . ' -d opcache.enable=0 -d error_reporting=-1 -d log_errors=1 -d error_log=' . escapeshellarg($errorLog)
    . " -S 127.0.0.1:$port -t " . escapeshellarg($work);
$serverLog = fopen("$work/server.log", 'w');
$server = proc_open($command, [['pipe', 'r'], $serverLog, $serverLog], $pipes, $work, null, ['bypass_shell' => true]);
for ($i = 0; $i < 50 && get()[0] === 0; $i++) usleep(100000);

foreach (['default', 'midnight', 'editorial'] as $theme) {
    writeConfig($theme);
    $t = "[$theme]";

    list($code, $home) = get();
    check("$t home loads", $code === 200 && has($home, "themes/$theme/style.css") && has($home, '</html>'));
    check("$t home shows posts, newest first", has($home, '>Just Out<') && strpos($home, '>Just Out<') < strpos($home, '>Newest<'));
    check("$t home has pagination", has($home, 'class="pagination"') && has($home, '?page=2'));
    check("$t home has no previous/next links", !has($home, 'post-nav'));
    check("$t home uses the default image", has($home, 'og:image" content="https://example.com/blog/images/default.jpg"'));

    // Drafts and scheduled posts are hidden everywhere
    foreach (['', '?page=2', '?archive', '?feed=rss', '?sitemap', '?s=secretword'] as $query) {
        $body = get($query)[1];
        check("$t no hidden post at '$query'", $body !== '' && !preg_match('/Soon Post|Draft Post|Draft Typo|Hidden Page|=(soon|draft|drafttypo|hidden)\b/', $body));
    }
    foreach (['?post=soon', '?post=draft', '?post=drafttypo', '?p=hidden', '?post=nope', '?p=nope', '?p=../posts/draft'] as $query) {
        list($code, $body) = get($query);
        check("$t $query is a 404", $code === 404 && has($body, 'not found') && !has($body, 'secretword'));
    }
    check("$t draft: false is published", get('?post=notdraft')[0] === 200);

    // Previous/next
    $middle = get('?post=middle')[1];
    check("$t older link", (bool) preg_match('/class="older"[^>]*href="\?post=oldest">← Oldest</', $middle));
    check("$t newer link", (bool) preg_match('/class="newer"[^>]*href="\?post=newest">Newest →</', $middle));
    check("$t newest post has only an older link", !has($body = get('?post=justout')[1], 'class="newer"') && has($body, 'class="older"'));
    check("$t oldest post has only a newer link", !has($body = get('?post=notdraft')[1], 'class="older"') && has($body, 'class="newer"'));
    check("$t titles are escaped in links", has(get('?post=newest')[1], '← Middle &amp; &lt;b&gt;Co&lt;/b&gt;<'));

    // Images
    $image = function ($query) { return preg_match('/og:image" content="([^"]*)"/', get($query)[1], $m) ? $m[1] : null; };
    check("$t image in the blog folder", $image('?post=middle') === 'https://example.com/blog/images/my%20cat.jpg');
    check("$t image from the top of the site", $image('?post=newest') === 'https://example.com/top.jpg');
    check("$t image on another site", $image('?post=notdraft') === 'https://cdn.example/x.png');
    check("$t unusable image falls back", $image('?post=justout') === 'https://example.com/blog/images/default.jpg');
    check("$t image of a page", $image('?p=contact') === 'https://example.com/blog/images/c.jpg');

    // Static pages
    list($code, $about) = get('?p=about');
    check("$t page shows", $code === 200 && has($about, 'All <em>about</em> me') && has($about, '<h2>About &lt;Me&gt;</h2>'));
    check("$t page has its own title and address", has($about, '<title>About &lt;Me&gt; — Test Blog</title>') && has($about, 'canonical" href="https://example.com/blog/?p=about"'));
    check("$t page has no pagination", !has($about, 'class="pagination"'));
    check("$t menu lists pages in order", (bool) preg_match('/\?p=contact">Contact<.*\?p=about">About &lt;Me&gt;</s', $home));

    // What was there before
    check("$t search in content", has(get('?s=afterword')[1], '>Oldest<'));
    check("$t search in title and tag", has(get('?s=oldest')[1], '>Oldest<') && has(get('?s=%C3%89MILE')[1], '>Oldest<'));
    check("$t search without a match", has(get('?s=zzz')[1], 'No posts found'));
    check("$t tag page", has(get('?tag=music')[1], '>Oldest<'));
    check("$t read more", !has(get('?tag=music')[1], 'quokka') && has(get('?post=oldest')[1], 'quokka'));
    check("$t HTML in posts is escaped", !has($middle, '<script>alert') && has($middle, '&lt;script&gt;alert'));
    check("$t archive", has(get('?archive')[1], 'January 2020'));
}

if (function_exists('simplexml_load_string')) {
    $rss = @simplexml_load_string(get('?feed=rss')[1]);
    check('RSS feed is valid and complete', $rss && count($rss->channel->item) === 5);
    $map = @simplexml_load_string(get('?sitemap')[1]);
    check('sitemap is valid and has posts and pages', $map && count($map->url) === 8);
}

// Without an image, a pages folder or any posts
writeConfig('default', '$blogImage = "";');
check('no image tag without an image', !has(get()[1], 'og:image'));
removeDir("$work/pages");
check('works without a pages folder', get()[0] === 200);
removeDir("$work/posts");
check('empty blog says so', has(get()[1], 'No posts yet'));

// Parsedown is third-party and startup notices belong to the local php.ini
$errors = is_file($errorLog) ? file($errorLog, FILE_IGNORE_NEW_LINES) : [];
foreach ($errors as $line) {
    if (!has($line, 'Parsedown.php') && !has($line, 'in Unknown on line 0') && preg_match('/PHP (\w+ )?(error|warning|notice|deprecated)/i', $line)) check("clean error log: $line", false);
}

proc_terminate($server);
proc_close($server);
fclose($serverLog);
removeDir($work);

echo "$passed passed, $failed failed (PHP " . PHP_VERSION . ")\n";
exit($failed ? 1 : 0);
