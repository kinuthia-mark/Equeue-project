<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 | Moves the business name, services and counters into the database so they
 | can be edited in the browser, and restarts ticket numbers each day.
 */
return new class extends Migration
{
    /** The services that used to be fixed in config/services_list.php. */
    private const OLD_SERVICES = [
        ['passport-application', 'Passport application', 'PA'],
        ['passport-renewal', 'Passport renewal', 'PR'],
        ['visa-application', 'Visa application', 'VA'],
        ['permit-renewal', 'Permit renewal', 'WP'],
        ['status-inquiry', 'Status inquiry', 'SI'],
    ];

    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('business_name');
            $table->string('accent', 7)->default('#FFB000');
            $table->boolean('accepting')->default(true);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('prefix', 3)->unique();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('counters', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('counter_service', function (Blueprint $table) {
            $table->foreignId('counter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->primary(['counter_id', 'service_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
            $table->boolean('active')->default(true);
        });

        Schema::table('queue_entries', function (Blueprint $table) {
            $table->dropUnique(['queue_number']);
            $table->string('name')->nullable()->change();
            $table->string('email')->nullable()->change();
            $table->date('queue_date')->nullable();
            $table->unsignedBigInteger('counter_id')->nullable()->index();
            $table->timestamp('last_called_at')->nullable();
        });

        DB::table('queue_entries')->update([
            'queue_date' => DB::raw('date(created_at)'),
            'last_called_at' => DB::raw('called_at'),
        ]);

        Schema::table('queue_entries', function (Blueprint $table) {
            $table->unique(['queue_date', 'queue_number']);
        });

        DB::table('settings')->insert(['business_name' => config('app.name'), 'created_at' => now(), 'updated_at' => now()]);

        // Only an install that is already in use keeps the old services.
        if (DB::table('users')->exists() || DB::table('queue_entries')->exists()) {
            $this->keepOldSetup();
        }
    }

    private function keepOldSetup(): void
    {
        // Every officer could do everything before, so nobody loses access.
        DB::table('users')->update(['is_admin' => true]);

        $counter = DB::table('counters')->insertGetId(['name' => 'Counter 1', 'created_at' => now(), 'updated_at' => now()]);

        foreach (self::OLD_SERVICES as $sort => [$slug, $name, $prefix]) {
            $service = DB::table('services')->insertGetId(
                compact('slug', 'name', 'prefix', 'sort') + ['created_at' => now(), 'updated_at' => now()]
            );
            DB::table('counter_service')->insert(['counter_id' => $counter, 'service_id' => $service]);
        }

        DB::table('queue_entries')->where('status', 'in_service')->update(['counter_id' => $counter]);
    }

    public function down(): void
    {
        // Numbers may repeat across days by now, so the old all-time unique
        // rule on queue_number is not restored, and empty names stay allowed.
        Schema::table('queue_entries', function (Blueprint $table) {
            $table->dropUnique(['queue_date', 'queue_number']);
            $table->dropIndex(['counter_id']);
            $table->dropColumn(['queue_date', 'counter_id', 'last_called_at']);
            $table->index('queue_number', 'queue_entries_queue_number_unique');
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_admin', 'active']));
        Schema::dropIfExists('counter_service');
        Schema::dropIfExists('counters');
        Schema::dropIfExists('services');
        Schema::dropIfExists('settings');
    }
};
