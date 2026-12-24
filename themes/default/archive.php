<?php
// Archive page. Variables: $allPosts (every post, newest first).
?>
<div class="post"><div class="post-title"><h2>Archive</h2></div>
<?php $lastGroup = null; foreach ($allPosts as $post):
    $group = date('F Y', $post['timestamp']);
    if ($group !== $lastGroup) { if ($lastGroup !== null) echo '</ul>'; echo '<h3>' . htmlspecialchars($group, ENT_QUOTES, 'UTF-8') . '</h3><ul>'; $lastGroup = $group; } ?>
    <li><?= htmlspecialchars($post['date'], ENT_QUOTES, 'UTF-8') ?> — <a href="?post=<?= urlencode($post['slug']) ?>"><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></a></li>
<?php endforeach; if ($lastGroup !== null) echo '</ul>'; ?>
</div>
