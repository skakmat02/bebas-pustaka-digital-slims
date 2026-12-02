<?php

defined('INDEX_AUTH') || die('Akses langsung tidak diizinkan.');

require_once dirname(__DIR__) . '/src/bootstrap.php';

// plugin_container.php hanya memuat sysconfig. Sesi admin harus dimuat oleh
// halaman plugin agar utility::havePrivilege() membaca hak akses pengguna.
require_once LIB . 'ip_based_access.inc.php';
do_checkIP('smc');
do_checkIP('smc-membership');
require_once SB . 'admin/default/session.inc.php';
require_once SB . 'admin/default/session_check.inc.php';

$canRead = utility::havePrivilege('membership', 'r');
$canWrite = utility::havePrivilege('membership', 'w');
if (!$canRead) {
    die('<div class="errorBox">Anda tidak memiliki hak akses modul Membership.</div>');
}

$repository = new BpRepository($dbs);
$service = new BpService($repository);
$message = '';
$messageType = 'success';
$error = '';

try {
    if (isset($_GET['bp_download'])) {
        $token = is_string($_GET['bp_download']) ? $_GET['bp_download'] : '';
        $certificate = $repository->certificateByToken($token);
        if (!$certificate) {
            throw new RuntimeException('Surat tidak ditemukan.');
        }
        if (!in_array($certificate['status'], ['approved', 'valid'], true)) {
            throw new RuntimeException('PDF hanya tersedia untuk pengajuan yang sudah disetujui.');
        }
        $member = $repository->member($certificate['member_id']);
        if (!$member) {
            $member = [
                'member_id' => $certificate['member_id'], 'member_name' => $certificate['member_name'],
                'inst_name' => $certificate['institution'], 'member_type_name' => '-'
            ];
        }
        BpPdf::output($certificate, $member);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!$canWrite) {
            throw new RuntimeException('Anda tidak memiliki hak tulis modul Membership.');
        }
        if (!bp_check_csrf($_POST['bp_csrf'] ?? null)) {
            throw new RuntimeException('Token keamanan tidak valid. Muat ulang halaman.');
        }
        if (isset($_POST['bp_save_settings'])) {
            $settings = [];
            foreach (['address', 'city', 'signer_name', 'signer_id'] as $field) {
                $settings[$field] = trim(strip_tags((string) ($_POST[$field] ?? '')));
            }
            if (isset($_FILES['signature']) && $_FILES['signature']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['signature']['error'] !== UPLOAD_ERR_OK || $_FILES['signature']['size'] > 2097152) {
                    throw new RuntimeException('Gambar tanda tangan gagal diunggah atau melebihi 2 MB.');
                }
                $imageInfo = @getimagesize($_FILES['signature']['tmp_name']);
                $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg'];
                $mime = $imageInfo['mime'] ?? '';
                if (!isset($allowed[$mime])) {
                    throw new RuntimeException('Tanda tangan harus berupa PNG atau JPG.');
                }
                $uploadDir = rtrim(IMGBS, '/\\') . DIRECTORY_SEPARATOR . 'bebas_pustaka';
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                    throw new RuntimeException('Folder unggahan tanda tangan tidak dapat dibuat.');
                }
                $signaturePath = $uploadDir . DIRECTORY_SEPARATOR . 'signature.' . $allowed[$mime];
                if (!move_uploaded_file($_FILES['signature']['tmp_name'], $signaturePath)) {
                    throw new RuntimeException('Gagal menyimpan gambar tanda tangan.');
                }
                $settings['signature_image'] = $signaturePath;
            }
            $repository->saveSettings($settings);
            $message = 'Pengaturan surat berhasil disimpan.';
        } elseif (isset($_POST['bp_review'])) {
            $review = $service->review((int) ($_POST['request_id'] ?? 0), $_SESSION['realname'] ?? ($_SESSION['uname'] ?? 'admin'));
            $message = $review['approved']
                ? 'Verifikasi berhasil: anggota tidak memiliki pinjaman aktif maupun denda. Pengajuan disetujui.'
                : 'Pengajuan ditolak otomatis: ' . $review['message'];
            $messageType = $review['approved'] ? 'success' : 'warning';
        }
    }
} catch (Throwable $e) {
    $error = $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bp_ajax'])) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success' => $error === '',
        'type' => $error !== '' ? 'danger' : $messageType,
        'message' => $error !== '' ? $error : $message,
        'member' => isset($review['check']['member']) ? $review['check']['member']['member_name'] : null,
        'member_id' => isset($review['check']['member']) ? $review['check']['member']['member_id'] : null,
        'active_loans' => isset($review['check']['obligations']) ? (int) $review['check']['obligations']['active_loans'] : null,
        'fine_balance' => isset($review['check']['obligations']) ? (int) $review['check']['obligations']['fine_balance'] : null,
        'decision' => isset($review) ? ($review['approved'] ? 'DISETUJUI' : 'DITOLAK') : null,
    ]);
    exit;
}

$keyword = trim((string) ($_GET['keywords'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;
$total = $repository->requestCount($keyword);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$recent = $repository->requests($keyword, $page, $perPage);
$moduleName = isset($_GET['mod']) ? (string) $_GET['mod'] : 'membership';
$pluginId = isset($_GET['id']) ? (string) $_GET['id'] : '';
$pluginUrl = AWB . 'plugin_container.php?' . http_build_query(['mod' => $moduleName, 'id' => $pluginId]);
$pluginAction = bp_h($pluginUrl);
?>
<div class="menuBox">
  <div class="menuBoxInner memberIcon">
    <div class="per_title"><h2>Bebas Pustaka Digital</h2></div>
    <?php if ($canWrite): ?><div class="sub_section"><button type="button" class="btn btn-primary" data-toggle="modal" data-target="#bpSetupModal"><i class="fas fa-cog"></i> Setup Surat</button></div><?php endif; ?>
  </div>
</div>
<div class="container-fluid mt-3">
  <?php if ($message): ?><div class="alert alert-<?= bp_h($messageType) ?>"><?= bp_h($message) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger"><?= bp_h($error) ?></div><?php endif; ?>
  <div class="alert alert-info">Tekan <strong>Verifikasi</strong> untuk memeriksa ulang pinjaman dan denda langsung dari database. Pengajuan bersih akan disetujui; pengajuan dengan tanggungan akan ditolak otomatis.</div>
  <div class="card mb-3"><div class="card-body py-3">
    <form id="bpSearchForm" class="form-inline">
      <input type="text" class="form-control mr-2" name="keywords" value="<?= bp_h($keyword) ?>" placeholder="Cari nama, ID anggota, atau nomor surat" style="min-width:320px">
      <button type="submit" class="btn btn-primary mr-2">Cari Pengajuan</button>
      <?php if ($keyword !== ''): ?><button type="button" class="btn btn-secondary" id="bpResetSearch">Reset</button><?php endif; ?>
    </form>
  </div></div>
  <div class="card"><div class="card-body"><h5>Daftar Pengajuan</h5>
    <div class="table-responsive"><table class="table table-striped">
      <thead><tr><th>Pengajuan/Surat</th><th>Anggota</th><th>Diajukan</th><th>Pemeriksaan Saat Ini</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
      <?php foreach ($recent as $certificate): ?>
      <?php
        $approved = in_array($certificate['status'], ['approved', 'valid'], true);
        $statusLabels = ['pending' => 'MENUNGGU', 'approved' => 'DISETUJUI', 'valid' => 'DISETUJUI', 'rejected' => 'DITOLAK'];
        $badge = $approved ? 'success' : ($certificate['status'] === 'pending' ? 'warning' : 'danger');
      ?>
      <tr><td><?= bp_h($certificate['letter_number']) ?></td><td><?= bp_h($certificate['member_name']) ?><br><small><?= bp_h($certificate['member_id']) ?></small></td>
        <td><?= bp_h($certificate['requested_at'] ?: $certificate['issued_at']) ?></td>
        <td>Pinjaman: <strong><?= (int)$certificate['active_loans'] ?></strong><br>Denda: <strong>Rp<?= number_format(max(0, (int)$certificate['fine_balance']), 0, ',', '.') ?></strong></td>
        <td><span class="badge badge-<?= $badge ?>"><?= bp_h($statusLabels[$certificate['status']] ?? strtoupper($certificate['status'])) ?></span>
          <?php if ($certificate['status'] === 'rejected'): ?><br><small><?= bp_h($certificate['review_note']) ?></small><?php endif; ?></td>
        <td>
        <?php if ($certificate['status'] === 'pending' && $canWrite):
          $clean = (int)$certificate['active_loans'] === 0 && (int)$certificate['fine_balance'] <= 0; ?>
          <form method="post" action="<?= $pluginAction ?>" class="bp-review-form" style="display:inline">
            <input type="hidden" name="bp_csrf" value="<?= bp_h(bp_csrf_token()) ?>">
            <input type="hidden" name="request_id" value="<?= (int)$certificate['id'] ?>">
            <input type="hidden" name="bp_review" value="1">
            <input type="hidden" name="bp_ajax" value="1">
            <button type="button" class="btn btn-sm btn-<?= $clean ? 'success' : 'danger' ?> bp-review-button"
              data-member="<?= bp_h($certificate['member_name']) ?>" data-member-id="<?= bp_h($certificate['member_id']) ?>"
              data-loans="<?= (int)$certificate['active_loans'] ?>" data-fines="<?= (int)$certificate['fine_balance'] ?>">Verifikasi</button>
          </form>
        <?php elseif ($approved): ?>
          <a class="btn btn-sm btn-primary notAJAX" href="<?= $pluginAction ?>&amp;bp_download=<?= rawurlencode($certificate['token']) ?>">PDF</a>
          <a class="btn btn-sm btn-info" target="_blank" href="<?= bp_h(bp_verification_url($certificate['token'])) ?>">Cek QR</a>
        <?php else: ?>—<?php endif; ?></td></tr>
      <?php endforeach; if (!$recent): ?><tr><td colspan="6">Belum ada pengajuan.</td></tr><?php endif; ?>
      </tbody></table></div>
      <?php if ($totalPages > 1): ?>
      <nav aria-label="Halaman pengajuan"><ul class="pagination justify-content-center mb-0">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link bp-page-link" href="#" data-page="<?= $i ?>"><?= $i ?></a></li>
        <?php endfor; ?>
      </ul></nav>
      <?php endif; ?>
  </div></div>
</div>

<?php if ($canWrite): ?>
<div class="modal fade" id="bpSetupModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Setup Surat Bebas Pustaka</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
    <form id="bpSetupForm" action="<?= $pluginAction ?>" method="post" enctype="multipart/form-data">
      <div class="modal-body">
        <input type="hidden" name="bp_csrf" value="<?= bp_h(bp_csrf_token()) ?>"><input type="hidden" name="bp_save_settings" value="1"><input type="hidden" name="bp_ajax" value="1">
        <div id="bpSetupResult"></div>
        <div class="form-row">
          <div class="form-group col-md-8"><label>Alamat Perpustakaan</label><input class="form-control" name="address" value="<?= bp_h(bp_config('address')) ?>" required></div>
          <div class="form-group col-md-4"><label>Kota</label><input class="form-control" name="city" value="<?= bp_h(bp_config('city')) ?>" required></div>
          <div class="form-group col-md-8"><label>Nama Kepala Perpustakaan</label><input class="form-control" name="signer_name" value="<?= bp_h(bp_config('signer_name')) ?>" required></div>
          <div class="form-group col-md-4"><label>NIP/NIK</label><input class="form-control" name="signer_id" value="<?= bp_h(bp_config('signer_id')) ?>" required></div>
          <div class="form-group col-12"><label>Gambar Tanda Tangan</label><input type="file" class="form-control-file" name="signature" accept="image/png,image/jpeg"><small class="form-text text-muted">PNG/JPG, maksimum 2 MB. Kosongkan untuk mempertahankan gambar saat ini.</small></div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" id="bpSetupSave">Simpan Pengaturan</button></div>
    </form>
  </div></div>
</div>
<?php endif; ?>

<div class="modal fade" id="bpReviewModal" tabindex="-1" role="dialog" aria-labelledby="bpReviewModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="bpReviewModalTitle">Verifikasi Bebas Pustaka</h5>
      </div>
      <div class="modal-body">
        <div class="row mb-3"><div class="col-5 text-muted">Nama</div><div class="col-7"><strong id="bpReviewMember"></strong></div>
          <div class="col-5 text-muted">ID Anggota</div><div class="col-7" id="bpReviewMemberId"></div>
          <div class="col-5 text-muted">Pinjaman aktif</div><div class="col-7" id="bpReviewLoans"></div>
          <div class="col-5 text-muted">Saldo denda</div><div class="col-7" id="bpReviewFines"></div></div>
        <div id="bpReviewMessage" class="alert alert-info mb-0">Klik Verifikasi Sekarang untuk memeriksa ulang data terbaru dari sistem sirkulasi.</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal" id="bpReviewCancel">Batal</button>
        <button type="button" class="btn btn-primary" id="bpReviewConfirm">Verifikasi Sekarang</button>
        <button type="button" class="btn btn-secondary d-none" data-dismiss="modal" id="bpReviewClose">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script>
(function ($) {
  var activeForm = null;
  var processed = false;
  var pluginUrl = <?= json_encode($pluginUrl) ?>;

  function loadPlugin(extra) {
    var url = pluginUrl + (extra ? '&' + extra : '');
    var main = $('#mainContent');
    if (typeof main.simbioAJAX === 'function') main.simbioAJAX(url, {method: 'get'});
    else main.load(url);
  }

  $('#bpSearchForm').off('submit.bp').on('submit.bp', function (event) {
    event.preventDefault();
    loadPlugin($.param({keywords: $(this).find('[name="keywords"]').val(), page: 1}));
  });
  $('#bpResetSearch').off('click.bp').on('click.bp', function () { loadPlugin('page=1'); });
  $('.bp-page-link').off('click.bp').on('click.bp', function (event) {
    event.preventDefault();
    loadPlugin($.param({keywords: <?= json_encode($keyword) ?>, page: $(this).data('page')}));
  });

  $('.bp-review-button').off('click.bp').on('click.bp', function () {
    activeForm = $(this).closest('form');
    processed = false;
    $('#bpReviewMember').text($(this).data('member'));
    $('#bpReviewMemberId').text($(this).data('member-id'));
    $('#bpReviewLoans').text($(this).data('loans') + ' item');
    $('#bpReviewFines').text('Rp' + Number($(this).data('fines')).toLocaleString('id-ID'));
    $('#bpReviewMessage').removeClass('alert-success alert-danger alert-warning').addClass('alert-info').text('Klik Verifikasi Sekarang untuk memeriksa ulang data terbaru dari sistem sirkulasi.');
    $('#bpReviewCancel, #bpReviewConfirm').removeClass('d-none').prop('disabled', false);
    $('#bpReviewConfirm').text('Verifikasi Sekarang');
    $('#bpReviewClose').addClass('d-none');
    $('#bpReviewModal').modal('show');
  });

  $('#bpReviewConfirm').off('click.bp').on('click.bp', function () {
    if (!activeForm) return;
    $(this).prop('disabled', true).text('Memeriksa...');
    $('#bpReviewCancel').prop('disabled', true);
    $('#bpReviewMessage').removeClass('alert-success alert-danger alert-warning').addClass('alert-info').text('Sedang memeriksa pinjaman aktif dan saldo denda terbaru...');
    $.ajax({
      url: activeForm.attr('action'),
      method: 'POST',
      data: activeForm.serialize(),
      dataType: 'json'
    }).done(function (response) {
      processed = true;
      var type = response.type || (response.success ? 'success' : 'danger');
      $('#bpReviewMember').text(response.member || $('#bpReviewMember').text());
      $('#bpReviewMemberId').text(response.member_id || $('#bpReviewMemberId').text());
      if (response.active_loans !== null) $('#bpReviewLoans').text(response.active_loans + ' item');
      if (response.fine_balance !== null) $('#bpReviewFines').text('Rp' + Number(response.fine_balance).toLocaleString('id-ID'));
      var detail = response.decision === 'DISETUJUI'
        ? 'DISETUJUI — Anggota dinyatakan bebas pustaka. Surat PDF sekarang tersedia di Member Area.'
        : (response.decision === 'DITOLAK'
          ? 'DITOLAK — Masih terdapat tanggungan. Mahasiswa harus menyelesaikannya di perpustakaan sebelum mengajukan kembali.'
          : response.message);
      $('#bpReviewMessage').removeClass('alert-info alert-success alert-danger alert-warning').addClass('alert-' + type).text(detail + (response.message ? ' ' + response.message : ''));
      $('#bpReviewCancel, #bpReviewConfirm').addClass('d-none');
      $('#bpReviewClose').removeClass('d-none');
    }).fail(function () {
      $('#bpReviewMessage').removeClass('alert-info').addClass('alert-danger').text('Verifikasi gagal diproses. Tidak ada perubahan status. Silakan coba lagi.');
      $('#bpReviewConfirm').prop('disabled', false).text('Coba Lagi');
      $('#bpReviewCancel').prop('disabled', false);
    });
  });

  $('#bpSetupForm').off('submit.bp').on('submit.bp', function (event) {
    event.preventDefault();
    var form = this;
    var button = $('#bpSetupSave').prop('disabled', true).text('Menyimpan...');
    $('#bpSetupResult').empty();
    $.ajax({url: form.action, method: 'POST', data: new FormData(form), processData: false, contentType: false, dataType: 'json'})
      .done(function (response) {
        $('#bpSetupResult').empty().append($('<div>').addClass('alert alert-' + (response.type || 'success')).text(response.message));
        button.prop('disabled', false).text('Simpan Pengaturan');
      }).fail(function () {
        $('#bpSetupResult').html('<div class="alert alert-danger">Pengaturan gagal disimpan. Periksa izin folder gambar dan coba lagi.</div>');
        button.prop('disabled', false).text('Simpan Pengaturan');
      });
  });

  $('#bpReviewModal').off('hidden.bs.modal.bp').on('hidden.bs.modal.bp', function () {
    if (!processed) return;
    loadPlugin(<?= json_encode(http_build_query(['keywords' => $keyword, 'page' => $page])) ?>);
  });
})(jQuery);
</script>

