<?php

class BpService
{
    private $repository;

    public function __construct(BpRepository $repository)
    {
        $this->repository = $repository;
    }

    public function eligibility($memberId)
    {
        $member = $this->repository->member(trim((string) $memberId));
        if (!$member) {
            return ['eligible' => false, 'message' => 'Anggota tidak ditemukan.', 'member' => null];
        }
        $obligations = $this->repository->obligations($member['member_id']);
        $eligible = $obligations['active_loans'] === 0 && $obligations['fine_balance'] === 0;
        $message = $eligible
            ? 'Tidak ada peminjaman aktif maupun denda yang belum lunas.'
            : sprintf(
                'Masih terdapat %d peminjaman aktif dan saldo denda Rp%s.',
                $obligations['active_loans'],
                number_format($obligations['fine_balance'], 0, ',', '.')
            );
        return compact('eligible', 'message', 'member', 'obligations');
    }

    public function submitRequest($memberId)
    {
        $member = $this->repository->member($memberId);
        if (!$member) {
            throw new DomainException('Anggota tidak ditemukan.');
        }
        $existing = $this->repository->latestForMember($memberId);
        if ($existing && in_array($existing['status'], ['pending', 'approved', 'valid'], true)) {
            return $existing;
        }
        return $this->repository->request($member);
    }

    public function review($requestId, $reviewer)
    {
        $request = $this->repository->requestById((int) $requestId);
        if (!$request || $request['status'] !== 'pending') {
            throw new DomainException('Pengajuan tidak ditemukan atau sudah diperiksa.');
        }
        $check = $this->eligibility($request['member_id']);
        if (!$check['eligible']) {
            $this->repository->reject((int) $requestId, (string) $reviewer, $check['message']);
            return ['approved' => false, 'message' => $check['message'], 'request' => $this->repository->requestById((int) $requestId), 'check' => $check];
        }
        $approved = $this->repository->approve((int) $requestId, (string) $reviewer);
        return ['approved' => true, 'message' => $check['message'], 'request' => $approved, 'check' => $check];
    }
}

