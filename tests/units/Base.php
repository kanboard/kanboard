<?php

declare(strict_types=1);

namespace KanboardTests\units;

if (defined('DB_DRIVER') && DB_DRIVER === 'sqlite' && ! defined('DB_FILENAME')) {
    $filename = tempnam(sys_get_temp_dir(), 'kanboard-');
    if ($filename === false) {
        throw new \RuntimeException('Cannot create temporary SQLite database');
    }
    define('DB_FILENAME', $filename);
    define('DB_WAL_MODE', false); // Keep the entire fixture in one file.
    define('SQLITE_TEST_FIXTURE', true);
    register_shutdown_function('unlink', $filename);
}

require __DIR__.'/../../app/constants.php';

use Composer\Autoload\ClassLoader;
use Kanboard\ServiceProvider\AuthenticationProvider;
use Kanboard\ServiceProvider\AvatarProvider;
use Kanboard\ServiceProvider\CacheProvider;
use Kanboard\ServiceProvider\ClassProvider;
use Kanboard\ServiceProvider\DatabaseProvider;
use Kanboard\ServiceProvider\ExternalTaskProvider;
use Kanboard\ServiceProvider\FilterProvider;
use Kanboard\ServiceProvider\FormatterProvider;
use Kanboard\ServiceProvider\HelperProvider;
use Kanboard\ServiceProvider\JobProvider;
use Kanboard\ServiceProvider\LoggingProvider;
use Kanboard\ServiceProvider\NotificationProvider;
use Kanboard\ServiceProvider\QueueProvider;
use Kanboard\ServiceProvider\RouteProvider;
use PDO;
use PHPUnit\Framework\TestCase;
use Pimple\Container;
use Symfony\Component\Console\Application;
use Kanboard\Core\Session\FlashMessage;
use Kanboard\ServiceProvider\ActionProvider;
use Kanboard\Core\ExternalLink\ExternalLinkManager;
use Kanboard\Core\Http\Client;
use Kanboard\Core\ObjectStorage\FileStorage;

abstract class Base extends TestCase
{
    protected $container;

    /**
     * @var RecordingEventDispatcher
     */
    protected $dispatcher;

    protected function setUp(): void
    {
        date_default_timezone_set('UTC');
        $_SESSION = [];
        $testName = method_exists($this, 'name') ? $this->name() : $this->getName();
        $test = static::class."::".$testName;

        if (DB_DRIVER === 'mysql') {
            $pdo = new PDO('mysql:host='.DB_HOSTNAME, DB_USERNAME, DB_PASSWORD);
            $pdo->exec('DROP DATABASE '.DB_NAME);
            $pdo->exec('CREATE DATABASE '.DB_NAME);
            $pdo = null;
        } elseif (DB_DRIVER === 'postgres') {
            $pdo = new PDO('pgsql:host='.DB_HOSTNAME, DB_USERNAME, DB_PASSWORD);
            $pdo->exec('DROP DATABASE '.DB_NAME);
            // Run the migrations once, then clone the pristine database for each test.
            static $hasPostgresTemplate = false;
            if (! $hasPostgresTemplate) {
                $pdo->exec('CREATE DATABASE '.DB_NAME.' WITH OWNER '.DB_USERNAME);
                $db = (new DatabaseProvider())->getInstance();
                DatabaseProvider::runMigrations($db);
                $db->closeConnection();
                $pdo->exec('DROP DATABASE IF EXISTS '.DB_NAME.'_template');
                $pdo->exec('ALTER DATABASE '.DB_NAME.' RENAME TO '.DB_NAME.'_template');
                $hasPostgresTemplate = true;
            }
            $pdo->exec('CREATE DATABASE '.DB_NAME.' WITH OWNER '.DB_USERNAME.' TEMPLATE '.DB_NAME.'_template');
            $pdo = null;
        } elseif (DB_DRIVER === 'dblib') {
            $dsn = 'dblib:host='.DB_HOSTNAME;
            if (! empty(DB_PORT)) {
                $dsn .= ','.DB_PORT;
            }
            $dsn .= ";dbname=master;appname=Kanboard Unit Tests [$test]";
            $pdo = new PDO($dsn, DB_USERNAME, DB_PASSWORD);
            $pdo->exec('use master;');
            $pdo->exec('DROP DATABASE IF EXISTS ['.DB_NAME.'];');
            $pdo->exec('CREATE DATABASE ['.DB_NAME.'];');
            $pdo->exec('ALTER DATABASE ['.DB_NAME.'] SET ALLOW_SNAPSHOT_ISOLATION ON;');
            $pdo->exec('ALTER DATABASE ['.DB_NAME.'] SET READ_COMMITTED_SNAPSHOT ON;');
            $pdo->exec('ALTER DATABASE ['.DB_NAME.'] SET ANSI_NULL_DEFAULT ON;');
            $pdo->exec('USE ['.DB_NAME.'];');
            $pdo = null;
        } elseif (DB_DRIVER === 'odbc') {
            $pdo = new PDO('odbc:'.DB_ODBC_DSN, DB_USERNAME, DB_PASSWORD);
            $pdo->exec('use master;');
            $pdo->exec('DROP DATABASE IF EXISTS ['.DB_NAME.'];');
            $pdo->exec('CREATE DATABASE ['.DB_NAME.'];');
            $pdo->exec('ALTER DATABASE ['.DB_NAME.'] SET ALLOW_SNAPSHOT_ISOLATION ON;');
            $pdo->exec('ALTER DATABASE ['.DB_NAME.'] SET READ_COMMITTED_SNAPSHOT ON;');
            $pdo->exec('ALTER DATABASE ['.DB_NAME.'] SET ANSI_NULL_DEFAULT ON;');
            $pdo->exec('USE ['.DB_NAME.'];');
            $pdo = null;
        }

        $this->container = new Container;
        $this->container->register(new CacheProvider());
        $this->container->register(new HelperProvider());
        $this->container->register(new AuthenticationProvider());
        // Replay the pristine database, not the migrations, for subsequent tests.
        static $sqliteFixture = null;
        if ($sqliteFixture !== null && file_put_contents(DB_FILENAME, $sqliteFixture) !== strlen($sqliteFixture)) {
            throw new \RuntimeException('Cannot restore SQLite fixture');
        }
        $this->container->register(new DatabaseProvider());
        if (defined('SQLITE_TEST_FIXTURE')) {
            // Like :memory:, this disposable database needs no durable commits.
            $this->container['db']->getConnection()->exec('PRAGMA synchronous=OFF');
            $sqliteFixture ??= file_get_contents(DB_FILENAME);
            if ($sqliteFixture === false) {
                throw new \RuntimeException('Cannot read SQLite fixture');
            }
        }
        $this->container->register(new ClassProvider());
        $this->container->register(new NotificationProvider());
        $this->container->register(new RouteProvider());
        $this->container->register(new AvatarProvider());
        $this->container->register(new FilterProvider());
        $this->container->register(new FormatterProvider());
        $this->container->register(new JobProvider());
        $this->container->register(new QueueProvider());
        $this->container->register(new LoggingProvider());
        $this->container->register(new ExternalTaskProvider());

        $this->container['dispatcher'] = new RecordingEventDispatcher();

        $this->dispatcher = $this->container['dispatcher'];

        $this->container['db']->getStatementHandler()->withLogging();
        $this->container['cli'] = new Application('Kanboard', 'test');

        $this->container['externalLinkManager'] = $this->createStub(ExternalLinkManager::class);

        $this->container['httpClient'] = $this->createStub(Client::class);

        $this->container['emailClient'] = $this->createStub(\Kanboard\Core\Mail\Client::class);
        $this->container['emailClient']
            ->method('getAvailableTransports')
            ->willReturn(['mail' => 'mail', 'smtp' => 'smtp']);

        $this->container['userNotificationTypeModel'] = new \Kanboard\Model\UserNotificationTypeModel($this->container);

        $this->container['objectStorage'] = $this->createStub(FileStorage::class);

        $this->container->register(new ActionProvider);

        $this->container['flash'] = function ($c): FlashMessage {
            return new FlashMessage($c);
        };

        $loader = new ClassLoader();
        $loader->addPsr4('Kanboard\Plugin\\', PLUGINS_DIR);
        $loader->register();

        $this->container['logger']->debug("Finished setUp() for test $test");
    }

    protected function tearDown(): void
    {
        $testName = method_exists($this, 'name') ? $this->name() : $this->getName();
        $test = static::class."::".$testName;
        foreach ($this->container['db']->getLogMessages() as $msg) {
            $this->container['logger']->debug('SQL: '.$msg);
        }
        $this->container['db']->closeConnection();
        $this->container['logger']->debug("Finishing tearDown() for test $test");
        unset($this->container);
    }
}
