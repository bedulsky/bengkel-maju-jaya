<?php
/**
 * config/database.php
 * Class koneksi database pola Singleton menggunakan PDO.
 * Semua query aplikasi WAJIB memakai prepared statement
 * sehingga aman dari SQL Injection.
 */
class Database
{
    private static ?Database $instance = null;
    private PDO $connection;

    /** Konstruktor private: hanya bisa diakses lewat getInstance() */
    private function __construct()
    {
        $config = [
            'host'    => 'db',
            'dbname'  => 'bengkel_db',
            'user'    => 'root',
            'pass'    => 'root',
            'charset' => 'utf8mb4',
        ];

        $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";

        try {
            $this->connection = new PDO($dsn, $config['user'], $config['pass'], [
                // Lempar exception bila query gagal (memudahkan penanganan error)
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                // Hasil fetch default berupa array asosiatif
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Gunakan prepared statement asli MySQL (bukan emulasi)
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('Koneksi database gagal: ' . $e->getMessage());
        }
    }

    /** Ambil satu-satunya instance Database */
    public static function getInstance(): Database
    {
        return self::$instance ??= new Database();
    }

    /** Ambil objek PDO aktif */
    public function getConnection(): PDO
    {
        return $this->connection;
    }
}