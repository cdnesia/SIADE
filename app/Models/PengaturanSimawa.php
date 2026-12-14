<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan fitur APP-SIMAWA (kunci → nilai), dibaca REST-API-SIMAWA.
 */
class PengaturanSimawa extends Model
{
    protected $table = 'tbl_pengaturan_simawa';

    protected $fillable = ['kunci', 'nilai', 'diubah_oleh'];

    /** Kunci yang dikenal + nilai bawaan bila barisnya belum ada. */
    public const BAWAAN = [
        'transkrip_tampil' => '1',
    ];

    public static function nilai(string $kunci): string
    {
        return (string) (static::where('kunci', $kunci)->value('nilai') ?? self::BAWAAN[$kunci] ?? '');
    }

    public function pengubah()
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
