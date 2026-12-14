<?php
/**
 * Shared pagination: builds LIMIT/OFFSET from the request and renders
 * consistent pagination links for public and admin lists.
 */
declare(strict_types=1);

/**
 * @param string $basePath Link base, e.g. "products.php" or "leads/index.php".
 * @param array  $queryParams Existing filters to preserve across pages.
 * @return array{page:int,per_page:int,offset:int}
 */
function paginate(int $totalRows, int $perPage = 12, string $basePath = '', array $queryParams = []): array
{
    $pages = max(1, (int)ceil($totalRows / $perPage));
    $page = min($pages, max(1, (int)($_GET['page'] ?? 1)));

    if ($basePath !== '') {
        render_pagination_links($page, $pages, $basePath, $queryParams);
    }
    return ['page' => $page, 'per_page' => $perPage, 'offset' => ($page - 1) * $perPage];
}

function page_link(string $basePath, array $queryParams, int $page): string
{
    $qs = http_build_query(array_merge($queryParams, ['page' => $page]));
    return e(url($basePath) . '?' . $qs);
}

function render_pagination_links(int $page, int $pages, string $basePath, array $queryParams): void
{
    if ($pages <= 1) return;

    // Window of page numbers around the current one
    $start = max(1, $page - 2);
    $end = min($pages, $page + 2);

    echo '<nav class="pagination" aria-label="Pagination">';
    if ($page > 1) {
        echo '<a class="page-link" href="' . page_link($basePath, $queryParams, $page - 1) . '">&larr;</a>';
    }
    if ($start > 1) {
        echo '<a class="page-link" href="' . page_link($basePath, $queryParams, 1) . '">1</a>';
        if ($start > 2) echo '<span class="page-ellipsis">…</span>';
    }
    for ($p = $start; $p <= $end; $p++) {
        $cls = $p === $page ? 'page-link current' : 'page-link';
        echo '<a class="' . $cls . '" href="' . page_link($basePath, $queryParams, $p) . '">' . $p . '</a>';
    }
    if ($end < $pages) {
        if ($end < $pages - 1) echo '<span class="page-ellipsis">…</span>';
        echo '<a class="page-link" href="' . page_link($basePath, $queryParams, $pages) . '">' . $pages . '</a>';
    }
    if ($page < $pages) {
        echo '<a class="page-link" href="' . page_link($basePath, $queryParams, $page + 1) . '">&rarr;</a>';
    }
    echo '</nav>';
}
