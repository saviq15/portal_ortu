<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LaporanObservasiResource extends JsonResource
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
            'tanggal_observasi' => $this->tanggal_observasi,
            'aspek_pengamatan' => $this->aspek_pengamatan,
            'catatan_perkembangan' => $this->catatan_perkembangan,
            'guru_pencatat' => $this->guru_pencatat,
        ];
    }
}
