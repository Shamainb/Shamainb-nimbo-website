<?php
/**
 * Title: Moving service bands
 * Slug: nimbo/marquee
 * Categories: nimbo, text
 * Description: Two tilted bands of service names scrolling in opposite directions.
 */
$nimbo_words = '';
foreach ( array( 'WEBSITES', 'ONLINE STORES', 'BUSINESS SYSTEMS', 'CYBERSECURITY', 'SEO', 'HOSTING' ) as $nimbo_w ) {
	$nimbo_words .= '<span>' . $nimbo_w . '</span><i>✦</i>';
}
?>
<!-- wp:html -->
<div class="n-mq" aria-hidden="true"><div class="n-band n-b1"><div><?php echo $nimbo_words; // phpcs:ignore ?></div><div><?php echo $nimbo_words; // phpcs:ignore ?></div></div><div class="n-band n-b2"><div><?php echo $nimbo_words; // phpcs:ignore ?></div><div><?php echo $nimbo_words; // phpcs:ignore ?></div></div></div>
<!-- /wp:html -->
