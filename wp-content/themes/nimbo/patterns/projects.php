<?php
/**
 * Title: Project tiles
 * Slug: nimbo/projects
 * Categories: nimbo, gallery
 * Description: Row of white tiles showing your latest projects. Add projects under Projects in the dashboard; the row hides itself when there are none.
 */
?>
<!-- wp:query {"queryId":11,"query":{"perPage":6,"pages":0,"offset":0,"postType":"nimbo_project","order":"desc","orderBy":"date","inherit":false},"align":"full","className":"nimbo-projects","layout":{"type":"constrained","contentSize":"1380px"}} -->
<div class="wp-block-query alignfull nimbo-projects"><!-- wp:post-template {"className":"nimbo-tiles","layout":{"type":"grid","columnCount":6}} -->
<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"7/8","className":"nimbo-tile-img"} /-->

<!-- wp:post-title {"level":3,"isLink":true,"className":"nimbo-tile-title"} /-->
<!-- /wp:post-template --></div>
<!-- /wp:query -->
