<?php
// Page foot. Variables: $blogName, $displayPages, $currentPage,
// $searchQuery, $selectedTag, $selectedPost, $cspNonce, $sitePosts, $blogDescription.
?>
        </main>
        <?php require __DIR__ . '/sidebar.php'; ?>
        </div>
        <?php if (!$selectedPost && !isset($_GET['archive'])): ?>
        <div class="pagination">
        <?php foreach ($displayPages as $p): ?>
            <?php if ($p === '...'): ?>
                <span class="ellipsis">...</span>
            <?php else: ?>
                <a href="?page=<?= $p ?><?= $searchQuery ? '&s='.urlencode($searchQuery) : '' ?><?= $selectedTag ? '&tag='.urlencode($selectedTag) : '' ?>"
                   <?= $p == $currentPage ? 'class="active" aria-current="page"' : '' ?>><?= $p ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <footer>
        <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($blogName, ENT_QUOTES, 'UTF-8') ?> · Built with plain HTML/CSS · All systems nominal</p>
        </footer>
    </div>
    <script nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>">
        const searchToggle = document.getElementById('search-toggle');
        const searchContainer = document.querySelector('.search-container');
        const searchInput = document.querySelector('.search-input');
        searchToggle.addEventListener('click', function(e) {
            e.preventDefault(); e.stopPropagation();
            searchContainer.classList.toggle('active');
            if (searchContainer.classList.contains('active')) searchInput.focus();
        });
        document.addEventListener('click', function(e) {
            if (!searchContainer.contains(e.target) && e.target !== searchToggle) {
                searchContainer.classList.remove('active');
            }
        });
        searchContainer.addEventListener('click', function(e) { e.stopPropagation(); });
    </script>
</body>
</html>
