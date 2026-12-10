<?php

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:create-admin', function () {
    if (User::query()->where('role', 'admin')->exists()) {
        $this->error('An administrator already exists.');

        return Command::FAILURE;
    }

    $email = strtolower(trim($this->ask('Administrator email')));
    $password = $this->secret('Password (at least 8 characters)');
    $passwordConfirmation = $this->secret('Confirm password');

    $validator = Validator::make(
        ['email' => $email, 'password' => $password],
        [
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ],
    );

    if ($validator->fails() || $password !== $passwordConfirmation) {
        $this->error($validator->errors()->first() ?: 'The passwords did not match.');

        return Command::FAILURE;
    }

    User::query()->create([
        'name' => 'Administrator',
        'email' => $email,
        'password' => Hash::make($password),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->info('Administrator account created.');

    return Command::SUCCESS;
})->purpose('Create the first administrator from a private terminal prompt');

Schedule::command('attendance:send-lunch-break-reminders')
    ->weekdays()
    ->at('12:00')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();
