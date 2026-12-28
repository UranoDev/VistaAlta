<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('cartas:llave')]
#[Description('Genera una llave para sellar las Cartas de No Adeudo (se copia al .env)')]
class GenerarLlaveDeCartas extends Command
{
    public function handle(): int
    {
        $this->line('CARTAS_LLAVE='.base64_encode(random_bytes(SODIUM_CRYPTO_SIGN_SEEDBYTES)));

        return self::SUCCESS;
    }
}
