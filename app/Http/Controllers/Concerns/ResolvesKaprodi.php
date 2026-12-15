<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Kaprodi;
use Illuminate\Http\Request;

trait ResolvesKaprodi
{
    /** Ambil profil Kaprodi milik pengguna yang login. */
    protected function kaprodi(Request $request): Kaprodi
    {
        $kaprodi = $request->user()->kaprodi;
        abort_if(! $kaprodi, 403, 'Profil Kaprodi Anda belum dibuat oleh Tim Akademik.');

        return $kaprodi;
    }
}
