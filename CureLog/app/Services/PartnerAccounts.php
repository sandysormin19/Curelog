<?php

namespace App\Services;

use App\Models\User;

class PartnerAccounts
{
    /**
     * Menghubungkan apotek atau klinik dengan akun mitra. Satu tempat hanya punya
     * satu akun mitra, dan email kosong berarti melepas akun yang lama.
     *
     * @param  string  $column  partner_pharmacy_id atau partner_provider_id
     */
    public function assign(string $column, int $id, ?string $email): void
    {
        User::query()->where($column, $id)->update([$column => null]);

        if ($email) {
            User::query()->where('email', $email)->update([$column => $id]);
        }
    }
}
