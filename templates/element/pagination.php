<?php
?>
<div class="table-pagination-wrapper mt-3 text-center">
    <?php if (isset($pagination) && is_array($pagination) && $pagination['totalPages'] > 1): ?>
    <ul class="pagination justify-content-center">
        <!-- Previous -->
        <?php if ($pagination['hasPrev']): ?>
            <li class="page-item">
                <a href="#" class="page-link pagination-link" data-page="<?= $pagination['currentPage'] - 1 ?>">←</a>
            </li>
        <?php else: ?>
            <li class="page-item disabled">
                <span class="page-link">←</span>
            </li>
        <?php endif; ?>

        <!-- Page Numbers -->
        <?php for ($page = 1; $page <= $pagination['totalPages']; $page++): ?>
            <?php if ($page == $pagination['currentPage']): ?>
                <li class="page-item active">
                    <span class="page-link"><?= $page ?></span>
                </li>
            <?php else: ?>
                <li class="page-item">
                    <a href="#" class="page-link pagination-link" data-page="<?= $page ?>"><?= $page ?></a>
                </li>
            <?php endif; ?>
        <?php endfor; ?>

        <!-- Next -->
        <?php if ($pagination['hasNext']): ?>
            <li class="page-item">
                <a href="#" class="page-link pagination-link" data-page="<?= $pagination['currentPage'] + 1 ?>">→</a>
            </li>
        <?php else: ?>
            <li class="page-item disabled">
                <span class="page-link">→</span>
            </li>
        <?php endif; ?>
    </ul>
    <?php endif; ?>
</div>