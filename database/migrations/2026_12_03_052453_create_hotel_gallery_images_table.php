<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('hotel_gallery_images')) {
            Schema::create('hotel_gallery_images', function (Blueprint $table) {
                $table->id();
                $table->string('category', 60)->default('Rooms'); // Rooms, Lobby & Pool, Dining, Exterior
                $table->string('title', 150)->nullable();
                $table->string('image_path');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_gallery_images');
    }
};