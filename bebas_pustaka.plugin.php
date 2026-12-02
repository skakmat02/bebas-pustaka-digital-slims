<?php
/**
 * Plugin Name: Generator Bebas Pustaka Digital (QR Verification)
 * Plugin URI: https://github.com/skakmat02/bebas-pustaka-digital-slims
 * Description: Penerbitan surat bebas pustaka PDF dengan QR dan halaman verifikasi publik.
 * Version: 1.0.0
 * Author: Agus Setyawan
 * Author URI: https://github.com/skakmat02
 * Compatible with: SLiMS 9.5.1+
 */

use SLiMS\Plugins;

require_once __DIR__ . '/src/bootstrap.php';

$plugins = Plugins::getInstance();
$plugins->registerMenu('membership', 'Bebas Pustaka Digital', __DIR__ . '/pages/admin.php');
$plugins->registerMenu('opac', 'bebas_pustaka', __DIR__ . '/pages/member.php');
$plugins->registerMenu('opac', 'verifikasi_bebas_pustaka', __DIR__ . '/pages/verify.php');

// Hook resmi SLiMS 9.5.1: tambahkan tombol tanpa mengambil alih route `member`.
$plugins->register('before_content_load', function ($opac) {
    if (($_GET['p'] ?? '') !== 'member') {
        return;
    }

    $script = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (document.querySelector('[data-bp-menu]')) return;
  var link = '<a class="nav-link" data-bp-menu="1" href="index.php?p=bebas_pustaka">Bebas Pustaka</a>';
  var tabs = document.querySelector('#member_content .nav-tabs');
  if (tabs) {
    var li = document.createElement('li');
    li.className = 'nav-item';
    li.innerHTML = link;
    tabs.appendChild(li);
    return;
  }
  var content = document.querySelector('#member_content');
  if (content) {
    var box = document.createElement('div');
    box.className = 'mb-3';
    box.innerHTML = link;
    content.insertBefore(box, content.firstChild);
  }
});
</script>
HTML;
    $opac->js = (string) $opac->js . $script;
});

