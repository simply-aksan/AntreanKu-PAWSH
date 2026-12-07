<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'deleted_at')) {
                $table->softDeletes();
            }

            $table->longText('avatar')->nullable()->change();
        });

        Schema::table('services', function (Blueprint $table): void {
            if (! Schema::hasColumn('services', 'deleted_at')) {
                $table->softDeletes();
            }

            $table->unsignedBigInteger('price')->change();
        });

        Schema::table('staff_profiles', function (Blueprint $table): void {
            if (! Schema::hasColumn('staff_profiles', 'deleted_at')) {
                $table->softDeletes();
            }

            $table->longText('avatar')->nullable()->change();
        });

        Schema::table('appointments', function (Blueprint $table): void {
            if (! Schema::hasColumn('appointments', 'service_name')) {
                $table->string('service_name')->nullable()->after('service_id');
            }

            if (! Schema::hasColumn('appointments', 'service_price')) {
                $table->unsignedBigInteger('service_price')->nullable()->after('service_name');
            }

            $table->index(['booking_date', 'ticket_number'], 'idx_appointments_date_ticket');
        });

        Schema::table('transactions', function (Blueprint $table): void {
            $table->unsignedBigInteger('amount')->change();
        });

        // Backfill immutable service name & price snapshots for existing appointments
        $servicesById = DB::table('services')->pluck('name', 'id');
        $pricesById = DB::table('services')->pluck('price', 'id');

        DB::table('appointments')
            ->whereNull('service_name')
            ->orderBy('id')
            ->chunkById(100, function ($rows) use ($servicesById, $pricesById): void {
                foreach ($rows as $row) {
                    $serviceName = $servicesById[$row->service_id] ?? null;
                    $servicePrice = $pricesById[$row->service_id] ?? null;

                    if ($serviceName !== null || $servicePrice !== null) {
                        DB::table('appointments')
                            ->where('id', $row->id)
                            ->update([
                                'service_name' => $serviceName,
                                'service_price' => $servicePrice,
                            ]);
                    }
                }
            });

        // Harden PostgreSQL foreign key constraints from CASCADE to RESTRICT to protect financial ledger
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE staff_profiles DROP CONSTRAINT IF EXISTS staff_profiles_user_id_foreign');
            DB::statement('ALTER TABLE staff_profiles ADD CONSTRAINT staff_profiles_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT');

            DB::statement('ALTER TABLE appointments DROP CONSTRAINT IF EXISTS appointments_staff_id_foreign');
            DB::statement('ALTER TABLE appointments ADD CONSTRAINT appointments_staff_id_foreign FOREIGN KEY (staff_id) REFERENCES staff_profiles(id) ON DELETE RESTRICT');

            DB::statement('ALTER TABLE appointments DROP CONSTRAINT IF EXISTS appointments_service_id_foreign');
            DB::statement('ALTER TABLE appointments ADD CONSTRAINT appointments_service_id_foreign FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT');

            DB::statement('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS transactions_appointment_id_foreign');
            DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_appointment_id_foreign FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE RESTRICT');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS transactions_appointment_id_foreign');
            DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_appointment_id_foreign FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE');

            DB::statement('ALTER TABLE appointments DROP CONSTRAINT IF EXISTS appointments_service_id_foreign');
            DB::statement('ALTER TABLE appointments ADD CONSTRAINT appointments_service_id_foreign FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE');

            DB::statement('ALTER TABLE appointments DROP CONSTRAINT IF EXISTS appointments_staff_id_foreign');
            DB::statement('ALTER TABLE appointments ADD CONSTRAINT appointments_staff_id_foreign FOREIGN KEY (staff_id) REFERENCES staff_profiles(id) ON DELETE CASCADE');

            DB::statement('ALTER TABLE staff_profiles DROP CONSTRAINT IF EXISTS staff_profiles_user_id_foreign');
            DB::statement('ALTER TABLE staff_profiles ADD CONSTRAINT staff_profiles_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE');
        }

        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropIndex('idx_appointments_date_ticket');
            $table->dropColumn(['service_name', 'service_price']);
        });

        Schema::table('staff_profiles', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::table('services', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};
