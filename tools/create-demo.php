<?php
// Alleen via WP-CLI uitvoeren. Maakt één herkenbare demonstratiepagina.
if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}
$content = <<<'HTML'
<!-- wp:paragraph -->
<p>Actueel weer en een meerdaagse verwachting. De gegevens komen van Open-Meteo.</p>
<!-- /wp:paragraph -->
<!-- wp:shortcode -->
[weer]
<!-- /wp:shortcode -->
<!-- wp:shortcode -->
[weer_verwachting plaats="Nijmegen" dagen="3"]
<!-- /wp:shortcode -->
<!-- wp:heading -->
<h2 class="wp-block-heading">Een andere plaats en eenheid</h2>
<!-- /wp:heading -->
<!-- wp:shortcode -->
[weer_actueel plaats="Amsterdam" eenheid="fahrenheit"]
<!-- /wp:shortcode -->
HTML;
$page = get_page_by_path('weer-demo');
if ($page) {
    WP_CLI::success('Bestaande demopagina behouden: ' . get_permalink($page));
    return;
}
$id = wp_insert_post(array(
    'post_type' => 'page',
    'post_status' => 'publish',
    'post_title' => 'Weer',
    'post_name' => 'weer-demo',
    'post_content' => $content,
), true);
if (is_wp_error($id)) {
    WP_CLI::error($id->get_error_message());
}
WP_CLI::success('Demopagina: ' . get_permalink($id));
