<?php

use SLiMS\Table\Schema;
use SLiMS\Table\Blueprint;

class CreateSettingTable extends \SLiMS\Migration\Migration
{
    public function up()
    {
        Schema::create('bebas_pustaka_setting', function (Blueprint $table) {
            $table->engine = 'MyISAM';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->autoIncrement('id');
            $table->string('setting_key', 100)->notNull()->index('setting_key');
            $table->text('setting_value')->nullable();
            $table->datetime('updated_at')->nullable();
        });
    }

    public function down()
    {
        // Non-destruktif: pengaturan dipertahankan ketika plugin dinonaktifkan.
    }
}
