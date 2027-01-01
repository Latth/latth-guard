<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Mağazaların açıp kapatabildiği hazır kampanya. */
class PredefinedEvent extends Model
{
    protected $fillable = ['title', 'description', 'icon', 'color', 'reward_threshold'];
}
