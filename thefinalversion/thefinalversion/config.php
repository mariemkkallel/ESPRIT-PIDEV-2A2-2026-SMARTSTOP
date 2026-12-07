<?php
declare(strict_types=1);

 
const DB_HOST = 'localhost';
const DB_NAME = 'smartstop1';
const DB_USER = 'root';
const DB_PASS = '';

 
// Renseignez ces valeurs localement. Ne publiez jamais vos identifiants.
const GMAIL_EMAIL = 'mariem.kkallel@gmail.com';
const GMAIL_APP_PASSWORD = 'yuay vxou dfyo bejk';

// Stripe : clés de test à renseigner uniquement dans votre environnement local.
const STRIPE_SECRET_KEY = 'sk_test_51UiruPLxuwaa0ypIDASiLWZzaA18WB0MOToo7oxaKexOKi0Muff7EyAUwaa8bNgzVbSMSh4h0R7FVpYEtrkI2rC400dsaQChZq';
const STRIPE_PUBLISHABLE_KEY = 'pk_test_51UiruPLxuwaa0ypIMIv5FmBMFC5rPlNxjANgViSZNxzv7gp4bUJg9kEWvZR4JGuvFDKyt7rTBJvY2xaPtyCpYaBR009VmVvro3';
const STRIPE_CURRENCY = 'usd';
// Taux indicatif configurable : nombre de USD pour 1 DT. Vérifiez-le avant utilisation.
const STRIPE_TND_TO_USD = 0.3236;

 
const ADMIN_SIGNUP_KEY = '';

final class Database
{
    private static ?PDO $pdo = null;

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }
        return self::$pdo;
    }
}
