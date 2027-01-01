<?php

namespace App\Console\Commands;

use App\Models\Store;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

/** Tek komutla kurulum: .env, anahtar, veritabanı ve ilk yönetici mağazası. Tekrar çalıştırılabilir. */
class InstallGuard extends Command
{
    protected $signature = 'guard:install
        {--name= : Application name}
        {--url= : Public address, for example https://guard.example.com}
        {--locale= : Default language, for example en, tr or de}
        {--db= : Database: sqlite, mysql or mariadb}
        {--db-host= : Database host}
        {--db-port= : Database port}
        {--db-database= : Database name}
        {--db-username= : Database user}
        {--db-password= : Database password}
        {--email= : Email of the first administrator}
        {--store= : Name of the first store}
        {--demo : Add demo data}
        {--skip-env : Do not ask for or write .env settings (Docker)}';

    protected $description = 'Set up the application: .env, app key, database and the first administrator';

    private const DATABASES = ['sqlite', 'mysql', 'mariadb'];

    /** @var array<string, string> .env dosyasına yazılacaklar */
    private array $env = [];

    private bool $databaseChanged = false;

    public function handle(): int
    {
        if (! $this->option('skip-env') && ! $this->configureEnvironment()) {
            return self::FAILURE;
        }

        if (! config('app.key')) {
            $this->components->error('APP_KEY is empty. Run php artisan key:generate first.');

            return self::FAILURE;
        }

        if (! $this->connectDatabase()) {
            return self::FAILURE;
        }

        if ($this->call('migrate', ['--force' => true]) !== 0 || $this->call('db:seed', ['--force' => true]) !== 0) {
            return self::FAILURE;
        }

        if (! $this->createAdministrator()) {
            return self::FAILURE;
        }

        if ($this->option('demo')) {
            $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
        }

        $this->showNextSteps();

        return self::SUCCESS;
    }

    private function configureEnvironment(): bool
    {
        $locales = array_keys(config('guard.locales'));

        if (! in_array($this->option('locale') ?? $locales[0], $locales, true) || ! in_array($this->option('db') ?? 'sqlite', self::DATABASES, true)) {
            $this->components->error('Supported languages: '.implode(', ', $locales).'. Supported databases: '.implode(', ', self::DATABASES).'.');

            return false;
        }

        $envFile = app()->environmentFilePath();

        if (! file_exists($envFile)) {
            copy(base_path('.env.example'), $envFile);
            $this->components->info('.env created.');
        }

        $this->setting('APP_NAME', 'app.name', 'name', 'Application name');
        $this->setting('APP_URL', 'app.url', 'url', 'Address people will open');
        $this->setting('APP_LOCALE', 'app.locale', 'locale', 'Default language', $locales);
        $before = config('database');
        $driver = $this->setting('DB_CONNECTION', 'database.default', 'db', 'Database', self::DATABASES);

        if ($driver !== 'sqlite') {
            foreach (['host' => 'Database host', 'port' => 'Database port', 'database' => 'Database name', 'username' => 'Database user'] as $key => $question) {
                $this->setting('DB_'.strtoupper($key), "database.connections.{$driver}.{$key}", 'db-'.$key, $question);
            }

            $password = $this->option('db-password') ?? ($this->input->isInteractive() ? $this->secret('Database password (leave empty to keep the current one)') : null);

            if ($password !== null && $password !== '') {
                $this->env['DB_PASSWORD'] = $password;
                config(["database.connections.{$driver}.password" => $password]);
            }
        }

        $this->databaseChanged = config('database') != $before;

        if (! config('app.key')) {
            $this->env['APP_KEY'] = 'base64:'.base64_encode(Encrypter::generateKey(config('app.cipher')));
            config(['app.key' => $this->env['APP_KEY']]);
        }

        $this->writeEnv($envFile);

        // Aşağıda yazdırılan adresler yeni ayarı kullansın
        URL::forceRootUrl(rtrim(config('app.url'), '/'));

        return true;
    }

    /** Değeri seçenekten alır, yoksa sorar, etkileşim yoksa geçerli değeri korur. */
    private function setting(string $envKey, string $configKey, string $option, string $question, ?array $choices = null): string
    {
        $current = (string) config($configKey);

        $value = $this->option($option) ?? match (true) {
            ! $this->input->isInteractive() => $current,
            $choices !== null => $this->choice($question, $choices, in_array($current, $choices, true) ? $current : $choices[0]),
            default => $this->ask($question, $current),
        };

        $this->env[$envKey] = (string) $value;
        config([$configKey => $value]);

        return (string) $value;
    }

    private function writeEnv(string $file): void
    {
        $content = file_get_contents($file);

        foreach ($this->env as $key => $value) {
            // Tek tırnak içinde $ ve # özel anlam taşımaz
            $line = $key.'='.(preg_match('#^[\w.:/@+=-]*$#', $value) ? $value : "'".addcslashes($value, "'\\")."'");

            // Örnek dosyada kapalı duran satır (# DB_HOST=...) da kullanılır
            $content = preg_match("/^#? ?{$key}=.*$/m", $content)
                ? preg_replace_callback("/^#? ?{$key}=.*$/m", fn () => $line, $content, 1)
                : rtrim($content)."\n{$line}\n";
        }

        file_put_contents($file, $content);
    }

    private function connectDatabase(): bool
    {
        $name = config('database.default');
        $database = config("database.connections.{$name}.database");

        if ($name === 'sqlite' && $database !== ':memory:' && ! file_exists($database)) {
            touch($database);
        }

        // Ayarlar değiştiyse açık bağlantı eski veritabanına aittir
        if ($this->databaseChanged) {
            DB::purge($name);
        }

        try {
            DB::connection()->getPdo();

            return true;
        } catch (Throwable $e) {
            $this->components->error('Could not connect to the database: '.$e->getMessage());

            return false;
        }
    }

    private function createAdministrator(): bool
    {
        if (Store::where('superadmin', true)->exists()) {
            return true;
        }

        $email = $this->option('email') ?? ($this->input->isInteractive() ? $this->ask('Administrator email (login codes are sent here)') : null);

        if (! $email) {
            $this->components->warn('No administrator was created. Run php artisan guard:install --email=you@example.com to add one.');

            return true;
        }

        if (Validator::make(['email' => $email], ['email' => 'required|email|max:255'])->fails()) {
            $this->components->error('This is not a valid email address.');

            return false;
        }

        $name = $this->option('store')
            ?? ($this->input->isInteractive() ? $this->ask('Name of your store', config('app.name')) : config('app.name'));
        $slug = Str::slug($name) ?: 'store';

        // Aynı e-postayla bir mağaza varsa yönetici yapılır
        $store = Store::firstOrNew(['admin_email' => $email], [
            'store_name' => $name,
            'slug' => Store::where('slug', $slug)->exists() ? $slug.'-'.Str::lower(Str::random(4)) : $slug,
        ]);
        $store->superadmin = true;
        $store->save();

        $this->components->info("Administrator store \"{$store->store_name}\" is ready.");

        return true;
    }

    private function showNextSteps(): void
    {
        $this->components->info('Installation finished.');

        if ($admin = Store::where('superadmin', true)->first()) {
            $this->line('  Open '.route('store.login').' and sign in as '.$admin->admin_email.'.');
            $this->line('  No mail server yet? Get a one-time login link:');
            $this->newLine();
            $this->line("  php artisan guard:login-link {$admin->admin_email}");
            $this->newLine();
        }
    }
}
