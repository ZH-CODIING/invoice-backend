<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('taxpayers', function (Blueprint $table) {
            $table->id();
            $table->string('vat_registration_number')->unique();
            $table->string('establishment_name');
            $table->string('establishment_name_en')->nullable();
            $table->string('city');
            $table->string('street');
            $table->string('building_number');
            $table->string('postal_code');
            $table->string('phone');
            $table->string('email');
            $table->string('industry_classification_code');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('taxpayers');
    }
};