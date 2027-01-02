<?php
namespace App\Console\Commands;
use App\Models\{Role, Tenant, User};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProvisionAcademy extends Command
{
    protected $signature = 'coursiq:provision {slug} {email}';
    protected $description = 'Create an academy and its first administrator';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));
        $slug = $this->argument('slug');
        $password = $this->secret('New admin password (14–72 bytes)');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[a-z0-9-]{2,80}$/D', $slug)
            || strlen((string)$password) < 14 || strlen($password) > 72 || $password !== $this->secret('Confirm password')) {
            $this->error('Check the email, academy slug and password confirmation.');
            return self::FAILURE;
        }
        DB::transaction(function () use ($email, $slug, $password) {
            $role = Role::whereNull('tenant_id')->where('slug','admin')->firstOrFail();
            $tenant = Tenant::create(['name'=>$slug,'slug'=>$slug,'status'=>'active','billing_email'=>$email]);
            $admin = User::create(['email'=>$email,'password'=>$password,'tenant_id'=>$tenant->id,
                'first_name'=>'Academy','last_name'=>'Administrator','status'=>'active']);
            $admin->roles()->attach($role->id);
            $tenant->update(['owner_user_id'=>$admin->id]);
        });
        $this->info('Administrator created. Sign in and verify the email address.');
        return self::SUCCESS;
    }
}
