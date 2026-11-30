<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TagihanResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $jumlahTagihan = (float) $this->jumlah_tagihan;

        return [
            'id' => $this->id,
            'nama_tagihan' => $this->jenis_tagihan,
            'nominal' => $jumlahTagihan,
            'nominal_formatted' => 'Rp ' . number_format($jumlahTagihan, 0, ',', '.'),
            'tenggat_waktu' => $this->jatuh_tempo,
            'status' => $this->status,
            'siswa' => new SiswaResource($this->whenLoaded('siswa')),
            'riwayat_pembayaran' => PembayaranResource::collection($this->whenLoaded('pembayarans')),
        ];
    }
}
