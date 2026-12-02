
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $courses = DB::table('courses')->get();

        foreach ($courses as $course) {
            if (preg_match('/^[0-9]+/', $course->duration, $matches)) {
                DB::table('courses')
                    ->where('id', $course->id)
                    ->update(['duration' => (int) $matches[0]]);
            }
        }

        Schema::table('courses', function (Blueprint $table) {
            $table->integer('duration')->change();
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('duration')->change();
        });
    }
};

