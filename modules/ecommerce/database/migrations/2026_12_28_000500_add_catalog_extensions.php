<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ecommerce_products', function (Blueprint $table) {
            $table->timestamp('publish_at')->nullable();
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
        });

        Schema::table('ecommerce_product_translations', function (Blueprint $table) {
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
        });

        Schema::create('ecommerce_tags', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug', 190)->unique();
            $table->timestamps();
        });

        Schema::create('ecommerce_product_tag', function (Blueprint $table) {
            $table->uuid('product_id');
            $table->uuid('tag_id');

            $table->primary(['product_id', 'tag_id']);
            $table->foreign('product_id')->references('id')->on('ecommerce_products')->cascadeOnDelete();
            $table->foreign('tag_id')->references('id')->on('ecommerce_tags')->cascadeOnDelete();
        });

        Schema::create('ecommerce_product_relations', function (Blueprint $table) {
            $table->id();
            $table->uuid('product_id');
            $table->uuid('related_product_id');
            $table->string('type', 20);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'related_product_id', 'type'], 'ecommerce_product_relation_unique');
            $table->foreign('product_id')->references('id')->on('ecommerce_products')->cascadeOnDelete();
            $table->foreign('related_product_id')->references('id')->on('ecommerce_products')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_product_relations');
        Schema::dropIfExists('ecommerce_product_tag');
        Schema::dropIfExists('ecommerce_tags');

        Schema::table('ecommerce_product_translations', function (Blueprint $table) {
            $table->dropColumn(['meta_title', 'meta_description']);
        });

        Schema::table('ecommerce_products', function (Blueprint $table) {
            $table->dropColumn(['publish_at', 'rating_avg', 'rating_count']);
        });
    }
};
