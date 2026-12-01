<?php /** Shared pager. $page, $pages, $total and $base come from the view. */ ?>
<?php if (($pages ?? 1) > 1): ?>
  <div class="d-flex justify-content-between align-items-center px-3 py-2
              border-top flex-wrap gap-2">
    <div class="small text-muted">
      Page <?= (int) $page ?> of <?= (int) $pages ?>,
      <?= (int) $total ?> <?= (int) $total === 1 ? 'ticket' : 'tickets' ?> in all
    </div>
    <nav>
      <ul class="pagination pagination-sm mb-0">
        <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>">
          <a class="page-link" href="<?= e($base . ($page - 1)) ?>">Previous</a></li>
        <?php
          $from = max(1, $page - 2);
          $upto = min($pages, $from + 4);
          $from = max(1, $upto - 4);
        ?>
        <?php for ($p = $from; $p <= $upto; $p++): ?>
          <li class="page-item<?= $p === $page ? ' active' : '' ?>">
            <a class="page-link" href="<?= e($base . $p) ?>"><?= $p ?></a></li>
        <?php endfor; ?>
        <li class="page-item<?= $page >= $pages ? ' disabled' : '' ?>">
          <a class="page-link" href="<?= e($base . ($page + 1)) ?>">Next</a></li>
      </ul>
    </nav>
  </div>
<?php endif; ?>
