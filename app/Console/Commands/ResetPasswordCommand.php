<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class ResetPasswordCommand extends Command
{
    protected $signature = 'osac:reset-password {email : Email of the account}';

    protected $description = 'Emergency: set a new password for an account (run on the computer where the system is installed)';

    public function handle()
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No account with that email. Accounts that exist:');
            foreach (User::orderBy('id')->get() as $u) {
                $this->line('  ' . $u->email . ($u->is_admin ? '  (admin)' : ''));
            }

            return 1;
        }

        $password = $this->secret('New password (at least 8 characters, you will not see what you type)');
        if (strlen((string) $password) < 8) {
            $this->error('Password is too short. Nothing was changed.');

            return 1;
        }
        if ($password !== $this->secret('Type the new password again')) {
            $this->error('The two passwords are not the same. Nothing was changed.');

            return 1;
        }

        $user->password = Hash::make($password);
        $user->save();

        try {
            AuditLog::record('reset_password', $user, null, null, 'Password reset from the command line (osac:reset-password)');
        } catch (\Throwable $e) {
            // the password is already changed; the log is best effort
        }

        $this->info('Done. ' . $user->email . ' can now log in with the new password.');

        return 0;
    }
}
