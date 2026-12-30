<?php
// One post. Variables: $post (title, date, timestamp, content, slug, tags),
// $single (true on the post's own page), $parsedown,
// $olderPost and $newerPost (neighbouring posts, null at either end).
$readMin = max(1, (int) round(str_word_count($post['content']) / 200));
?>
<div class="post">
    <div class="post-title"><h2><?php if (!$single): ?><a href="?post=<?= urlencode($post['slug']) ?>"><?php endif; ?><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?><?php if (!$single): ?></a><?php endif; ?></h2></div>
    <div class="date"><?= htmlspecialchars($post['date'], ENT_QUOTES, 'UTF-8') ?> · <?= $readMin ?> min read<?php if (!empty($post['tags'])): ?> · <?php foreach ($post['tags'] as $i => $t): ?><?= $i ? ', ' : '' ?><a href="?tag=<?= urlencode($t) ?>"><?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?></a><?php endforeach; ?><?php endif; ?></div>
    <div class="post-content">
    <?php
        $content = $post['content'];
        if (!$single && strpos($content, '<!--more-->') !== false) {
            echo $parsedown->text(substr($content, 0, strpos($content, '<!--more-->')));
            echo '<a href="?post=' . urlencode($post['slug']) . '">Read More</a>';
        } else {
            echo $parsedown->text(str_replace('<!--more-->', '', $content));
        }
    ?>
    </div>
    <?php if ($single): ?><a href="./">← Back</a><?php endif; ?>
</div>
<?php if ($single && ($olderPost || $newerPost)): ?>
<nav class="post-nav" aria-label="More posts">
    <?php if ($olderPost): ?><a class="older" rel="prev" href="?post=<?= urlencode($olderPost['slug']) ?>">← <?= htmlspecialchars($olderPost['title'], ENT_QUOTES, 'UTF-8') ?></a><?php endif; ?>

    <?php if ($newerPost): ?><a class="newer" rel="next" href="?post=<?= urlencode($newerPost['slug']) ?>"><?= htmlspecialchars($newerPost['title'], ENT_QUOTES, 'UTF-8') ?> →</a><?php endif; ?>

</nav>
<?php endif; ?>
