<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\Master;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/** Staff accounts are made on the server only; there is no sign-up page for them. */
class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email} {--name=} {--reviewer : Can review registrations but not suspend accounts}';

    protected $description = 'Create a Wheeltrack admin panel login';

    public function handle(): int
    {
        $data = [
            'email' => strtolower($this->argument('email')),
            'name' => $this->option('name') ?: $this->ask('Name'),
            'password' => $this->secret('Password (at least 12 characters)'),
        ];
        $validator = Validator::make($data, [
            'email' => ['required', 'email', 'unique:admins,email'],
            'name' => ['required', 'max:150'],
            'password' => ['required', 'min:12'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        Admin::create($data + ['role_id' => Master::idByCode('roles', $this->option('reviewer') ? 'platform_reviewer' : 'platform_admin')]);
        $this->info("Admin {$data['email']} created. Log in at /admin/login");

        return self::SUCCESS;
    }
}
