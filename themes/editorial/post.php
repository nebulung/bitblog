<?php
// One post. Variables: $post (title, date, timestamp, content, slug, tags),
// $single (true on the post's own page), $parsedown.
$readMin = max(1, (int) round(str_word_count(strip_tags($post['content'])) / 200));
?>
<article class="post">
    <div class="date"><?= date('Y.m.d', $post['timestamp']) ?> · <?= $readMin ?> min read</div>
    <div class="post-title"><h2><?php if (!$single): ?><a href="?post=<?= urlencode($post['slug']) ?>"><?php endif; ?><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?><?php if (!$single): ?></a><?php endif; ?></h2></div>
    <?php if (!empty($post['tags'])): ?><div class="date"><?php foreach ($post['tags'] as $t): ?><a href="?tag=<?= urlencode($t) ?>"><?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?></a><?php endforeach; ?></div><?php endif; ?>
    <div class="post-content">
    <?php
        $content = $post['content'];
        if (!$single && strpos($content, '<!--more-->') !== false) {
            echo $parsedown->text(substr($content, 0, strpos($content, '<!--more-->')));
            echo '<p><a href="?post=' . urlencode($post['slug']) . '">Continue reading →</a></p>';
        } else {
            echo $parsedown->text(str_replace('<!--more-->', '', $content));
        }
    ?>
    </div>
    <?php if ($single): ?><p><a href="./">← Back</a></p><?php endif; ?>
</article>
