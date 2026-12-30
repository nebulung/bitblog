<?php
// One static page. Variables: $staticPage (title, content, slug), $parsedown.
// Themes without their own page.php use this one.
?>
<article class="post">
    <div class="post-title"><h2><?= htmlspecialchars($staticPage['title'], ENT_QUOTES, 'UTF-8') ?></h2></div>
    <div class="post-content">
    <?= $parsedown->text($staticPage['content']) ?>

    </div>
</article>
