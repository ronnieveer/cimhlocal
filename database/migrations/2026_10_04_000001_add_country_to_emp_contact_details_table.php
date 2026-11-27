<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add emp_contact_details.countryID so the contact block can offer Country as a
 * master dropdown next to State, the same way stateID already links to
 * state_master.
 *
 * Nullable so the existing contact rows stay valid and simply report no country
 * until one is chosen. permanentAddress and permanentPincode are intentionally
 * left in place: the contact form no longer edits them, but the columns are not
 * dropped here so no existing data is destroyed by the migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emp_contact_details', function (Blueprint $table) {
            $table->unsignedBigInteger('countryID')->nullable()->after('stateID');
            $table->index('countryID');
        });
    }

    public function down(): void
    {
        Schema::table('emp_contact_details', function (Blueprint $table) {
            $table->dropIndex(['countryID']);
            $table->dropColumn('countryID');
        });
    }
};
