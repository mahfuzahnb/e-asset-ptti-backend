<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class StockDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray($request)
    {
        $purchase = $this->purchase;
        $item = $this->item;
        $usageTimeYears = $item?->type?->usage_time ?? 0; // tahun
        $usageTimeMonths = $usageTimeYears * 12; // konversi ke bulan

        $unitPrice = (float) $this->unit_price;
        $masaManfaat = $usageTimeMonths;

        $purchaseDate = $purchase?->date ? Carbon::parse($purchase->date) : null;
        $currentPeriod = 0;
        $depresiasiPerBulan = 0;
        $akumulasiDepresiasi = 0;
        $nilaiBuku = $unitPrice;
        $endPeriod = null;

        if ($purchaseDate && $masaManfaat > 0) {
            $now = Carbon::now();
            // $currentPeriod = $purchaseDate->diffInMonths($now);
            $currentPeriod = floor($purchaseDate->diffInMonths($now));

            // batas maksimal = masa manfaat
            if ($currentPeriod > $masaManfaat) {
                $currentPeriod = $masaManfaat;
            }

            $depresiasiPerBulan = $unitPrice / $masaManfaat;
            $akumulasiDepresiasi = $currentPeriod * $depresiasiPerBulan;
            $nilaiBuku = $unitPrice - $akumulasiDepresiasi;

            $endPeriod = $purchaseDate->copy()->addMonths($masaManfaat);
        }

        return [
            'id'                    => $this->id,
            'id_purchase'           => $this->id_purchase,
            'id_item'               => $this->id_item,
            'unit_price'            => $unitPrice,
            'end_period'            => $endPeriod ? $endPeriod->format('Y-m-d') : null,
            'current_period'        => $currentPeriod,

            // Relasi
            'purchase'              => $purchase,
            'item'                  => $item,

            // Field tambahan
            'masa_manfaat'          => $masaManfaat, // bulan
            'depresiasi_per_bulan'  => round($depresiasiPerBulan, 2),
            'akumulasi_depresiasi'  => round($akumulasiDepresiasi, 2),
            'nilai_buku'            => round($nilaiBuku, 2),
        ];
    }
}
