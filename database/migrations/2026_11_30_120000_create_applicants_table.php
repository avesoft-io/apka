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
        Schema::create('applicants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->timestamps();

            $table->unique(['organization_id', 'name']);
        });

        Schema::create('applicant_office_action', function (Blueprint $table) {
            $table->id();
            $table->foreignId('office_action_id')->constrained()->cascadeOnDelete();
            $table->foreignId('applicant_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');

            $table->unique(['office_action_id', 'applicant_id']);
        });

        $this->copyExistingNames();

        Schema::table('office_actions', function (Blueprint $table) {
            $table->dropColumn('applicant_names');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('office_actions', function (Blueprint $table) {
            $table->json('applicant_names')->nullable();
        });

        $rows = DB::table('applicant_office_action')
            ->join('applicants', 'applicants.id', '=', 'applicant_office_action.applicant_id')
            ->orderBy('applicant_office_action.office_action_id')
            ->orderBy('applicant_office_action.position')
            ->get([
                'applicant_office_action.office_action_id',
                'applicants.name',
            ]);

        $names = [];

        foreach ($rows as $row) {
            $names[$row->office_action_id][] = $row->name;
        }

        foreach ($names as $officeActionId => $officeActionNames) {
            DB::table('office_actions')
                ->where('id', $officeActionId)
                ->update(['applicant_names' => json_encode($officeActionNames)]);
        }

        Schema::dropIfExists('applicant_office_action');
        Schema::dropIfExists('applicants');
    }

    private function copyExistingNames(): void
    {
        $officeActions = DB::table('office_actions')
            ->whereNotNull('applicant_names')
            ->get(['id', 'organization_id', 'applicant_names']);

        foreach ($officeActions as $officeAction) {
            $decoded = json_decode((string) $officeAction->applicant_names, true);

            if (! is_array($decoded)) {
                continue;
            }

            $position = 0;
            $seen = [];

            foreach ($decoded as $name) {
                if (! is_string($name)) {
                    continue;
                }

                $name = trim($name);

                if ($name === '' || isset($seen[$name])) {
                    continue;
                }

                $seen[$name] = true;
                $applicantId = DB::table('applicants')
                    ->where('organization_id', $officeAction->organization_id)
                    ->where('name', $name)
                    ->value('id');

                if (! is_numeric($applicantId)) {
                    $applicantId = DB::table('applicants')->insertGetId([
                        'organization_id' => $officeAction->organization_id,
                        'name' => $name,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('applicant_office_action')->insert([
                    'office_action_id' => $officeAction->id,
                    'applicant_id' => $applicantId,
                    'position' => $position,
                ]);
                $position++;
            }
        }
    }
};
