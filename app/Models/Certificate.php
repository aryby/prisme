<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Certificate extends Model
{
    protected $fillable = ['import_list_id', 'code', 'number', 'full_name', 'title', 'issued_on', 'is_revoked'];

    protected $casts = ['is_revoked' => 'boolean'];

    public static function normalizeCode(string $code): string
    {
        return mb_strtoupper(preg_replace('/\s+/u', '', $code));
    }

    public function importList(): BelongsTo
    {
        return $this->belongsTo(ImportList::class);
    }

    protected static function booted(): void
    {
        // Après l'import ou une modification du champ « Nom(s) »
        static::saved(function (Certificate $certificate) {
            if ($certificate->wasRecentlyCreated || $certificate->wasChanged('full_name')) {
                $certificate->syncAuthors();
            }
        });
    }

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class)
            ->withPivot('position')
            ->orderByPivot('position');
    }

    /** « A, B et C » devient trois auteurs, dans le même ordre. */
    public function syncAuthors(): void
    {
        $names = preg_split('/\s*[,;&]\s*|\s+et\s+/iu', trim($this->full_name), -1, PREG_SPLIT_NO_EMPTY);
        $pivot = [];

        foreach ($names as $position => $name) {
            $author = Author::firstOrCreate(
                ['name_key' => Str::slug($name) ?: mb_strtolower($name)],
                ['name' => $name],
            );

            $pivot[$author->id] ??= ['position' => $position];
        }

        $this->authors()->sync($pivot);
    }
}
