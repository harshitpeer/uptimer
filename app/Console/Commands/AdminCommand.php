<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Services\AccountCreator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\info;
use function Laravel\Prompts\note;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('uptimer:admin
    {--name= : Full name}
    {--email= : Email address used to log in}
    {--password= : Password. Left out, one is made up and printed. UPTIMER_ADMIN_PASSWORD works too}')]
#[Description('Create an admin account, or make an existing account an admin and reset its password')]
class AdminCommand extends Command
{
    public function handle(AccountCreator $accounts): int
    {
        $email = $this->option('email') ?? ($this->input->isInteractive()
            ? text('Admin email address', required: true, validate: $this->emailProblem(...))
            : null);
        $email = Str::lower(trim((string) $email));

        if ($problem = $this->emailProblem($email)) {
            $this->components->error($problem.' Pass it with --email.');

            return self::FAILURE;
        }

        $user = User::firstWhere('email', $email);

        if ($user !== null && $this->input->isInteractive()
            && ! confirm("{$email} already has an account. Make it an admin and set a new password?")) {
            return self::SUCCESS;
        }

        $name = $user?->name ?? $this->option('name') ?? ($this->input->isInteractive()
            ? text('Your name', required: true, validate: fn (string $value) => mb_strlen(trim($value)) < 2 ? 'Enter at least 2 characters.' : null)
            : 'Admin');

        $given = $this->option('password') ?? (getenv('UPTIMER_ADMIN_PASSWORD') ?: null) ?? ($this->input->isInteractive()
            ? password('Password', hint: 'At least 8 characters, with a letter and a number. Leave empty to have one made for you.',
                validate: fn (string $value) => $value === '' ? null : $this->passwordProblem($value))
            : null);
        $password = $given ?: Str::password(16, symbols: false);

        if ($problem = $this->passwordProblem($password)) {
            $this->components->error($problem);

            return self::FAILURE;
        }

        if ($user !== null) {
            $user->forceFill(['role' => Role::Admin, 'password' => $password, 'remember_token' => Str::random(60)])->save();
        } else {
            $accounts->create(trim($name), $email, $password, Role::Admin);
        }

        info("Admin account ready: {$email}");

        if (! $given) {
            note("Password: {$password}\nSave it now. It won’t be shown again.");
        }

        return self::SUCCESS;
    }

    private function emailProblem(string $value): ?string
    {
        return filter_var(trim($value), FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.';
    }

    private function passwordProblem(string $value): ?string
    {
        return strlen($value) >= 8 && preg_match('/\pL/u', $value) && preg_match('/\d/', $value)
            ? null
            : 'Use at least 8 characters with a letter and a number.';
    }
}
