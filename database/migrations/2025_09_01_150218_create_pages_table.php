<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
      Schema::create('pages', function (Blueprint $table) {
        $table->id();
        $table->string('type'); // terms, privacy, about ...
        $table->string('locale')->default('en'); 
        $table->string('title');
        $table->longText('content');
        $table->integer('order')->default(0);
        $table->timestamps();
        $table->unique(['type', 'locale']); 
    });


    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};