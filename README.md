# Free Play Arena

Casino-style and sports prediction games played with free virtual coins. Coins have no cash value and cannot be bought, transferred or withdrawn. The name is a placeholder (`APP_NAME` in `.env`).

## Run it

Needs PHP 8.3 or newer and Composer. XAMPP's own PHP 8.0 is too old.

```
composer install
copy .env.example .env      # first time only
php artisan key:generate    # first time only
php artisan migrate
php artisan serve
```

Open http://localhost:8000. Development uses SQLite; to use MySQL, change the `DB_` values in `.env` and run `php artisan migrate`.

Emails such as password resets are written to `storage/logs/laravel.log` until a mail service is set up.

## Commands

- `php artisan test`: run the tests
- `php artisan wallet:check`: check every balance against the ledger (scheduled daily when the Laravel scheduler runs)

## Where things are

- `app/Services/WalletService.php`: the only code allowed to change a balance
- `app/Games/`: rules of Teen Patti and Rummy, with no database code
- `app/Services/SkyRush.php`: the crash game (plane)
- `app/Services/RoundService.php`: saves every round and moves its coins
- `config/games.php`: the games and category tabs on the home page
- `config/game.php`: free coin amounts, stake limits and minimum age
