<?php

require_once dirname(__DIR__) . '/src/bootstrap.php';

if (!utility::isMemberLogin() || empty($_SESSION['mid'])) {
    echo '<div class="alert alert-warning">Silakan masuk ke Member Area terlebih dahulu. '
        . '<a href="index.php?p=member">Masuk</a></div>';
    return;
}

$repository = new BpRepository($dbs);
$service = new BpService($repository);
$memberId = (string) $_SESSION['mid'];
$member = $repository->member($memberId);
$request = $repository->latestForMember($memberId);
$error = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!bp_check_csrf($_POST['bp_csrf'] ?? null)) {
            throw new RuntimeException('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
        }
        if (isset($_POST['bp_request'])) {
            $request = $service->submitRequest($memberId);
            $message = 'Pengajuan berhasil dikirim dan menunggu verifikasi petugas.';
        } elseif (isset($_POST['bp_download'])) {
            $request = $repository->latestForMember($memberId);
            if (!$request || !in_array($request['status'], ['approved', 'valid'], true)) {
                throw new RuntimeException('Surat belum disetujui oleh petugas.');
            }
            BpPdf::output($request, $member);
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?>
<style>
.bp-card{max-width:760px;margin:2rem auto;background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:28px;box-shadow:0 8px 28px rgba(0,0,0,.06)}
.bp-ok{color:#166534;background:#dcfce7}.bp-no{color:#991b1b;background:#fee2e2}.bp-wait{color:#854d0e;background:#fef9c3}.bp-status{padding:14px 16px;border-radius:8px;margin:16px 0}.bp-grid{display:grid;grid-template-columns:180px 1fr;gap:8px}.bp-btn{background:#0f766e;color:#fff!important;border:0;border-radius:7px;padding:11px 18px;cursor:pointer}.bp-back{margin-left:10px}
@media(max-width:600px){.bp-grid{grid-template-columns:1fr}.bp-card{padding:20px}}
</style>
<div class="bp-card">
  <h2>Surat Bebas Pustaka Digital</h2>
  <p>Ajukan surat kepada petugas perpustakaan. PDF tersedia setelah pengajuan diverifikasi dan disetujui.</p>
  <?php if ($message): ?><div class="bp-status bp-ok"><?= bp_h($message) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="bp-status bp-no"><?= bp_h($error) ?></div><?php endif; ?>
  <div class="bp-grid">
    <strong>Nomor anggota</strong><span><?= bp_h($member['member_id'] ?? $memberId) ?></span>
    <strong>Nama</strong><span><?= bp_h($member['member_name'] ?? '-') ?></span>
  </div>

  <?php if ($request && $request['status'] === 'pending'): ?>
    <div class="bp-status bp-wait"><strong>Menunggu verifikasi petugas</strong><br>Pengajuan Anda sedang antre untuk diperiksa.</div>
  <?php elseif ($request && in_array($request['status'], ['approved', 'valid'], true)): ?>
    <div class="bp-status bp-ok"><strong>Pengajuan disetujui</strong><br>Surat bebas pustaka sudah dapat diunduh.</div>
    <form method="post">
      <input type="hidden" name="bp_csrf" value="<?= bp_h(bp_csrf_token()) ?>">
      <button class="bp-btn" type="submit" name="bp_download" value="1">Unduh Surat PDF</button>
    </form>
  <?php else: ?>
    <?php if ($request && $request['status'] === 'rejected'): ?>
      <div class="bp-status bp-no"><strong>Pengajuan ditolak</strong><br><?= bp_h($request['review_note'] ?: 'Masih terdapat tanggungan perpustakaan.') ?><br>Silakan selesaikan tanggungan ke perpustakaan, lalu ajukan kembali.</div>
    <?php endif; ?>
    <form method="post">
    <input type="hidden" name="bp_csrf" value="<?= bp_h(bp_csrf_token()) ?>">
      <button class="bp-btn" type="submit" name="bp_request" value="1"><?= $request ? 'Ajukan Kembali' : 'Ajukan Surat Bebas Pustaka' ?></button>
    </form>
  <?php endif; ?>
  <p style="margin-top:18px"><a href="index.php?p=member">Kembali ke Member Area</a></p>
</div>

