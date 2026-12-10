<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
	public function up(): void
	{
		// Audit rows must outlive what they describe, so neither key cascades.
		Schema::create('pool_url_changes', function (Blueprint $table) {
			$table->id();
			$table->foreignId('miner_id')->constrained()->restrictOnDelete();
			$table->foreignId('user_id')->constrained()->restrictOnDelete();
			// No old value: the miner was added. No new value: it was deleted.
			$table->string('old_pool_url')->nullable();
			$table->string('new_pool_url')->nullable();
			$table->string('ip_address', 45)->nullable();
			$table->dateTime('created_at');
		});
	}

	public function down(): void
	{
		Schema::dropIfExists('pool_url_changes');
	}
};
