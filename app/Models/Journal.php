<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Journal extends Model
{
    protected $table = 'TB_T_JOURNALS';

    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Jurnal akuntansi yang sudah terbentuk tidak boleh diubah; buat jurnal pembalik.');
        });

        static::deleting(function (): void {
            throw new LogicException('Jurnal akuntansi yang sudah terbentuk tidak boleh dihapus.');
        });
    }

    protected $fillable = [
        'journal_code',
        'transaction_code',
        'journal_date',
        'reference_type',
        'reference_id',
        'reversed_journal_id',
        'pic_name',
        'description',
        'created_by',
        'is_balanced',
    ];

    protected function casts(): array
    {
        return [
            'is_balanced' => 'boolean',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class, 'journal_id');
    }

    public function reversedJournal(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversed_journal_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Baris akun yang berada pada sisi Debit.
     *
     * @return Collection<int, JournalLine>
     */
    public function debitLines(): Collection
    {
        return $this->lines->filter(fn (JournalLine $line): bool => (float) $line->debit > 0)->values();
    }

    /**
     * Baris akun yang berada pada sisi Kredit.
     *
     * @return Collection<int, JournalLine>
     */
    public function creditLines(): Collection
    {
        return $this->lines->filter(fn (JournalLine $line): bool => (float) $line->credit > 0)->values();
    }
}
