<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class JournalLine extends Model
{
    protected $table = 'TB_T_JOURNAL_LINES';

    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Baris jurnal (TB_T_JOURNAL_LINES) bersifat immutable dan tidak boleh diubah; buat jurnal pembalik.');
        });

        static::deleting(function (): void {
            throw new LogicException('Baris jurnal (TB_T_JOURNAL_LINES) bersifat immutable dan tidak boleh dihapus.');
        });
    }

    protected $fillable = [
        'journal_id',
        'coa_id',
        'debit',
        'credit',
    ];

    protected function casts(): array
    {
        return [
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
        ];
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'journal_id');
    }

    public function coaAccount(): BelongsTo
    {
        return $this->belongsTo(CoaAccount::class, 'coa_id');
    }
}
