<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PembayaranResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nomor_transaksi' => $this->nomor_transaksi,
            'tanggal_payaran' => $this->tanggal_payaran,
            'jumlah_bayar' => (float) $this->jumlah_bayar,
            'metode_pembayaran' => $this->metode_pembayaran,
            'bukti_pembayaran' => $this->bukti_pembayaran,
            'petugas_penerima' => $this->petugas_penerima,
        ];
    }
}
