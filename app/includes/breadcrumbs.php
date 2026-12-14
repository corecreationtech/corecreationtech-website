<?php
/* Breadcrumbs — one source for the visible trail and the BreadcrumbList JSON-LD.
   $trail = [[label, href|null], …]  (Home is added automatically; the last item is the current page) */
use App\Services\Site;

function crumbs(array $trail): string
{
    $h = '<nav class="crumbs reveal-up" aria-label="Breadcrumb"><ol class="crumb-list"><li><a href="' . e(Site::url('/')) . '">Home</a></li>';
    $n = count($trail);
    foreach ($trail as $i => [$label, $href]) {
        $h .= '<li><span aria-hidden="true">/</span>' . ($href && $i < $n - 1 ? '<a href="' . e($href) . '">' . e($label) . '</a>' : '<span aria-current="page">' . e($label) . '</span>') . '</li>';
    }
    return $h . '</ol></nav>';
}

/** BreadcrumbList node (null on the homepage) */
function breadcrumb_node(array $trail, string $canonical, ?string $lastLabel = null): ?array
{
    if (!$trail) return null;
    $items = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => Site::abs('/')]];
    $n = count($trail);
    foreach (array_values($trail) as $i => [$label, $href]) {
        $last = $i === $n - 1;
        $items[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $last && $lastLabel ? $lastLabel : $label, 'item' => $last || !$href ? $canonical : Site::abs(substr($href, strlen(Site::$base)))];
    }
    return ['@type' => 'BreadcrumbList', '@id' => $canonical . '#breadcrumb', 'itemListElement' => $items];
}
