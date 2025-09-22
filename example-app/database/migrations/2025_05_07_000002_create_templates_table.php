<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up() {
        Schema::create('templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('subject');
            $table->longText('body_html')->nullable();
            $table->longText('body_plain')->nullable();
            $table->timestamps();
        });
    }

    public function down() {
        Schema::dropIfExists('templates');
    }
};
