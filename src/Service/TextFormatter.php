<?php

namespace App\Service;

use App\Entity\User;

/**
 * @see \App\Tests\Service\TextFormatterTest
 */
class TextFormatter
{
    public function formatRUC(User $user): string
    {
        $ruc = '?';

        if (null !== $user->getInqRuc() && '' !== $user->getInqRuc()) {
            $ruc = $user->getInqRuc();

            if (13 === \strlen($ruc)) {
                $rucs = str_split($ruc, 10);

                $ruc = trim(chunk_split($rucs[0], 3, ' ')).' '.$rucs[1];
            } else {
                $ruc = chunk_split($ruc, 3, ' ');
            }
        } elseif ('' !== $user->getInqCi() && '0' !== $user->getInqCi()) {
            $ruc = str_replace('-', '', $user->getInqCi());
            $ruc = chunk_split($ruc, 3, ' ');
        }

        return trim($ruc);
    }
}
