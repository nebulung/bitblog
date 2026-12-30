<?php // Sidebar. Variables: $sitePosts, $blogName, $blogDescription. ?>
<aside>
  <div class="panel">
    <h3>About</h3>
    <p><?= htmlspecialchars($blogDescription, ENT_QUOTES, 'UTF-8') ?></p>
  </div>
  <div class="panel">
    <h3>Recent Posts</h3>
    <ul>
    <?php foreach (array_slice($sitePosts, 0, 5) as $p): ?>
      <li><span class="when"><?= date('m.d', $p['timestamp']) ?></span><a href="?post=<?= urlencode($p['slug']) ?>"><?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?></a></li>
    <?php endforeach; ?>
    </ul>
  </div>
  <?php $tagCounts = [];
  foreach ($sitePosts as $p) foreach ($p['tags'] as $t) $tagCounts[$t] = ($tagCounts[$t] ?? 0) + 1;
  arsort($tagCounts); ?>
  <?php if ($tagCounts): ?>
  <div class="panel">
    <h3>Tags</h3>
    <div class="tagcloud">
    <?php foreach ($tagCounts as $t => $n): ?>
      <a href="?tag=<?= urlencode($t) ?>"><?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?> <?= $n ?></a>
    <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
  <?php $years = [];
  foreach ($sitePosts as $p) { $y = date('Y', $p['timestamp']); $years[$y] = ($years[$y] ?? 0) + 1; } ?>
  <div class="panel">
    <h3>Archive</h3>
    <ul>
    <?php foreach ($years as $y => $n): ?>
      <li><a href="?archive"><?= $y ?></a> <span class="when"><?= $n ?> entries</span></li>
    <?php endforeach; ?>
    </ul>
  </div>
  <div class="panel">
    <h3>RSS</h3>
    <p>New entries as they are published. No tracking, no noise.</p>
    <p><a href="?feed=rss">Subscribe via RSS</a></p>
  </div>
</aside>
