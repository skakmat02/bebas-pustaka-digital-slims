<?php

use SLiMS\Table\Schema;
use SLiMS\Table\Blueprint;

class AddRequestWorkflow extends \SLiMS\Migration\Migration
{
    public function up()
    {
        if (!Schema::hasColumn('bebas_pustaka_certificate', 'requested_at')) {
            Schema::table('bebas_pustaka_certificate', function (Blueprint $table) {
                $table->datetime('requested_at')->nullable()->after('issued_at')->add();
            });
        }
        if (!Schema::hasColumn('bebas_pustaka_certificate', 'reviewed_at')) {
            Schema::table('bebas_pustaka_certificate', function (Blueprint $table) {
                $table->datetime('reviewed_at')->nullable()->after('requested_at')->add();
            });
        }
        if (!Schema::hasColumn('bebas_pustaka_certificate', 'review_note')) {
            Schema::table('bebas_pustaka_certificate', function (Blueprint $table) {
                $table->text('review_note')->nullable()->after('reviewed_at')->add();
            });
        }
    }

    public function down()
    {
        // Non-destruktif: kolom dan data workflow dipertahankan saat rollback.
    }
}
