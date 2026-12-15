<?php
// FASE 42 (15/12): PURGA DE ADJUNTOS HUÉRFANOS tras el borrado masivo
// (catalog_state colapsó el 14/12 22:42 UTC y woo_sync borró 1.946
// fichas; sus fotos quedaron huérfanas ocupando el disco — hay que
// liberarlas ANTES de restaurar las fichas desde el backup de Git).
// Uso: php ~/bin/wp --path=$HOME/public_html eval-file ~/fase42.php
global $wpdb;
$ids = $wpdb->get_col("
    SELECT a.ID FROM {$wpdb->posts} a
    LEFT JOIN {$wpdb->posts} p ON a.post_parent = p.ID
    WHERE a.post_type = 'attachment'
      AND a.post_parent > 0
      AND p.ID IS NULL");
echo "huérfanos (padre borrado): " . count($ids) . "\n";
$bytes = 0; $n = 0;
foreach ($ids as $id) {
    $f = get_attached_file($id);
    if ($f && file_exists($f)) { $bytes += filesize($f); }
    // borra el adjunto + TODAS sus copias de tamaño
    if (wp_delete_attachment($id, true)) { $n++; }
    if ($n % 200 === 0 && $n > 0) { echo "  ... $n borrados\n"; }
}
echo "borrados: $n (original ~" . round($bytes / 1048576) . " MB";
echo " + copias de tamaño)\n";
echo "FASE42-OK\n";
