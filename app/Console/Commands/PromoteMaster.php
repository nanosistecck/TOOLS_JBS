<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PromoteMaster extends Command
{
    protected $signature = 'master:promote {email : Email do usuário que será o master}';

    protected $description = 'Define o usuário master do sistema e rebaixa os demais';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->error("Usuário não encontrado: {$email}");

            return self::FAILURE;
        }

        DB::transaction(function () use ($user) {
            User::where('id', '!=', $user->id)
                ->where('is_master', true)
                ->update(['is_master' => false]);

            $user->forceFill(['is_master' => true])->save();
        });

        $this->info("Master definido: {$user->email}");

        return self::SUCCESS;
    }
}
