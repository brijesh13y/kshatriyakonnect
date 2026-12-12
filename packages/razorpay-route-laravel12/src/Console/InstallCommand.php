<?php

namespace YourVendor\RazorpayRoute\Console;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'razorpay-route:install';
    protected $description = 'Publish Razorpay Route configuration and run package migrations';

    public function handle(): int
    {
        $this->call('vendor:publish', ['--tag' => 'razorpay-route-config']);
        $this->call('migrate');
        $this->components->info('Razorpay Route package installed. Configure credentials and webhook in Razorpay Dashboard.');
        return self::SUCCESS;
    }
}