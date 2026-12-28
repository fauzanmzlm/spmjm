<?php

use App\Models\NurseSeparation;
use App\Models\User;
use App\Support\NurseStatusCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Separations used to close the nurse's account. They now keep it, limited to the nurse's own profile and
     * applications, so accounts closed that way are reopened with the same limits.
     */
    public function up(): void
    {
        $closed = DB::table('nurse_separations')
            ->join('nurses', 'nurses.id', '=', 'nurse_separations.nurse_id')
            ->join('users', 'users.nurse_id', '=', 'nurses.id')
            ->where('nurse_separations.user_was_active', true)
            ->where('nurses.current_status', '!=', NurseStatusCatalog::MENINGGAL)
            ->where('users.is_active', false)
            ->get(['nurse_separations.id as separation_id', 'users.id as user_id', 'users.role']);

        foreach ($closed as $account) {
            $separation = NurseSeparation::query()->findOrFail($account->separation_id);
            $separation->update(['user_previous_roles' => ($separation->user_previous_roles ?? []) + [$account->user_id => $account->role]]);

            $user = User::query()->findOrFail($account->user_id);
            $user->forceFill(['is_active' => true])->save();
            $user->assumeRole('nurse');
        }
    }

    /**
     * The accounts stay open: which of them were closed before is no longer known.
     */
    public function down(): void {}
};
