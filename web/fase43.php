<?php
// FASE 43 (16/12): PURGA PROFUNDA DE ADJUNTOS NO USADOS
// fase42 solo borró huérfanos con padre inexistente (post_parent > 0).
// Quedan: adjuntos sueltos (post_parent = 0), fotos reemplazadas que
// siguen colgadas de productos vivos, y restos de meses viejos (el
// catálogo rota a 30 días pero 08-10/2026 suman 1.3GB).
// Criterio: se BORRA todo adjunto que NO esté referenciado como
// imagen destacada, galería, portada de categoría, logo, favicon,
// placeholder de Woo, ni incrustado en el contenido de páginas/posts.
// Uso: php ~/bin/wp --path=$HOME/public_html eval-file ~/fase43.php
global $wpdb;

// 1) Panorama por mes (diagnóstico)
$rows = $wpdb->get_results("SELECT DATE_FORMAT(post_date,'%Y-%m') m, COUNT(*) c
    FROM {$wpdb->posts} WHERE post_type='attachment' GROUP BY m ORDER BY m");
foreach ($rows as $r) echo "mes {$r->m}: {$r->c} adjuntos\n";

// 2) IDs protegidos (en uso)
$usados = array();
foreach ($wpdb->get_col("SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key='_thumbnail_id'") as $v)
    $usados[(int)$v] = 1;
foreach ($wpdb->get_col("SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key='_product_image_gallery'") as $v)
    foreach (explode(',', $v) as $x) $usados[(int)$x] = 1;
foreach ($wpdb->get_col("SELECT meta_value FROM {$wpdb->termmeta} WHERE meta_key='thumbnail_id'") as $v)
    $usados[(int)$v] = 1;
$usados[(int)get_option('site_icon')] = 1;
$usados[(int)get_option('woocommerce_placeholder_image')] = 1;
foreach (array('custom_logo','site_logo','logo','logo_dark','logo_sticky') as $m)
    $usados[(int)get_theme_mod($m)] = 1;
unset($usados[0]);

// 3) Nombres de archivo incrustados en contenido de páginas/posts
$conts = $wpdb->get_col("SELECT post_content FROM {$wpdb->posts}
    WHERE post_type IN ('page','post') AND post_status='publish'");
$en_paginas = implode(' ', $conts);

// 4) Candidatos: todo adjunto no protegido
$ads = $wpdb->get_results("SELECT ID, guid FROM {$wpdb->posts} WHERE post_type='attachment'");
$borrar = array();
foreach ($ads as $a) {
    if (isset($usados[(int)$a->ID])) continue;
    $base = $a->guid ? basename(parse_url($a->guid, PHP_URL_PATH)) : '';
    if ($base !== '' && strpos($en_paginas, $base) !== false) continue;
    $borrar[] = (int)$a->ID;
}
echo "adjuntos totales: " . count($ads) . " | protegidos: " . count($usados)
    . " | a borrar: " . count($borrar) . "\n";

// 5) Purga
$bytes = 0; $n = 0;
foreach ($borrar as $id) {
    $f = get_attached_file($id);
    if ($f && file_exists($f)) $bytes += filesize($f);
    if (wp_delete_attachment($id, true)) $n++;
    if ($n % 300 === 0 && $n > 0) echo "  ... $n borrados\n";
}
echo "borrados: $n (originales ~" . round($bytes / 1048576) . " MB + copias de tamaño)\n";
echo "FASE43-OK\n";
