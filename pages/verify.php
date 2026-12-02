<?php

require_once dirname(__DIR__) . '/src/bootstrap.php';

$token = isset($_GET['token']) && is_string($_GET['token']) ? strtolower(trim($_GET['token'])) : '';
$validToken = preg_match('/^[a-f0-9]{48}$/', $token) === 1;
$certificate = $validToken ? (new BpRepository($dbs))->certificateByToken($token) : null;
$isExpired = $certificate && $certificate['valid_until'] && $certificate['valid_until'] < date('Y-m-d');
$isValid = $certificate && in_array($certificate['status'], ['approved', 'valid'], true) && !$isExpired;
?>
<meta name="robots" content="noindex,nofollow">
<style>
.bp-verify{max-width:680px;margin:3rem auto;background:#fff;border-radius:14px;padding:30px;border:1px solid #e5e7eb;text-align:center;box-shadow:0 8px 30px rgba(0,0,0,.07)}
.bp-icon{width:72px;height:72px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 18px;font-size:38px;color:#fff}.bp-valid .bp-icon{background:#15803d}.bp-invalid .bp-icon{background:#b91c1c}.bp-data{text-align:left;margin:24px auto 0;max-width:520px;border-top:1px solid #ddd}.bp-row{display:grid;grid-template-columns:180px 1fr;padding:10px 0;border-bottom:1px solid #eee}.bp-muted{color:#6b7280;font-size:.9rem}
@media(max-width:600px){.bp-row{grid-template-columns:1fr;gap:3px}}
</style>
<div class="bp-verify <?= $isValid ? 'bp-valid' : 'bp-invalid' ?>">
  <div class="bp-icon"><?= $isValid ? '&#10003;' : '&#10007;' ?></div>
  <h2><?= $isValid ? 'Dokumen Terverifikasi' : 'Dokumen Tidak Valid' ?></h2>
  <?php if ($isValid): ?>
    <p>Surat bebas pustaka ini tercatat dan diterbitkan secara elektronik oleh <?= bp_h(bp_config('institution_name')) ?>.</p>
    <div class="bp-data">
      <div class="bp-row"><strong>Nomor surat</strong><span><?= bp_h($certificate['letter_number']) ?></span></div>
      <div class="bp-row"><strong>Nama</strong><span><?= bp_h($certificate['member_name']) ?></span></div>
      <div class="bp-row"><strong>Nomor anggota</strong><span><?= bp_h($certificate['member_id']) ?></span></div>
      <div class="bp-row"><strong>Tanggal terbit</strong><span><?= bp_h(date('d-m-Y H:i', strtotime($certificate['issued_at']))) ?></span></div>
      <div class="bp-row"><strong>Status</strong><span>VALID</span></div>
    </div>
  <?php elseif ($certificate && $certificate['status'] === 'rejected'): ?>
    <p>Pengajuan ini ditolak dan tidak pernah diterbitkan sebagai surat bebas pustaka.</p>
  <?php elseif ($isExpired): ?>
    <p>Masa berlaku surat ini telah berakhir.</p>
  <?php else: ?>
    <p>Token verifikasi tidak ditemukan. Pastikan alamat berasal langsung dari QR pada dokumen.</p>
  <?php endif; ?>
  <p class="bp-muted">Diverifikasi pada <?= date('d-m-Y H:i') ?></p>
</div>

