<?php

namespace App\Models;

use App\Models\Concerns\AppartientAUneExploitation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Intrant extends Model
{
    /** @use HasFactory<\Database\Factories\IntrantFactory> */
    use HasFactory, AppartientAUneExploitation;

    public const CATEGORIES = [
        'aliment' => 'Aliment',
        'medicament' => 'Médicament',
        'vaccin' => 'Vaccin',
        'materiel' => 'Matériel',
        'autre' => 'Autre',
    ];

    public const UNITES = [
        'kg' => 'kg',
        'g' => 'g',
        'L' => 'L',
        'mL' => 'mL',
        'dose' => 'dose',
        'sac' => 'sac',
        'unite' => 'unité',
    ];
    
    protected $table = 'intrants';

    protected $fillable = [
        'exploitation_id',
        'nom',
        'categorie',
        'unite',
        'seuil_critique',
        'prix_unitaire',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'stock_actuel' => 'decimal:3',
            'seuil_critique' => 'decimal:3',
            'prix_unitaire' => 'decimal:2',
            'actif' => 'boolean',
        ];
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(MouvementStock::class);
    }

    public function alertes(): HasMany
    {
        return $this->hasMany(Alerte::class);
    }

    public function estAliment(): bool
    {
        return $this->categorie === 'aliment';
    }

    public function estCritique(): bool
    {
        return round((float) $this->stock_actuel * 1000) <= round((float) $this->seuil_critique * 1000);
    }

    public static function formater(string|int|float|null $valeur, int $decimales = 3): string
    {
        $texte = number_format((float) $valeur, $decimales, ',', ' ');

        return str_contains($texte, ',') ? rtrim(rtrim($texte, '0'), ',') : $texte;
    }
}
