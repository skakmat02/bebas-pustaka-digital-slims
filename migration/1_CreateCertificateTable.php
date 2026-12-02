<?php

use SLiMS\Table\Schema;
use SLiMS\Table\Blueprint;

class CreateCertificateTable extends \SLiMS\Migration\Migration
{
    public function up()
    {
        Schema::create('bebas_pustaka_certificate', function (Blueprint $table) {
            $table->engine = 'MyISAM';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->autoIncrement('id');
            $table->string('token', 64)->notNull()->index('token');
            $table->string('letter_number', 80)->notNull()->index('letter_number');
            $table->string('member_id', 50)->notNull()->index('member_id');
            $table->string('member_name', 255)->notNull();
            $table->string('institution', 255)->nullable();
            $table->datetime('issued_at')->notNull()->index('issued_at');
            $table->datetime('requested_at')->nullable();
            $table->datetime('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->date('valid_until')->nullable();
            $table->string('status', 20)->notNull()->index('status');
            $table->string('issued_by', 100)->nullable();
            $table->datetime('revoked_at')->nullable();
            $table->text('revoke_reason')->nullable();
        });
    }

    public function down()
    {
        // Sengaja tidak menghapus tabel. Riwayat pengajuan dan surat harus
        // tetap tersimpan ketika plugin dinonaktifkan atau migrasi di-rollback.
    }
}

