<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Administrator-authored, display-only rules shown through the "Rules" button.
 *
 * A rule is addressed by where it appears: pageKey is the CASL subject / route
 * name ('salary-emp-details'), tabKey is the tab inside that page ('work') and is
 * NULL for a rule that belongs to the whole page. Several rules may share the
 * same page/tab - the modal lists them all in title order.
 *
 * formButtonID is the optional link to a row in form_button_master: it records
 * which button an administrator attached the rule to, so the rule can be traced
 * back to the ACL button that surfaces it. It is nullable and set to NULL if the
 * button is later removed, so deleting a button never deletes rules.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_rules', function (Blueprint $table) {
            $table->id('ruleID');
            $table->string('ruleTitle', 100);
            $table->string('pageKey', 100);
            $table->string('tabKey', 60)->nullable();
            $table->text('ruleContent');
            $table->unsignedBigInteger('formButtonID')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->timestamp('modifiedDateTime')->nullable();

            $table->foreign('formButtonID')->references('formButtonID')->on('form_button_master')->nullOnDelete();

            // Serves the modal lookup (page + tab + active) on every Rules click.
            $table->index(['pageKey', 'tabKey', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_rules');
    }
};
