<?php
declare(strict_types=1);

namespace PatrykNamyslak\Bootstrap;

use Closure;
use Dotenv\Dotenv;
use PDO;

/**
 * Base Bootstrap class for new projects that provides .env file loading using vlucas/phpdotenv and A database connection using PDO.
 * * You `must` extend the base `PatrykNamyslak\Bootstrap\Application` class as it is abstract.
 */
class Application {
    public protected(set) string $appRoot;
    private Dotenv $envLoader;
    private PDO $dbConnection;


    /**
     * Initialise the application (Environment variables are loaded on instance creation)
     * @param ?Closure $assertEnvironment Define how the data in a .env file should be structured using the `Dotenv\Dotenv` assertion rulesets, use `$this->envLoader()`
     * https://github.com/phpdotenv/phpdotenv#requiring-variables-to-be-set
     */
    public function __construct(?string $appRoot = null, ?Closure $assertEnvironment = null) {
        $this->appRoot = rtrim($appRoot ?? ($_SERVER['DOCUMENT_ROOT'] ?? null) ?: __DIR__, "/");
        $this->loadSecrets();
        if ($assertEnvironment) {
            $assertEnvironment($this->envLoader());
        }
    }

    public function dbConnection(bool $noDatabase = false): PDO {
        if (!isset($this->dbConnection)) {
            $database = $_ENV['DB_NAME'];
            $host = $_ENV['DB_HOST'];
            $port = $_ENV['DB_PORT'];
            $dsn = match (true) {
                $noDatabase => "mysql:host={$host};port={$port};charset=utf8mb4",
                default => "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
            };
            $this->dbConnection = new PDO($dsn, $_ENV['DB_USER'], $_ENV['DB_PASS']);
            $this->dbConnection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        }
        return $this->dbConnection;
    }

    public function envLoader(): Dotenv {
        if (!file_exists("{$this->appRoot}/.env")) {
            throw new \RuntimeException("Could not find .env file in {$this->appRoot}/");
        }
        if (!isset($this->envLoader)) {
            $this->envLoader = Dotenv::createImmutable($this->appRoot);
        }
        return $this->envLoader;
    }
    
    public function loadSecrets(): void {
        static $loaded = false;
        if ($loaded) {
            return;
        }
        $loader = $this->envLoader();
        $loader->load();
        $this->baseEnvAssertions();
    }

    /**
     * Base environment variables that must exist and pass the specified assertions
     * @return void
     */
    final protected function baseEnvAssertions() {
        $this->envLoader()->required("DB_HOST")->notEmpty();
        $this->envLoader()->required("DB_PORT")->notEmpty()->isInteger();
        $this->envLoader()->required("DB_NAME")->notEmpty();
        $this->envLoader()->required("DB_USER")->notEmpty();
        $this->envLoader()->required("DB_PASS");
    }
    public static function displayErrors() {
        ini_set('display_errors', '1');
        ini_set('display_startup_errors', '1');
        error_reporting(E_ALL);
    }
}