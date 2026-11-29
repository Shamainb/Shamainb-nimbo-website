<?php
/**
 * Title: Hero: Want to grow your business?
 * Slug: nimbo/hero
 * Categories: nimbo, banner
 * Description: Homepage opener with headline, tagline, call to action and phone mockups.
 */
?>
<!-- wp:group {"tagName":"section","className":"nimbo-hero","align":"full","layout":{"type":"constrained","contentSize":"1300px"}} -->
<section class="wp-block-group alignfull nimbo-hero"><!-- wp:columns {"verticalAlignment":"center","className":"nimbo-hero-cols"} -->
<div class="wp-block-columns are-vertically-aligned-center nimbo-hero-cols"><!-- wp:column {"verticalAlignment":"center","className":"nimbo-hero-copy"} -->
<div class="wp-block-column is-vertically-aligned-center nimbo-hero-copy"><!-- wp:heading {"textAlign":"center","level":1,"fontSize":"hero"} -->
<h1 class="wp-block-heading has-text-align-center has-hero-font-size">WANT TO <mark style="background-color:rgba(0,0,0,0)" class="has-inline-color has-cyan-color">GROW</mark><br>YOUR BUSINESS?</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","className":"nimbo-tagline","fontSize":"x-large","fontFamily":"brand"} -->
<p class="has-text-align-center nimbo-tagline has-brand-font-family has-x-large-font-size">Your Digital Growth Partner</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"align":"center","className":"nimbo-hero-sub","fontSize":"small"} -->
<p class="has-text-align-center nimbo-hero-sub has-small-font-size">Helping small and growing businesses in South Africa get a credible online presence.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-nimbo-arrow"} -->
<div class="wp-block-button is-style-nimbo-arrow"><a class="wp-block-button__link wp-element-button" href="#contact">Let's start</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","className":"nimbo-hero-art"} -->
<div class="wp-block-column is-vertically-aligned-center nimbo-hero-art"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"nimbo-hero-phones"} -->
<figure class="wp-block-image size-full nimbo-hero-phones"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/hero-phones.webp' ) ); ?>" alt="Three phone screens showing mobile websites designed by Nimbo: a plumbing company, a café ordering app and a learning platform"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->
