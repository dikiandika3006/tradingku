<?php

namespace App\Services;

use App\Models\Trade;
use Carbon\Carbon;

/**
 * Perhitungan modal (cost basis) untuk sisa posisi sebuah aset.
 *
 * Memakai metode rata-rata berjalan (running average cost): setiap penjualan
 * mengurangi kolam biaya secara proporsional, sehingga posisi yang sempat
 * ditutup habis memulai rata-rata dari nol lagi.
 *
 * Ini menggantikan cara lama yang merata-ratakan SELURUH transaksi beli tanpa
 * memperhatikan penjualan — cara itu membuat harga beli lama ikut menyeret
 * rata-rata posisi yang sebenarnya sudah tutup lalu dibuka kembali.
 */
class CostBasisService
{
    /** Mata uang quote yang perlu dikonversi ke USDT. */
    protected const IDR_QUOTES = ['IDR', 'IDRT', 'BIDR'];

    /** Menambah posisi. */
    protected const INFLOW = ['BUY', 'DEPOSIT'];

    /** Mengurangi posisi. */
    protected const OUTFLOW = ['SELL', 'WITHDRAW'];

    /**
     * Sisa posisi bernilai di bawah ini (USDT, pada harga transaksi keluar
     * terakhir) dianggap debu: posisi ditutup & direset. Exchange seperti
     * Tokocrypto tidak bisa menjual sampai benar-benar nol.
     */
    public const BATAS_DEBU_USDT = 1.0;

    /**
     * Hitung modal sisa posisi sebuah aset.
     *
     * @return array{amount: float, cost_usdt: float, avg_price_usdt: float, adjusted_cost_usdt: float, adjusted_avg_price_usdt: float, opened_at: \Carbon\Carbon|null}
     */
    public function forAsset(string $asset, array $prices, float $fallbackRate = 16400.0): array
    {
        $trades = Trade::forBaseAsset($asset)
            ->orderBy('trade_time', 'asc')
            ->get();

        $amount   = 0.0;
        $cost     = 0.0;
        $openedAt = null;

        // Kolam biaya versi Loss-Adjusted Average Cost (metrik strategi, bukan
        // akuntansi): jual rugi memindahkan kerugiannya ke sisa posisi sehingga
        // rata-rata naik; jual untung/impas tidak mengubah rata-rata.
        $adjCost = 0.0;

        // Total rugi dari jual rugi pada posisi yang sedang terbuka
        $realizedLoss = 0.0;

        // Riwayat transaksi posisi yang sedang terbuka (direset saat posisi habis)
        $history = [];

        foreach ($trades as $trade) {
            $type = strtoupper(trim($trade->type));
            $qty  = (float)$trade->amount;

            [, $quote] = Trade::splitSymbol($trade->symbol);
            $priceUsdt = $this->toUsdt((float)$trade->price, $quote, $prices, $fallbackRate);

            if (in_array($type, self::INFLOW, true)) {
                // Posisi dibuka kembali setelah sempat kosong
                if ($amount <= 0.00000001) {
                    $openedAt = $trade->trade_time ? Carbon::parse($trade->trade_time) : null;
                }

                $amount  += $qty;
                $cost    += $priceUsdt * $qty;
                $adjCost += $priceUsdt * $qty;

                $history[] = $this->historyRow($trade, $type, $qty, $priceUsdt, null, $amount, $cost, $adjCost);
            } elseif (in_array($type, self::OUTFLOW, true)) {
                $before = $amount;
                $sold   = min($qty, $before);

                // Rata-rata tidak berubah saat menjual; kolam biaya menyusut sebanding
                $avg    = $before > 0 ? $cost / $before : 0.0;
                $amount = max(0.0, $before - $qty);
                $cost   = $amount * $avg;

                $adjAvg = $before > 0 ? $adjCost / $before : 0.0;
                $proceeds = $sold * $priceUsdt;
                // Untung/rugi jual terhadap rata-rata biasa
                $pnl = $type === 'SELL' ? $proceeds - $sold * $avg : null;
                if ($type === 'SELL' && $proceeds < $sold * $adjAvg) {
                    // Jual rugi: sisa modal = modal sebelum jual - hasil jual
                    $realizedLoss += $sold * $adjAvg - $proceeds;
                    $adjCost = max(0.0, $adjCost - $proceeds);
                } else {
                    // Jual untung/impas atau penarikan: menyusut sebanding
                    $adjCost = $amount * $adjAvg;
                }

                $history[] = $this->historyRow($trade, $type, $qty, $priceUsdt, $pnl, $amount, $cost, $adjCost);

                $sisaDebu = $priceUsdt > 0 && $amount * $priceUsdt < self::BATAS_DEBU_USDT;
                if ($amount <= 0.00000001 || $sisaDebu) {
                    $openedAt = null;
                    $amount   = 0.0;
                    $cost     = 0.0;
                    $adjCost  = 0.0;
                    $realizedLoss = 0.0;
                    $history  = [];
                }
            }
        }

        return [
            'amount'         => $amount,
            'cost_usdt'      => $cost,
            'avg_price_usdt' => $amount > 0 ? $cost / $amount : 0.0,
            'adjusted_cost_usdt'      => $adjCost,
            'adjusted_avg_price_usdt' => $amount > 0 ? $adjCost / $amount : 0.0,
            'realized_loss_usdt'      => $realizedLoss,
            'opened_at'      => $openedAt,
            'history'        => $history,
        ];
    }

    /** Satu baris riwayat beserta posisi setelah transaksi itu. */
    protected function historyRow($trade, string $type, float $qty, float $priceUsdt, ?float $pnl, float $amount, float $cost, float $adjCost): array
    {
        return [
            'time'          => $trade->trade_time ? Carbon::parse($trade->trade_time)->format('d M Y H:i') : '-',
            'type'          => $type,
            'qty'           => $qty,
            'price_usdt'    => $priceUsdt,
            'value_usdt'    => $qty * $priceUsdt,
            'pnl_usdt'      => $pnl,
            'amount_after'  => $amount,
            'avg_after'     => $amount > 0 ? $cost / $amount : 0.0,
            'adj_avg_after' => $amount > 0 ? $adjCost / $amount : 0.0,
        ];
    }

    protected function toUsdt(float $price, ?string $quote, array $prices, float $fallbackRate): float
    {
        if (!in_array(strtoupper((string)$quote), self::IDR_QUOTES, true)) {
            return $price;
        }

        $rate = $prices['USDTIDR']
            ?? ($prices['USDT' . strtoupper((string)$quote)]
            ?? ($prices['USDTIDRT'] ?? $fallbackRate));

        return $rate > 100 ? ($price / $rate) : ($price / $fallbackRate);
    }
}
