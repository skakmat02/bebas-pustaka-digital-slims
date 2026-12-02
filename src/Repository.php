<?php

class BpRepository
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function member($memberId)
    {
        $stmt = $this->db->prepare(
            'SELECT m.member_id, m.member_name, m.inst_name, m.member_email, '
            . 'm.member_since_date, m.expire_date, mt.member_type_name '
            . 'FROM member m LEFT JOIN mst_member_type mt ON m.member_type_id=mt.member_type_id '
            . 'WHERE m.member_id=? LIMIT 1'
        );
        $stmt->bind_param('s', $memberId);
        $stmt->execute();
        return $this->fetchOne($stmt);
    }

    public function obligations($memberId)
    {
        $stmt = $this->db->prepare(
            'SELECT (SELECT COUNT(*) FROM loan WHERE member_id=? AND is_lent=1 AND is_return=0) active_loans, '
            . 'COALESCE((SELECT SUM(debet-credit) FROM fines WHERE member_id=?), 0) fine_balance'
        );
        $stmt->bind_param('ss', $memberId, $memberId);
        $stmt->execute();
        $row = $this->fetchOne($stmt);
        return [
            'active_loans' => (int) ($row['active_loans'] ?? 0),
            'fine_balance' => max(0, (int) ($row['fine_balance'] ?? 0)),
        ];
    }

    public function certificateByToken($token)
    {
        $stmt = $this->db->prepare('SELECT * FROM bebas_pustaka_certificate WHERE token=? LIMIT 1');
        $stmt->bind_param('s', $token);
        $stmt->execute();
        return $this->fetchOne($stmt);
    }

    public function requestById($id)
    {
        $stmt = $this->db->prepare('SELECT * FROM bebas_pustaka_certificate WHERE id=? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $this->fetchOne($stmt);
    }

    public function latestForMember($memberId)
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM bebas_pustaka_certificate WHERE member_id=? ORDER BY id DESC LIMIT 1'
        );
        $stmt->bind_param('s', $memberId);
        $stmt->execute();
        return $this->fetchOne($stmt);
    }

    public function request(array $member)
    {
        $token = bin2hex(random_bytes(24));
        $requestNumber = 'REQ-' . strtoupper(substr($token, 0, 12));
        $stmt = $this->db->prepare(
            "INSERT INTO bebas_pustaka_certificate "
            . "(token, letter_number, member_id, member_name, institution, issued_at, requested_at, status) "
            . "VALUES (?, ?, ?, ?, ?, NOW(), NOW(), 'pending')"
        );
        $institution = (string) ($member['inst_name'] ?? '');
        $memberId = (string) $member['member_id'];
        $memberName = (string) $member['member_name'];
        $stmt->bind_param('sssss', $token, $requestNumber, $memberId, $memberName, $institution);
        if (!$stmt->execute()) {
            throw new RuntimeException('Gagal menyimpan pengajuan: ' . $stmt->error);
        }
        return $this->certificateByToken($token);
    }

    public function approve($id, $reviewer)
    {
        $number = $this->nextNumber();
        $validDays = (int) bp_config('valid_days', 0);
        $validUntil = $validDays > 0 ? date('Y-m-d', strtotime('+' . $validDays . ' days')) : null;
        $stmt = $this->db->prepare(
            "UPDATE bebas_pustaka_certificate SET letter_number=?, issued_at=NOW(), valid_until=?, "
            . "status='approved', issued_by=?, reviewed_at=NOW(), review_note='Tidak ada pinjaman aktif dan saldo denda Rp0' "
            . "WHERE id=? AND status='pending'"
        );
        $stmt->bind_param('sssi', $number, $validUntil, $reviewer, $id);
        if (!$stmt->execute()) {
            throw new RuntimeException('Gagal menyetujui pengajuan: ' . $stmt->error);
        }
        return $this->requestById($id);
    }

    public function reject($id, $reviewer, $reason)
    {
        $stmt = $this->db->prepare(
            "UPDATE bebas_pustaka_certificate SET status='rejected', issued_by=?, reviewed_at=NOW(), review_note=? "
            . "WHERE id=? AND status='pending'"
        );
        $stmt->bind_param('ssi', $reviewer, $reason, $id);
        if (!$stmt->execute()) {
            throw new RuntimeException('Gagal menolak pengajuan: ' . $stmt->error);
        }
        return $this->requestById($id);
    }

    public function requests($keyword = '', $page = 1, $perPage = 15)
    {
        $perPage = max(5, min(50, (int) $perPage));
        $page = max(1, (int) $page);
        $offset = ($page - 1) * $perPage;
        $like = '%' . trim((string) $keyword) . '%';
        $where = trim((string) $keyword) === '' ? '' : 'WHERE c.member_id LIKE ? OR c.member_name LIKE ? OR c.letter_number LIKE ?';
        $sql = "SELECT c.*, "
            . "(SELECT COUNT(*) FROM loan l WHERE l.member_id=c.member_id AND l.is_lent=1 AND l.is_return=0) active_loans, "
            . "COALESCE((SELECT SUM(f.debet-f.credit) FROM fines f WHERE f.member_id=c.member_id),0) fine_balance "
            . "FROM bebas_pustaka_certificate c "
            . $where . " ORDER BY FIELD(c.status,'pending','rejected','approved','valid'), c.id DESC LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        if ($where !== '') {
            $stmt->bind_param('sss', $like, $like, $like);
        }
        $stmt->execute();
        return $this->fetchAll($stmt);
    }

    public function requestCount($keyword = '')
    {
        $keyword = trim((string) $keyword);
        if ($keyword === '') {
            $result = $this->db->query('SELECT COUNT(*) total FROM bebas_pustaka_certificate');
            $row = $result ? $result->fetch_assoc() : ['total' => 0];
            return (int) $row['total'];
        }
        $like = '%' . $keyword . '%';
        $stmt = $this->db->prepare('SELECT COUNT(*) total FROM bebas_pustaka_certificate WHERE member_id LIKE ? OR member_name LIKE ? OR letter_number LIKE ?');
        $stmt->bind_param('sss', $like, $like, $like);
        $stmt->execute();
        $row = $this->fetchOne($stmt);
        return (int) ($row['total'] ?? 0);
    }

    public function saveSettings(array $settings)
    {
        $delete = $this->db->prepare('DELETE FROM bebas_pustaka_setting WHERE setting_key=?');
        $insert = $this->db->prepare('INSERT INTO bebas_pustaka_setting (setting_key, setting_value, updated_at) VALUES (?, ?, NOW())');
        foreach ($settings as $key => $value) {
            $key = (string) $key;
            $value = (string) $value;
            $delete->bind_param('s', $key);
            $delete->execute();
            $insert->bind_param('ss', $key, $value);
            if (!$insert->execute()) {
                throw new RuntimeException('Gagal menyimpan pengaturan: ' . $insert->error);
            }
        }
    }

    private function nextNumber()
    {
        $year = date('Y');
        $prefix = preg_replace('/[^A-Za-z0-9._-]/', '', (string) bp_config('letter_prefix', 'BP'));
        $stmt = $this->db->prepare("SELECT COUNT(*) total FROM bebas_pustaka_certificate WHERE YEAR(issued_at)=? AND status IN ('approved','valid')");
        $stmt->bind_param('s', $year);
        $stmt->execute();
        $row = $this->fetchOne($stmt);
        return sprintf('%s/%04d/%s', $prefix ?: 'BP', ((int) $row['total']) + 1, $year);
    }

    private function fetchOne($stmt)
    {
        $result = $stmt->get_result();
        return $result ? ($result->fetch_assoc() ?: null) : null;
    }

    private function fetchAll($stmt)
    {
        $result = $stmt->get_result();
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }
}

