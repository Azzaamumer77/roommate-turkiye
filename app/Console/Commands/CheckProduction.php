<?php

namespace App\Console\Commands;

use App\Domains\Identity\StaffRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Run on a staging or production server before letting anyone in. Changes nothing. */
class CheckProduction extends Command
{
    protected $signature = 'app:check-production';

    protected $description = 'Report unsafe settings and test data before going live';

    public function handle(): int
    {
        $disk = (string) config('media.disk');
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.$connection.database");
        $mailer = (string) config('mail.default');

        $failures = array_keys(array_filter([
            'APP_ENV must be production or staging' => ! app()->environment('production', 'staging'),
            'APP_DEBUG must be false' => (bool) config('app.debug'),
            'APP_KEY is not set' => ! config('app.key'),
            'APP_URL must start with https://' => ! str_starts_with((string) config('app.url'), 'https://'),
            'APP_PREVIEW must be false in production' => app()->isProduction() && config('app.preview'),
            'SESSION_SECURE_COOKIE must be true' => config('session.secure') !== true,
            'SESSION_ENCRYPT must be true' => ! config('session.encrypt'),
            'LOG_LEVEL must not be debug' => config('logging.channels.'.(config('logging.default') === 'stack' ? (config('logging.channels.stack.channels')[0] ?? 'single') : config('logging.default')).'.level') === 'debug',
            'QUEUE_CONNECTION must not be sync' => config('queue.default') === 'sync',
            'MAIL_MAILER must send real email (log would write reset links to disk)' => in_array($mailer, ['log', 'array'], true),
            'MAIL_FROM_ADDRESS is still the placeholder' => str_ends_with((string) config('mail.from.address'), '@example.com'),
            'MEDIA_DRIVER must be object storage, not the local disk' => config("filesystems.disks.$disk.driver") === 'local',
            'No map provider is set' => ! config('maps.style_url') && ! config('maps.tile_url'),
            'STAFF_REQUIRE_TWO_FACTOR must be true' => ! config('security.staff_two_factor'),
            'The database user must not be root' => config("database.connections.$connection.username") === 'root',
            'The database has no password' => ! config("database.connections.$connection.password"),
            'The database name looks like a test, QA or restore copy' => preg_match('/_(qa|test|perf|restore)/', $database) === 1,
            'Sample listings are present' => DB::table('listings')->where('is_sample', true)->exists(),
            'Accounts with example or test email addresses are present' => User::query()
                ->where(fn ($q) => $q->where('email', 'like', '%@example.%')->orWhere('email', 'like', '%.test'))->exists(),
            'No super administrator exists' => ! User::query()
                ->whereHas('roles', fn ($q) => $q->where('name', StaffRole::SuperAdmin->value))->exists(),
        ]));

        foreach ($failures as $failure) {
            $this->line("  FAIL  $failure");
        }
        if (! config('contact.retention.enabled')) {
            $this->line('  WARN  Inquiry retention cleanup is switched off (decide after legal review)');
        }
        if (str_contains((string) config('maps.style_url'), 'openfreemap.org')) {
            $this->line('  WARN  The map provider is the development one, which has no service guarantee');
        }

        if ($failures === []) {
            $this->info('No blocking problems found by these checks.');

            return self::SUCCESS;
        }
        $this->error(count($failures).' problem(s) to fix.');

        return self::FAILURE;
    }
}
