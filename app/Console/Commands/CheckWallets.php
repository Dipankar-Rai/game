<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckWallets extends Command
{
    protected $signature = 'wallet:check';

    protected $description = 'Check that every wallet balance matches its ledger';

    public function handle(): int
    {
        // One transaction, so all the checks read the same moment in time.
        $problems = DB::transaction(fn () => [
            'wallets that do not match their ledger' => DB::table('wallets')
                ->whereRaw('balance <> (select coalesce(sum(amount), 0) from ledger_entries where wallet_id = wallets.id)')
                ->count(),
            'transactions that do not balance' => DB::table('ledger_transactions')
                ->whereRaw('(select count(*) from ledger_entries where ledger_transaction_id = ledger_transactions.id) <> 2
                    or (select sum(amount) from ledger_entries where ledger_transaction_id = ledger_transactions.id) <> 0')
                ->count(),
            'players with a negative balance' => DB::table('wallets')
                ->whereNotNull('user_id')->where('balance', '<', 0)->count(),
        ]);

        foreach (array_filter($problems) as $problem => $count) {
            $this->error("{$count} {$problem}");
        }

        if (array_sum($problems) > 0) {
            return self::FAILURE;
        }

        $this->info('All wallets match the ledger.');

        return self::SUCCESS;
    }
}
